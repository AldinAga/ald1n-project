<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ExchangeRateHistory;
use App\Models\Order;
use App\Models\OrderCommission;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

final class ExchangeRateService
{
    public const RATE_KIND = 'commercial_sell';
    public const RATE_LABEL = 'Komercijalni prodajni';

    private const NBS_HTML_ENDPOINT = 'https://webappcenter.nbs.rs/ExchangeRateWebApp/ExchangeRate/CurrentForeignExchange';
    private const FRANKFURTER_ENDPOINT = 'https://api.frankfurter.dev/v2/rate/EUR/RSD';

    private const PRIMARY_PROVIDER = 'nbs_html';
    private const NBS_HTML_SOURCE = 'Narodna banka Srbije javna kursna lista - primarni prodajni kurs za devize (Komercijalni prodajni)';
    private const FRANKFURTER_PROVIDER = 'frankfurter';
    private const FRANKFURTER_SOURCE = 'Frankfurter API v2 - sekundarni EUR/RSD referentni fallback';
    private const FAILURE_PROVIDER = 'provider_chain';
    private const FAILURE_SOURCE = 'NBS javna kursna lista -> Frankfurter API -> poslednji uspesno sacuvan kurs ostaje aktivan';
    private const RELEASE_FAILED_MESSAGE = 'Kurs je sačuvan, ali provizije koje su čekale kurs nisu oslobođene. Pokušaj se ponavlja pri sledećem pokretanju kursa; po potrebi ponovo sačuvaj kurs.';
    private const MANUAL_SOURCE = 'Rucni override - Komercijalni prodajni EUR/RSD kurs';
    private const LARGE_CHANGE_RATIO = 0.05;
    private const AUTO_WARNING_RATIO = 0.10;
    /** Kod izuzetka kada ručna promena traži potvrdu. */
    public const LARGE_CHANGE = 1;

    public function __construct(
        private readonly SettingsService $settings,
        private readonly AuditLogger $audit,
    ) {}

    /** @return array<string,mixed> */
    public function configuration(): array
    {
        $all = $this->settings->all();
        $rate = is_numeric($all['eur_rsd_rate']) ? (float) $all['eur_rsd_rate'] : null;
        $updatedAt = trim($all['eur_rsd_updated_at']) ?: null;
        $staleHours = max(1, min(720, (int) $all['eur_rsd_stale_after_hours']));
        $isStale = $updatedAt === null || now()->diffInHours(Carbon::parse($updatedAt), true) > $staleHours;
        $provider = trim((string) ($all['eur_rsd_provider'] ?? '')) ?: self::PRIMARY_PROVIDER;

        return [
            'rate' => $rate,
            'mode' => in_array($all['eur_rsd_mode'], ['manual', 'auto'], true) ? $all['eur_rsd_mode'] : 'manual',
            'provider' => $provider,
            'source' => trim($all['eur_rsd_source']) ?: 'Nije podeseno',
            'provider_date' => trim($all['eur_rsd_provider_date']) ?: null,
            'updated_at' => $updatedAt,
            'last_attempt_at' => trim($all['eur_rsd_last_attempt_at']) ?: null,
            'last_error' => trim($all['eur_rsd_last_error']) ?: null,
            'stale_after_hours' => $staleHours,
            'is_stale' => $isStale,
        ];
    }

    /**
     * Ručna promena veća od 5 % u odnosu na trenutni kurs traži izričitu potvrdu.
     *
     * @return bool false ako oslobađanje zadržanih provizija nije uspelo (kurs je ipak sačuvan)
     */
    public function saveManual(float $rate, int $userId, bool $confirmLargeChange): bool
    {
        $this->assertSuperadmin($userId);
        $this->assertRate($rate);
        $before = $this->configuration();
        $previous = (float) ($before['rate'] ?? 0);
        if (!$confirmLargeChange && $previous > 0 && abs($rate - $previous) > $previous * self::LARGE_CHANGE_RATIO + 1e-9) {
            throw new RuntimeException(sprintf(
                'Novi kurs se razlikuje više od 5 %% od trenutnog (%s RSD). Potvrdi promenu pa sačuvaj ponovo.',
                number_format($previous, 4, ',', '.'),
            ), self::LARGE_CHANGE);
        }
        $now = now()->format('Y-m-d H:i:s');
        $this->settings->putMany([
            'eur_rsd_rate' => number_format($rate, 6, '.', ''),
            'eur_rsd_mode' => 'manual',
            'eur_rsd_provider' => 'manual',
            'eur_rsd_source' => self::MANUAL_SOURCE,
            'eur_rsd_provider_date' => now()->toDateString(),
            'eur_rsd_updated_at' => $now,
            'eur_rsd_last_attempt_at' => $now,
            'eur_rsd_last_error' => '',
        ], $userId);
        ExchangeRateHistory::query()->create([
            'old_rate' => $before['rate'],
            'new_rate' => $rate,
            'mode' => 'manual',
            'provider' => 'manual',
            'source' => self::MANUAL_SOURCE,
            'provider_date' => now()->toDateString(),
            'triggered_by' => 'panel',
            'status' => 'success',
            'message' => 'Rucni Komercijalni prodajni EUR/RSD kurs je sacuvan.',
            'updated_by' => $userId,
        ]);
        // Kurs je već sačuvan: pad audita ne smije prekinuti oslobađanje provizija ni poruku o uspjehu.
        try {
            $this->audit->log('exchange_rate.manual_updated', 'Komercijalni prodajni EUR/RSD kurs', null, $before, $this->configuration());
        } catch (Throwable $exception) {
            Log::warning('Audit of the manual EUR/RSD update failed.', ['exception' => $exception]);
        }
        return $this->releaseCommissionsWaitingForRate();
    }

    /**
     * Provizije zadržane jer kursa nije bilo (CommissionEligibilityService::awaitsExchangeRate) postaju dospele čim kurs postoji.
     * Kurs se upisuje na te porudžbine (orders.eur_rsd_rate), inače bi izveštaji u RSD za njih računali 0.
     * Ako oslobađanje padne, greška ide u log, audit i vidljivi "last_error"; ponovni pokušaj radi exchange-rate:update.
     */
    public function releaseCommissionsWaitingForRate(): bool
    {
        $rate = $this->settings->eurRsdRate();
        if ($rate === null) {
            return true;
        }
        try {
            // Jedna transakcija: ako oslobadanje padne, kurs na narudzbinama se vraca i ponovni pokusaj ih opet nalazi.
            DB::transaction(function () use ($rate): void {
                $held = Order::query()
                    ->where(static fn (Builder $q): Builder => $q->whereNull('eur_rsd_rate')->orWhere('eur_rsd_rate', '<=', 0))
                    ->whereIn('id', OrderCommission::query()->where('status', 'pending')->select('order_id'))
                    ->whereHas('items', static fn (Builder $i): Builder => $i->where('commission_source_snapshot', 'manual')->where('original_currency', 'RSD'));
                $ids = (clone $held)->pluck('id')->all();
                if ($ids === []) {
                    return;
                }
                $held->update(['eur_rsd_rate' => number_format($rate, 6, '.', '')]);
                app(CommissionAutoApprovalService::class)->backfill($ids, notifyReversal: true);
            });
            if ((string) $this->settings->get('eur_rsd_last_error') === self::RELEASE_FAILED_MESSAGE) {
                $this->settings->putMany(['eur_rsd_last_error' => ''], null);
            }

            return true;
        } catch (Throwable $exception) {
            Log::warning('Release of commissions waiting for the EUR/RSD rate failed.', ['exception' => $exception]);
            $this->settings->putMany(['eur_rsd_last_error' => self::RELEASE_FAILED_MESSAGE], null);
            // Ako i audit padne, izvještavanje o grešci ne smije baciti izuzetak (cron bi stao prije upisa kursa).
            try {
                $this->audit->log('exchange_rate.commission_release_failed', 'Oslobađanje provizija zadržanih zbog kursa', null, null, ['error' => mb_substr($exception->getMessage(), 0, 300)]);
            } catch (Throwable $auditFailure) {
                Log::warning('Audit of the failed commission release failed.', ['exception' => $auditFailure]);
            }

            return false;
        }
    }
    public function setAutomatic(bool $enabled, int $staleHours, int $userId): void
    {
        $this->assertSuperadmin($userId);
        $before = $this->configuration();
        $this->settings->putMany([
            'eur_rsd_mode' => $enabled ? 'auto' : 'manual',
            'eur_rsd_stale_after_hours' => (string) max(1, min(720, $staleHours)),
            'eur_rsd_last_error' => '',
        ], $userId);
        $this->audit->log('exchange_rate.mode_updated', 'Komercijalni prodajni EUR/RSD kurs', null, $before, $this->configuration());
    }

    /** @return array{rate:float,date:string,source:string,provider:string,fallback_reason?:string} */
    public function fetchCommercialSellingRate(): array
    {
        $errors = [];

        try {
            return $this->fetchNbsHtmlCommercialSellingRate();
        } catch (Throwable $exception) {
            $errors[] = 'NBS javna lista: '.$this->safeProviderError($exception);
        }

        try {
            $result = $this->fetchFrankfurterRate();
            $result['fallback_reason'] = implode(' | ', $errors);
            return $result;
        } catch (Throwable $exception) {
            $errors[] = 'Frankfurter: '.$this->safeProviderError($exception);
        }

        throw new RuntimeException(
            'Automatski EUR/RSD izvori nisu dostupni; poslednji uspesno sacuvan kurs ostaje aktivan. '.implode(' | ', $errors),
        );
    }

    /** @return array{rate:float,date:string,source:string,provider:string,fallback_reason?:string} */
    public function updateAutomatically(string $triggeredBy = 'cron', ?int $userId = null, bool $force = false): array
    {
        // null = raspored (cron); svako ručno pokretanje nosi nalog i mora biti SuperAdministrator.
        if ($userId !== null) {
            $this->assertSuperadmin($userId);
        }
        $before = $this->configuration();
        if (!$force && $before['mode'] !== 'auto') {
            throw new RuntimeException('Automatsko azuriranje nije ukljuceno.');
        }

        $effectiveMode = $force && $before['mode'] === 'manual' ? 'manual' : 'auto';
        $attemptAt = now()->format('Y-m-d H:i:s');

        try {
            $result = $this->fetchCommercialSellingRate();
            $rate = (float) $result['rate'];
            $date = (string) $result['date'];
            $provider = (string) $result['provider'];
            $source = (string) $result['source'];
            $this->assertRate($rate);
        } catch (Throwable $exception) {
            $message = mb_substr($this->safeProviderError($exception), 0, 500);
            // Zapis neuspjeha ne smije prekriti pravu grešku izvora ako i on pukne.
            try {
                $this->settings->putMany([
                    'eur_rsd_last_error' => $message,
                    'eur_rsd_last_attempt_at' => $attemptAt,
                ], $userId);
                ExchangeRateHistory::query()->create([
                    'old_rate' => $before['rate'],
                    'new_rate' => null,
                    'mode' => $effectiveMode,
                    'provider' => self::FAILURE_PROVIDER,
                    'source' => self::FAILURE_SOURCE,
                    'provider_date' => $before['provider_date'],
                    'triggered_by' => $triggeredBy,
                    'status' => 'failed',
                    'message' => $message,
                    'updated_by' => $userId,
                ]);
            } catch (Throwable $recordFailure) {
                Log::warning('Recording the failed EUR/RSD fetch failed.', ['exception' => $recordFailure]);
            }
            throw new RuntimeException($message, 0, $exception);
        }

        // Kurs je uspješno preuzet: greška pri upisu ne smije se zabilježiti kao neuspjelo preuzimanje.
        $this->settings->putMany([
            'eur_rsd_rate' => number_format($rate, 6, '.', ''),
            'eur_rsd_mode' => $effectiveMode,
            'eur_rsd_provider' => $provider,
            'eur_rsd_source' => $source,
            'eur_rsd_provider_date' => $date,
            'eur_rsd_updated_at' => $attemptAt,
            'eur_rsd_last_attempt_at' => $attemptAt,
            'eur_rsd_last_error' => '',
        ], $userId);

        $message = match ($provider) {
            self::PRIMARY_PROVIDER => 'NBS javna kursna lista je uspesno preuzeta; prodajni EUR/RSD kurs za devize je postavljen kao glavni kurs.',
            self::FRANKFURTER_PROVIDER => 'NBS javna kursna lista nije bila dostupna; Frankfurter API v2 sekundarni fallback je postavljen kao privremeni EUR/RSD kurs.',
            default => 'EUR/RSD kurs je automatski osvezen.',
        };
        $fallbackReason = trim((string) ($result['fallback_reason'] ?? ''));
        if ($fallbackReason !== '') {
            $message .= ' Fallback razlog: '.mb_substr($fallbackReason, 0, 250);
        }

        ExchangeRateHistory::query()->create([
            'old_rate' => $before['rate'],
            'new_rate' => $rate,
            'mode' => $effectiveMode,
            'provider' => $provider,
            'source' => $source,
            'provider_date' => $date,
            'triggered_by' => $triggeredBy,
            'status' => 'success',
            'message' => mb_substr($message, 0, 500),
            'updated_by' => $userId,
        ]);
        // Zapis i upozorenje ne smeju da preskoče oslobađanje provizija ispod.
        try {
            $this->audit->log('exchange_rate.auto_updated', 'Komercijalni prodajni EUR/RSD kurs', null, $before, $this->configuration(), ['triggered_by' => $triggeredBy, 'provider' => $provider]);
        } catch (Throwable $exception) {
            Log::warning('Audit of the automatic EUR/RSD update failed.', ['exception' => $exception]);
        }
        $this->reportLargeAutomaticChange((float) ($before['rate'] ?? 0), $rate, $triggeredBy, $provider);
        $this->releaseCommissionsWaitingForRate();

        return $result;
    }

    /** @return array{rate:float,date:string,source:string,provider:string} */
    private function fetchNbsHtmlCommercialSellingRate(): array
    {
        $timeout = max(3, min(60, (int) config('services.nbs_exchange.nbs_html_timeout_seconds', 20)));
        $connectTimeout = max(2, min(20, (int) config('services.nbs_exchange.nbs_html_connect_timeout_seconds', 7)));
        $response = Http::withHeaders([
            'Accept' => 'text/html,application/xhtml+xml',
            'Accept-Language' => 'sr-RS,sr;q=0.9,en;q=0.7',
            'User-Agent' => 'Mozilla/5.0 (compatible; Ald1nCMS/2.2; +https://cms.ald1n.com)',
        ])->timeout($timeout)->connectTimeout($connectTimeout)->get(self::NBS_HTML_ENDPOINT);

        if (!$response->successful()) {
            throw new RuntimeException('NBS javna kursna lista je vratila HTTP status '.$response->status().'.');
        }

        return $this->parseNbsHtmlCommercialSellingRate($response->body());
    }

    /** @return array{rate:float,date:string,source:string,provider:string} */
    private function fetchFrankfurterRate(): array
    {
        $timeout = max(3, min(60, (int) config('services.nbs_exchange.frankfurter_timeout_seconds', 12)));
        $connectTimeout = max(2, min(20, (int) config('services.nbs_exchange.frankfurter_connect_timeout_seconds', 5)));
        $response = Http::acceptJson()
            ->withHeaders(['User-Agent' => 'Ald1nCMS/2.2 (+https://cms.ald1n.com)'])
            ->timeout($timeout)
            ->connectTimeout($connectTimeout)
            ->get(self::FRANKFURTER_ENDPOINT);

        if (!$response->successful()) {
            throw new RuntimeException('Frankfurter je vratio HTTP status '.$response->status().'.');
        }

        $payload = $response->json();
        if (!is_array($payload)) {
            throw new RuntimeException('Frankfurter odgovor nije validan JSON objekat.');
        }
        if (strtoupper((string) ($payload['base'] ?? '')) !== 'EUR' || strtoupper((string) ($payload['quote'] ?? '')) !== 'RSD') {
            throw new RuntimeException('Frankfurter odgovor ne odgovara EUR/RSD paru.');
        }
        if (!is_numeric($payload['rate'] ?? null)) {
            throw new RuntimeException('Frankfurter EUR/RSD kurs nije numericki validan.');
        }
        $rate = (float) $payload['rate'];
        $this->assertRate($rate);
        $date = $this->normalizeProviderDate((string) ($payload['date'] ?? ''));

        return [
            'rate' => $rate,
            'date' => $date,
            'source' => self::FRANKFURTER_SOURCE,
            'provider' => self::FRANKFURTER_PROVIDER,
        ];
    }

    /** @return array{rate:float,date:string,source:string,provider:string} */
    private function parseNbsHtmlCommercialSellingRate(string $html): array
    {
        if (trim($html) === '') {
            throw new RuntimeException('NBS javni HTML odgovor je prazan.');
        }

        $rows = [];
        preg_match_all('/<tr\b[^\x3e]*\x3e(.*?)<\/tr>/isu', $html, $rows);
        $sellingRate = null;

        foreach ($rows[1] ?? [] as $rowHtml) {
            $matches = [];
            preg_match_all('/<td\b[^\x3e]*\x3e(.*?)<\/td>/isu', (string) $rowHtml, $matches);
            $cells = array_map(fn (string $cell): string => $this->htmlText($cell), $matches[1] ?? []);
            if (count($cells) < 6) {
                continue;
            }
            if (strtoupper($cells[0]) !== 'EUR' || preg_replace('/\D+/', '', $cells[1]) !== '978') {
                continue;
            }

            $unit = (int) preg_replace('/\D+/', '', $cells[3]);
            if ($unit !== 1) {
                throw new RuntimeException('NBS EUR red nema ocekivanu jedinicu 1.');
            }

            $sellingRate = $this->decimalFromNbs($cells[5]);
            break;
        }

        if ($sellingRate === null) {
            throw new RuntimeException('NBS kursna lista ne sadrzi EUR prodajni kurs za devize.');
        }
        $this->assertRate($sellingRate);

        $plain = html_entity_decode(
            preg_replace('/<[^>]+>/u', ' ', $html) ?? $html,
            ENT_QUOTES | ENT_HTML5,
            'UTF-8',
        );
        $plain = preg_replace('/\s+/u', ' ', $plain) ?? $plain;
        $dateMatch = [];
        if (!preg_match('/\b(\d{1,2})\.(\d{1,2})\.(\d{4})\./u', $plain, $dateMatch)) {
            throw new RuntimeException('NBS kursna lista nema prepoznatljiv datum formiranja.');
        }
        $date = $this->normalizeProviderDate($dateMatch[1].'.'.$dateMatch[2].'.'.$dateMatch[3].'.');

        return [
            'rate' => $sellingRate,
            'date' => $date,
            'source' => self::NBS_HTML_SOURCE,
            'provider' => self::PRIMARY_PROVIDER,
        ];
    }

    private function normalizeProviderDate(string $value): string
    {
        $value = trim($value);
        $match = [];
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $value, $match) === 1) {
            $year = (int) $match[1];
            $month = (int) $match[2];
            $day = (int) $match[3];
        } elseif (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})\.?/', $value, $match) === 1) {
            $day = (int) $match[1];
            $month = (int) $match[2];
            $year = (int) $match[3];
        } else {
            throw new RuntimeException('Datum izvora kursa nije u podrzanom formatu.');
        }
        if (!checkdate($month, $day, $year)) {
            throw new RuntimeException('Datum izvora kursa nije validan.');
        }
        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }

    private function htmlText(string $html): string
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace(["\u{00A0}", "\u{202F}"], ' ', $text);
        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }

    private function decimalFromNbs(string $value): float
    {
        $normalized = str_replace(["\u{00A0}", "\u{202F}", ' '], '', trim($value));
        $normalized = str_replace(',', '.', $normalized);
        if (!preg_match('/^\d+(?:\.\d+)?$/', $normalized)) {
            throw new RuntimeException('NBS prodajni EUR kurs nije numericki validan.');
        }
        return (float) $normalized;
    }

    private function safeProviderError(Throwable $exception): string
    {
        return mb_substr(trim($exception->getMessage()), 0, 350);
    }

    /** Automatski kurs se ne blokira; odstupanje veće od 10 % ide u audit i kao obavezna poruka SuperAdministratorima. */
    private function reportLargeAutomaticChange(float $previous, float $rate, string $triggeredBy, string $provider): void
    {
        if ($previous <= 0 || abs($rate - $previous) <= $previous * self::AUTO_WARNING_RATIO + 1e-9) {
            return;
        }
        try {
            $this->audit->log('exchange_rate.auto_large_change', 'Automatski EUR/RSD kurs odstupa više od 10 %', null, ['rate' => $previous], ['rate' => $rate], ['triggered_by' => $triggeredBy, 'provider' => $provider], level: 'warning');
        } catch (Throwable $exception) {
            Log::warning('Audit of the large automatic EUR/RSD change failed.', ['exception' => $exception]);
        }
        try {
            app(OperationalNotificationService::class)->securityNoticeToSuperadmins(
                'exchange_rate.auto_large_change',
                'EUR/RSD kurs se promenio više od 10 %',
                sprintf('Automatsko ažuriranje je promenilo kurs sa %s na %s RSD. Proveri kurs i po potrebi unesi ručni.', number_format($previous, 4, ',', '.'), number_format($rate, 4, ',', '.')),
                route('admin.settings.exchange.index'),
                'Otvori EUR/RSD kurs',
            );
        } catch (Throwable $exception) {
            Log::warning('Notice about the large automatic EUR/RSD change failed.', ['exception' => $exception]);
        }
    }

    private function assertSuperadmin(int $userId): void
    {
        abort_unless(User::query()->find($userId)?->hasRole('superadmin') === true, 403);
    }

    private function assertRate(float $rate): void
    {
        if (!is_finite($rate) || $rate < 50 || $rate > 250) {
            throw new RuntimeException('Kurs mora biti izmedju 50 i 250 RSD za 1 EUR.');
        }
    }
}