<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Pixel-size and memory guards (read from the header, before any decoder allocates)
 * and lossless metadata removal for product photos.
 *
 * Nothing is ever decoded or re-encoded here. JPEG segments and PNG/WebP chunks are
 * dropped from the container; colour data (ICC, Adobe APP14, PNG iCCP/sRGB, WebP ICCP)
 * stays byte-identical. EXIF is replaced by a minimal block that carries only the
 * orientation tag, and only when the orientation is not "normal", so the photo still
 * displays the right way up. Input the parser does not fully understand is left as is.
 */
final class ProductImageMetadataService
{
    public const MAX_EDGE = 8000;

    /**
     * @return array<int|string,mixed> getimagesize() result
     * @throws RuntimeException when the file is unreadable or larger than MAX_EDGE on either side
     */
    public static function assertDimensions(string $path): array
    {
        $info = @getimagesize($path);
        if (!is_array($info) || (int) ($info[0] ?? 0) < 1 || (int) ($info[1] ?? 0) < 1) {
            throw new RuntimeException('Slika nije čitljiva ili nije podržanog formata.');
        }
        if ((int) $info[0] > self::MAX_EDGE || (int) $info[1] > self::MAX_EDGE) {
            throw new RuntimeException('Slika je prevelika: najviše '.self::MAX_EDGE.' x '.self::MAX_EDGE.' piksela.');
        }

        return $info;
    }

    /**
     * Refuses a GD decode that would not fit in the remaining PHP memory (instead of a fatal error).
     *
     * @param array<int|string,mixed> $info getimagesize() result
     * @param int $copies full-size bitmaps alive at the same time
     * @param int $reserve bytes the caller will allocate before the decode
     */
    public static function assertMemoryFor(array $info, int $copies = 1, int $reserve = 0): void
    {
        $limit = self::memoryLimitBytes();
        if ($limit < 0) {
            return;
        }
        $needed = (int) ((int) $info[0] * (int) $info[1] * 4 * max(1, $copies) * 1.25);
        if ($needed + $reserve > $limit - memory_get_usage(true)) {
            throw new RuntimeException('Slika je prevelika za obradu na ovom serveru.');
        }
    }

    /** assertMemoryFor() for a file about to be decoded: a rotating orientation holds a second full bitmap. */
    public static function assertMemoryForDecode(string $path, array $info, int $copies = 1): void
    {
        if (($info['mime'] ?? '') === 'image/jpeg' && in_array(ProductImageDerivativeService::exifOrientation($path), [3, 5, 6, 7, 8], true)) {
            $copies++;
        }
        self::assertMemoryFor($info, $copies);
    }

    private static function memoryLimitBytes(): int
    {
        $raw = trim((string) ini_get('memory_limit'));
        if ($raw === '' || $raw === '-1') {
            return -1;
        }
        $value = (int) $raw;
        return match (strtolower(substr($raw, -1))) {
            'g' => $value * 1073741824,
            'm' => $value * 1048576,
            'k' => $value * 1024,
            default => $value,
        };
    }

    /**
     * Removes metadata from the file in place (written through a validated temporary file).
     * With $apply=false nothing is written; the result only says whether the file carries metadata.
     * When $backupPath is given the untouched original is copied there first.
     */
    public function sanitize(string $path, bool $apply = true, ?string $backupPath = null): bool
    {
        $info = self::assertDimensions($path);
        $data = file_get_contents($path);
        if (!is_string($data)) {
            throw new RuntimeException('Slika nije mogla biti pročitana.');
        }

        $clean = match ((string) ($info['mime'] ?? '')) {
            'image/jpeg' => self::stripJpeg($data),
            'image/png' => self::stripPng($data),
            'image/webp' => self::stripWebp($data),
            default => $data,
        };
        if ($clean === $data) {
            return false;
        }
        if (!$apply) {
            return true;
        }

        $temporary = $path.'.tmp-'.bin2hex(random_bytes(6));
        try {
            if (file_put_contents($temporary, $clean) === false) {
                throw new RuntimeException('Slika bez metapodataka nije mogla biti sačuvana.');
            }
            $check = @getimagesize($temporary);
            if (!is_array($check) || $check[0] !== $info[0] || $check[1] !== $info[1] || ($check['mime'] ?? null) !== ($info['mime'] ?? null)) {
                throw new RuntimeException('Slika bez metapodataka nije prošla provjeru.');
            }
            if ($backupPath !== null) {
                self::backup($path, $backupPath);
            }
            $mode = @fileperms($path);
            @chmod($temporary, $mode === false ? 0644 : ($mode & 0777));
            if (!@rename($temporary, $path)) {
                throw new RuntimeException('Slika bez metapodataka nije mogla zamijeniti original.');
            }
        } catch (\Throwable $exception) {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
            throw $exception;
        }
        clearstatcache(true, $path);

        return true;
    }

    /** Copies $path to $backupPath unless an identical copy (size and sha256) is already there; a partial leftover is replaced atomically. */
    private static function backup(string $path, string $backupPath): void
    {
        $hash = hash_file('sha256', $path);
        if (is_file($backupPath) && filesize($backupPath) === filesize($path) && hash_file('sha256', $backupPath) === $hash) {
            return;
        }
        $directory = dirname($backupPath);
        if (!is_dir($directory) && !@mkdir($directory, 0770, true) && !is_dir($directory)) {
            throw new RuntimeException('Rezervna kopija originala nije mogla biti napravljena.');
        }
        $temporary = $backupPath.'.tmp-'.bin2hex(random_bytes(6));
        if (!@copy($path, $temporary) || hash_file('sha256', $temporary) !== $hash || !@rename($temporary, $backupPath)) {
            @unlink($temporary);
            throw new RuntimeException('Rezervna kopija originala nije mogla biti napravljena.');
        }
    }

    /** Minimal TIFF/EXIF block with the orientation tag and nothing else (little endian). */
    private static function minimalTiff(int $orientation): string
    {
        return "II\x2A\x00".pack('V', 8).pack('v', 1).pack('vvV', 0x0112, 3, 1).pack('v', $orientation)."\0\0".pack('V', 0);
    }

    /** Orientation 1-8 from a TIFF block in either byte order; 1 when absent or unreadable. */
    private static function tiffOrientation(string $tiff): int
    {
        $order = substr($tiff, 0, 2);
        if ($order !== 'II' && $order !== 'MM') {
            return 1;
        }
        $le = $order === 'II';
        $u16 = static fn (int $o): int => strlen($tiff) >= $o + 2 ? (int) unpack($le ? 'v' : 'n', substr($tiff, $o, 2))[1] : -1;
        $u32 = static fn (int $o): int => strlen($tiff) >= $o + 4 ? (int) unpack($le ? 'V' : 'N', substr($tiff, $o, 4))[1] : -1;
        $ifd = $u32(4);
        $count = $ifd > 0 ? $u16($ifd) : -1;
        for ($i = 0; $i < $count && $i < 64; $i++) {
            $entry = $ifd + 2 + 12 * $i;
            if ($u16($entry) === 0x0112) {
                $value = $u16($entry + 8);
                return $value >= 2 && $value <= 8 ? $value : 1;
            }
        }

        return 1;
    }

    private static function stripJpeg(string $data): string
    {
        $length = strlen($data);
        if ($length < 4 || substr($data, 0, 2) !== "\xFF\xD8") {
            return $data;
        }
        $out = "\xFF\xD8";
        $pos = 2;
        $exifSeen = false;
        while ($pos + 2 <= $length) {
            if ($data[$pos] !== "\xFF") {
                return $data; // stray bytes between segments: leave the file alone
            }
            $marker = ord($data[$pos + 1]);
            if ($marker === 0xFF) { // fill byte
                $out .= "\xFF";
                $pos++;
                continue;
            }
            if ($marker === 0xDA || $marker === 0xD9) { // scan data (or end): copy the rest untouched
                return $out.substr($data, $pos);
            }
            if ($marker === 0x01 || ($marker >= 0xD0 && $marker <= 0xD8)) { // markers without a length
                $out .= substr($data, $pos, 2);
                $pos += 2;
                continue;
            }
            if ($pos + 4 > $length) {
                return $data;
            }
            $size = (int) unpack('n', substr($data, $pos + 2, 2))[1];
            if ($size < 2 || $pos + 2 + $size > $length) {
                return $data;
            }
            $segment = substr($data, $pos, 2 + $size);
            $payload = substr($segment, 4);
            if ($marker === 0xE1 && str_starts_with($payload, "Exif\0\0")) {
                $orientation = self::tiffOrientation(substr($payload, 6));
                if ($orientation !== 1 && !$exifSeen) {
                    $app1 = "Exif\0\0".self::minimalTiff($orientation);
                    $out .= "\xFF\xE1".pack('n', strlen($app1) + 2).$app1;
                }
                $exifSeen = true;
            } elseif (!in_array($marker, [0xE1, 0xED, 0xFE], true)) { // keep ICC (APP2), Adobe (APP14), everything else
                $out .= $segment;
            }
            $pos += 2 + $size;
        }

        return $data;
    }

    private static function stripPng(string $data): string
    {
        if (substr($data, 0, 8) !== "\x89PNG\r\n\x1A\n") {
            return $data;
        }
        $length = strlen($data);
        $out = substr($data, 0, 8);
        $pos = 8;
        $exifSeen = false;
        while ($pos + 12 <= $length) {
            $size = (int) unpack('N', substr($data, $pos, 4))[1];
            $type = substr($data, $pos + 4, 4);
            if ($pos + 12 + $size > $length) {
                return $data;
            }
            $chunk = substr($data, $pos, 12 + $size);
            if ($type === 'eXIf') {
                $orientation = self::tiffOrientation(substr($chunk, 8, $size));
                if ($orientation !== 1 && !$exifSeen) {
                    $tiff = self::minimalTiff($orientation);
                    $out .= pack('N', strlen($tiff)).'eXIf'.$tiff.pack('N', crc32('eXIf'.$tiff));
                }
                $exifSeen = true;
            } elseif (!in_array($type, ['tEXt', 'zTXt', 'iTXt', 'tIME'], true)) {
                $out .= $chunk;
            }
            $pos += 12 + $size;
            if ($type === 'IEND') { // anything after IEND is copied verbatim
                return $out.substr($data, $pos);
            }
        }

        return $data;
    }

    private static function stripWebp(string $data): string
    {
        $length = strlen($data);
        if ($length < 12 || substr($data, 0, 4) !== 'RIFF' || substr($data, 8, 4) !== 'WEBP') {
            return $data;
        }
        $chunks = [];
        $pos = 12;
        while ($pos + 8 <= $length) {
            $type = substr($data, $pos, 4);
            $size = (int) unpack('V', substr($data, $pos + 4, 4))[1];
            $total = 8 + $size + ($size & 1);
            if ($pos + 8 + $size > $length) {
                return $data;
            }
            $chunks[] = [$type, $size, substr($data, $pos, min($total, $length - $pos))];
            $pos += $total;
        }
        if ($pos < $length) {
            return $data; // trailing bytes after the last chunk: leave the file alone
        }

        $body = '';
        $keptExif = false;
        $exifSeen = false;
        $changed = false;
        foreach ($chunks as [$type, $size, $chunk]) {
            if ($type === 'EXIF') {
                $tiff = substr($chunk, 8, $size);
                if (str_starts_with($tiff, "Exif\0\0")) {
                    $tiff = substr($tiff, 6);
                }
                $orientation = self::tiffOrientation($tiff);
                $replacement = '';
                if ($orientation !== 1 && !$exifSeen) {
                    $tiff = self::minimalTiff($orientation);
                    $replacement = 'EXIF'.pack('V', strlen($tiff)).$tiff;
                    $keptExif = true;
                }
                $changed = $changed || $replacement !== $chunk;
                $body .= $replacement;
                $exifSeen = true;
            } elseif ($type === 'XMP ') {
                $changed = true;
            } else {
                $body .= $chunk;
            }
        }
        if (!$changed) {
            return $data; // nothing to remove; an inexact RIFF size alone is not metadata
        }
        $result = 'RIFF'.pack('V', 4 + strlen($body)).'WEBP'.$body;
        // Keep the VP8X feature flags in step: XMP is gone, EXIF only if the minimal block stayed.
        if (substr($result, 12, 4) === 'VP8X' && strlen($result) > 20) {
            $flags = ord($result[20]) & ~0x04;
            $flags = $keptExif ? $flags | 0x08 : $flags & ~0x08;
            $result[20] = chr($flags);
        }

        return $result;
    }
}
