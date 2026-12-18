<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Services\ProductImageMetadataService;
use GuzzleHttp\Psr7\FnStream;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Prijem slika za MCP alate: base64 ili javni https URL.
 *
 * Svaka slika se prije upisa provjerava iz bajtova (stvarni MIME i dimenzije, ne ime ni ekstenzija) i ide
 * u isti ProductImageService kao slike iz admina. Iz zahtjeva u putanju fajla ne ulazi ništa: privremeni fajl
 * ima slučajno ime, a ime koje se čuva se pravi od alt teksta (slug) i otkrivene ekstenzije.
 *
 * URL preuzimanje (SSRF zaštita): samo https na portu 443, bez korisničkih podataka u URL-u, svaka razriješena
 * adresa mora biti javna (uključujući IPv4-mapirane i NAT64/6to4 oblike), veza se vezuje za provjerenu adresu,
 * preusmjeravanja se prate ručno uz novu provjeru svakog koraka, tijelo je ograničeno veličinom, rok je kratak
 * i ne šalju se kolačići ni zaglavlja za prijavu. Poruke grešaka nikad ne sadrže URL, samo naziv hosta.
 */
final class ImageIntake
{
    public const MAX_PER_PRODUCT = 10;
    public const MAX_BYTES = 5 * 1024 * 1024;
    private const MAX_REDIRECTS = 3;
    private const TOTAL_DEADLINE_SECONDS = 30;
    private const MIMES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /** @var list<string> */
    private array $temporary = [];

    /**
     * Provjerava slike i pravi privremene fajlove. Sa $fetch=false (pregled) URL slike se samo provjeravaju
     * (shema, host, adrese) bez preuzimanja.
     *
     * @param mixed $images
     * @return list<array{file:?UploadedFile,source:string,bytes:?int,mime:?string,width:?int,height:?int,host:?string}>
     */
    public function load(mixed $images, bool $fetch, int $maxCount = self::MAX_PER_PRODUCT): array
    {
        if (!is_array($images) || !array_is_list($images)) {
            throw new ToolException('Argument "images" mora biti niz objekata sa poljem base64 ili url.');
        }
        if (count($images) > $maxCount) {
            throw new ToolException('Najviše '.self::MAX_PER_PRODUCT.' slika po artiklu (ovdje je dozvoljeno još '.$maxCount.').');
        }

        $callCap = max(1024, (int) config('mcp.image_call_max_bytes', 5 * 1024 * 1024));
        $inlineTotal = 0;
        $out = [];
        foreach ($images as $index => $image) {
            $label = 'Slika '.($index + 1);
            if (!is_array($image) || array_is_list($image) && $image !== []) {
                throw new ToolException($label.': očekuje se objekat sa poljem base64 ili url.');
            }
            if ($unknown = array_diff(array_keys($image), ['base64', 'url', 'alt'])) {
                throw new ToolException($label.': nepoznato polje "'.(string) reset($unknown).'".');
            }
            $hasB64 = isset($image['base64']) && $image['base64'] !== '';
            $hasUrl = isset($image['url']) && $image['url'] !== '';
            if ($hasB64 === $hasUrl) {
                throw new ToolException($label.': zadajte tačno jedno od polja base64 ili url.');
            }
            $alt = $image['alt'] ?? null;
            if ($alt !== null && (!is_string($alt) || mb_strlen($alt) > 200)) {
                throw new ToolException($label.': alt mora biti tekst do 200 znakova.');
            }

            if ($hasB64) {
                if (!is_string($image['base64'])) {
                    throw new ToolException($label.': base64 mora biti tekst.');
                }
                $bytes = $this->decode($image['base64'], $label);
                $inlineTotal += strlen($bytes);
                if ($inlineTotal > $callCap) {
                    throw new ToolException('Ukupna veličina base64 slika u jednom pozivu je veća od '.number_format($callCap / 1048576, 1, '.', '').' MB. Podijelite slike u više poziva (product_images_add) ili ih dodatno smanjite.');
                }
                $path = $this->temporaryPath();
                file_put_contents($path, $bytes);
                unset($bytes);
                $out[] = $this->describe($path, $label, 'base64', null, $alt);
                continue;
            }

            if (!is_string($image['url'])) {
                throw new ToolException($label.': url mora biti tekst.');
            }
            if (!$fetch) {
                $parts = $this->assertPublicHttps($image['url'], $label);
                $out[] = ['file' => null, 'source' => 'url', 'bytes' => null, 'mime' => null, 'width' => null, 'height' => null, 'host' => $parts['host']];
                continue;
            }
            [$path, $host] = $this->download($image['url'], $label);
            $out[] = $this->describe($path, $label, 'url', $host, $alt);
        }

        return $out;
    }

    /** Briše sve privremene fajlove ovog prijema. */
    public function cleanup(): void
    {
        foreach ($this->temporary as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        $this->temporary = [];
    }

    // ----- base64 -----

    private function decode(string $value, string $label): string
    {
        $value = trim($value);
        if (preg_match('#^data:([a-z]+/[a-z0-9.+-]+);base64,#i', $value, $m) === 1) {
            $value = substr($value, strlen($m[0]));
        }
        $value = preg_replace('/\s+/', '', $value) ?? '';
        // Gruba gornja granica prije dekodiranja: base64 je ~4/3 originala.
        if ($value === '' || strlen($value) > (int) (self::MAX_BYTES * 4 / 3) + 8) {
            throw new ToolException($label.': slika je prazna ili veća od '.(self::MAX_BYTES / 1048576).' MB.');
        }
        $bytes = base64_decode($value, true);
        if ($bytes === false || $bytes === '') {
            throw new ToolException($label.': base64 nije ispravan.');
        }
        if (strlen($bytes) > self::MAX_BYTES) {
            throw new ToolException($label.': slika je veća od '.(self::MAX_BYTES / 1048576).' MB.');
        }

        return $bytes;
    }

    // ----- provjera iz bajtova -----

    /** @return array{file:UploadedFile,source:string,bytes:int,mime:string,width:int,height:int,host:?string} */
    private function describe(string $path, string $label, string $source, ?string $host, ?string $alt): array
    {
        $size = (int) filesize($path);
        if ($size < 1 || $size > self::MAX_BYTES) {
            throw new ToolException($label.': slika je prazna ili veća od '.(self::MAX_BYTES / 1048576).' MB.');
        }
        if (!is_array(@getimagesize($path))) {
            throw new ToolException($label.': dozvoljeni su samo JPEG, PNG i WebP (provjera se radi iz sadržaja).');
        }
        try {
            $info = ProductImageMetadataService::assertDimensions($path);
        } catch (RuntimeException $e) {
            throw new ToolException($label.': '.$e->getMessage());
        }
        $mime = (string) ($info['mime'] ?? '');
        $finfo = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!isset(self::MIMES[$mime]) || $finfo !== $mime) {
            throw new ToolException($label.': dozvoljeni su samo JPEG, PNG i WebP (provjera se radi iz sadržaja).');
        }

        $base = Str::slug((string) $alt);
        $base = $base !== '' ? mb_substr($base, 0, 80) : 'slika';
        $file = new UploadedFile($path, $base.'.'.self::MIMES[$mime], $mime, null, true);

        return ['file' => $file, 'source' => $source, 'bytes' => $size, 'mime' => $mime, 'width' => (int) $info[0], 'height' => (int) $info[1], 'host' => $host];
    }

    private function temporaryPath(): string
    {
        $directory = storage_path('app/tmp/mcp-images');
        if (!is_dir($directory) && !@mkdir($directory, 0770, true) && !is_dir($directory)) {
            throw new ToolException('Privremeni direktorijum za slike nije dostupan.');
        }
        // Zaostali privremeni fajlovi (prekinut zahtjev) se brišu nakon sat vremena.
        foreach (glob($directory.'/img-*') ?: [] as $old) {
            if (is_file($old) && filemtime($old) < time() - 3600) {
                @unlink($old);
            }
        }
        $path = tempnam($directory, 'img-');
        if (!is_string($path)) {
            throw new ToolException('Privremeni fajl za sliku nije mogao biti napravljen.');
        }

        return $this->temporary[] = $path;
    }

    // ----- URL: SSRF zaštita -----

    /** @return array{host:string,port:int,ips:list<string>,literal:bool} */
    private function assertPublicHttps(string $url, string $label): array
    {
        $url = trim($url);
        $parts = strlen($url) <= 2000 ? parse_url($url) : false;
        if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https') {
            throw new ToolException($label.': dozvoljen je samo https URL.');
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new ToolException($label.': URL ne smije sadržavati korisničke podatke.');
        }
        $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));
        $port = (int) ($parts['port'] ?? 443);
        if ($host === '' || $port !== 443) {
            throw new ToolException($label.': URL mora imati host i port 443.');
        }
        $literal = filter_var($host, FILTER_VALIDATE_IP) !== false;
        if (!$literal && ($host === 'localhost' || !str_contains($host, '.') || preg_match('/\.(localhost|local|internal|lan|home|corp|intranet)$/', $host) === 1)) {
            throw new ToolException($label.': host nije javan ('.$host.').');
        }
        $ips = $literal ? [$host] : $this->resolve($host);
        if ($ips === []) {
            throw new ToolException($label.': host se ne može razriješiti ('.$host.').');
        }
        foreach ($ips as $ip) {
            if (!self::isPublicIp($ip)) {
                throw new ToolException($label.': URL vodi na interni ili nedozvoljen mrežni prostor ('.$host.').');
            }
        }

        return ['host' => $host, 'port' => $port, 'ips' => $ips, 'literal' => $literal];
    }

    /** @return list<string> */
    private function resolve(string $host): array
    {
        $ips = [];
        foreach (@dns_get_record($host, DNS_A | DNS_AAAA) ?: [] as $record) {
            $ip = $record['ip'] ?? $record['ipv6'] ?? null;
            if (is_string($ip)) {
                $ips[] = $ip;
            }
        }

        return array_values(array_unique($ips));
    }

    public static function isPublicIp(string $ip): bool
    {
        $packed = @inet_pton($ip);
        if ($packed === false) {
            return false;
        }
        if (strlen($packed) === 16) {
            $v4 = null;
            if (str_starts_with($packed, str_repeat("\0", 10)."\xff\xff")) { // ::ffff:a.b.c.d
                $v4 = substr($packed, 12);
            } elseif (str_starts_with($packed, "\x00\x64\xff\x9b".str_repeat("\0", 8))) { // 64:ff9b::/96 (NAT64)
                $v4 = substr($packed, 12);
            } elseif (str_starts_with($packed, "\x20\x02")) { // 2002::/16 (6to4)
                $v4 = substr($packed, 2, 4);
            } elseif (str_starts_with($packed, str_repeat("\0", 12))) { // ::a.b.c.d (zastarjelo) i ::, ::1
                return false;
            }
            if ($v4 !== null) {
                return self::isPublicV4((int) sprintf('%u', unpack('N', $v4)[1]));
            }
            $first = ord($packed[0]);
            $second = ord($packed[1]);
            if ($first === 0xff                                  // multicast
                || ($first & 0xfe) === 0xfc                      // fc00::/7 ULA
                || ($first === 0xfe && ($second & 0xc0) === 0x80) // fe80::/10 link-local
                || ($first === 0xfe && ($second & 0xc0) === 0xc0) // fec0::/10 site-local
                || ($first === 0x20 && $second === 0x01 && ord($packed[2]) === 0x0d && ord($packed[3]) === 0xb8) // 2001:db8::/32
                || ($first === 0x01 && $second === 0x00 && substr($packed, 2, 6) === str_repeat("\0", 6))) { // 100::/64 discard
                return false;
            }

            return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }

        return self::isPublicV4((int) sprintf('%u', unpack('N', $packed)[1]));
    }

    private static function isPublicV4(int $n): bool
    {
        foreach ([
            ['0.0.0.0', 8], ['10.0.0.0', 8], ['100.64.0.0', 10], ['127.0.0.0', 8], ['169.254.0.0', 16], ['172.16.0.0', 12],
            ['192.0.0.0', 24], ['192.0.2.0', 24], ['192.88.99.0', 24], ['192.168.0.0', 16], ['198.18.0.0', 15],
            ['198.51.100.0', 24], ['203.0.113.0', 24], ['224.0.0.0', 4], ['240.0.0.0', 4],
        ] as [$base, $bits]) {
            $mask = $bits === 0 ? 0 : (0xFFFFFFFF << (32 - $bits)) & 0xFFFFFFFF;
            if (($n & $mask) === ((int) sprintf('%u', ip2long($base)) & $mask)) {
                return false;
            }
        }

        return true;
    }

    // ----- URL: preuzimanje -----

    /** @return array{0:string,1:string} putanja privremenog fajla i host */
    private function download(string $url, string $label): array
    {
        $currentHost = '';
        $deadline = microtime(true) + self::TOTAL_DEADLINE_SECONDS;
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            $target = $this->assertPublicHttps($url, $label);
            $currentHost = $target['host'];
            $remaining = $deadline - microtime(true);
            if ($remaining < 1) {
                throw new ToolException($label.': preuzimanje traje predugo ('.$currentHost.').');
            }
            $options = ['allow_redirects' => false, 'http_errors' => false, 'decode_content' => false];
            if (!$target['literal']) {
                if (!defined('CURLOPT_RESOLVE')) {
                    throw new ToolException($label.': preuzimanje sa URL-a nije dostupno na ovom serveru (nema cURL); pošaljite base64.');
                }
                // Veza ide na provjerenu adresu, pa naknadna promjena DNS odgovora ne može preusmjeriti zahtjev.
                $ip = $target['ips'][0];
                $options['curl'] = [CURLOPT_RESOLVE => [$target['host'].':443:'.(str_contains($ip, ':') ? '['.$ip.']' : $ip)]];
            }

            // Tijelo ide pravo u privremeni fajl; sink baca izuzetak čim pređe MAX_BYTES (limit je tvrd i tokom preuzimanja).
            $path = $this->temporaryPath();
            $handle = fopen($path, 'w+b');
            $state = new \stdClass();
            $state->big = false;
            $state->bytes = 0;
            $options['sink'] = FnStream::decorate(Utils::streamFor($handle), [
                'write' => function (string $chunk) use ($state, $handle): int {
                    $state->bytes += strlen($chunk);
                    if ($state->bytes > self::MAX_BYTES) {
                        $state->big = true;
                        throw new \OverflowException('too large');
                    }

                    return (int) fwrite($handle, $chunk);
                },
            ]);
            $options['on_headers'] = static function ($response) use ($state): void {
                if ((int) $response->getHeaderLine('Content-Length') > self::MAX_BYTES) {
                    $state->big = true;
                    throw new \OverflowException('too large');
                }
            };
            $options['progress'] = static function ($downTotal, $downNow) use ($state): void {
                if ($downNow > self::MAX_BYTES + 1024) {
                    $state->big = true;
                    throw new \OverflowException('too large');
                }
            };

            try {
                $response = Http::withOptions($options)
                    ->withoutRedirecting()
                    ->timeout(max(2, min((int) config('mcp.image_fetch_timeout_seconds', 8), (int) ceil($remaining))))
                    ->connectTimeout(4)
                    ->withHeaders(['Accept' => 'image/jpeg,image/png,image/webp', 'User-Agent' => 'Ald1nCMS-ImageFetch/1.0'])
                    ->get($url);
                $fakedBody = $response->body();
            } catch (\Throwable $e) {
                // Poruke klijentskih izuzetaka nose cijeli URL pa se ne prosljeđuju dalje; razlog se zaključuje iz stanja, ne iz poruke.
                if ($state->big) {
                    throw new ToolException($label.': slika je veća od '.(self::MAX_BYTES / 1048576).' MB.');
                }
                throw new ToolException($label.': preuzimanje nije uspjelo ('.$currentHost.')'.($e instanceof ConnectionException ? ': veza nije uspostavljena ili je istekao rok.' : '.'));
            } finally {
                @fclose($handle);
            }

            $status = $response->status();
            if (in_array($status, [301, 302, 303, 307, 308], true)) {
                $location = trim($response->header('Location'));
                if ($location === '') {
                    throw new ToolException($label.': preusmjeravanje bez odredišta ('.$currentHost.').');
                }
                $url = $this->absolute($url, $location);
                continue;
            }
            if ($status !== 200) {
                throw new ToolException($label.': server je vratio status '.$status.' ('.$currentHost.').');
            }
            // Bez stvarne mreže (Http::fake) sink se ne puni, pa se tijelo odgovora upisuje uz istu provjeru veličine.
            clearstatcache(true, $path);
            if ((int) filesize($path) === 0 && $fakedBody !== '') {
                if (strlen($fakedBody) > self::MAX_BYTES) {
                    throw new ToolException($label.': slika je veća od '.(self::MAX_BYTES / 1048576).' MB.');
                }
                file_put_contents($path, $fakedBody);
            }

            return [$path, $currentHost];
        }

        throw new ToolException($label.': previše preusmjeravanja ('.$currentHost.').');
    }

    /** Apsolutni URL iz Location zaglavlja; relativne putanje se vezuju za trenutni host. */
    private function absolute(string $current, string $location): string
    {
        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $location) === 1) {
            return $location;
        }
        $base = parse_url($current);
        $origin = 'https://'.($base['host'] ?? '');
        if (str_starts_with($location, '//')) {
            return 'https:'.$location;
        }
        if (str_starts_with($location, '/')) {
            return $origin.$location;
        }

        return $origin.rtrim(dirname((string) ($base['path'] ?? '/').'x'), '/').'/'.$location;
    }
}
