<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Pixel-size guard (read from the header, before any decoder allocates) and
 * metadata removal for product photos. Metadata is dropped losslessly by
 * rewriting the container (JPEG segments, PNG chunks, WebP chunks); only a
 * JPEG whose EXIF orientation is not "normal" is decoded once so the rotation
 * is baked into the pixels before the orientation tag disappears.
 */
final class ProductImageMetadataService
{
    public const MAX_EDGE = 8000;
    private const JPEG_QUALITY = 92;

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
     * Removes EXIF/XMP/IPTC/text metadata from the file in place.
     * With $apply=false nothing is written; the result only says whether the file carries metadata.
     */
    public function sanitize(string $path, bool $apply = true): bool
    {
        $info = self::assertDimensions($path);
        $mime = (string) ($info['mime'] ?? '');
        $data = file_get_contents($path);
        if (!is_string($data)) {
            throw new RuntimeException('Slika nije mogla biti pročitana.');
        }

        $clean = match ($mime) {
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
        $orientation = $mime === 'image/jpeg' ? ProductImageDerivativeService::exifOrientation($path) : 1;
        if ($orientation !== 1) {
            $clean = $this->bakeOrientation($data, $orientation);
        }

        $temporary = $path.'.tmp-'.bin2hex(random_bytes(6));
        if (file_put_contents($temporary, $clean) === false || !@rename($temporary, $path)) {
            @unlink($temporary);
            throw new RuntimeException('Slika bez metapodataka nije mogla biti sačuvana.');
        }
        clearstatcache(true, $path);

        return true;
    }

    private function bakeOrientation(string $data, int $orientation): string
    {
        if (!extension_loaded('gd')) {
            throw new RuntimeException('Uklanjanje rotacije iz metapodataka zahteva PHP GD ekstenziju.');
        }
        $image = @imagecreatefromstring($data);
        if (!$image instanceof \GdImage) {
            throw new RuntimeException('Slika nije mogla biti otvorena.');
        }
        $image = ProductImageDerivativeService::orientGd($image, $orientation);
        ob_start();
        $ok = imagejpeg($image, null, self::JPEG_QUALITY);
        $bytes = (string) ob_get_clean();
        imagedestroy($image);
        if (!$ok || $bytes === '') {
            throw new RuntimeException('Slika nije mogla biti ponovo kodirana.');
        }

        return self::stripJpeg($bytes); // GD adds its own COM segment
    }

    private static function stripJpeg(string $data): string
    {
        $length = strlen($data);
        $out = "\xFF\xD8";
        $pos = 2;
        while ($pos + 2 <= $length) {
            if ($data[$pos] !== "\xFF") {
                throw new RuntimeException('JPEG slika je oštećena.');
            }
            $marker = ord($data[$pos + 1]);
            if ($marker === 0xFF) { // fill byte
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
                throw new RuntimeException('JPEG slika je oštećena.');
            }
            $size = (int) unpack('n', substr($data, $pos + 2, 2))[1];
            if ($size < 2 || $pos + 2 + $size > $length) {
                throw new RuntimeException('JPEG slika je oštećena.');
            }
            // APP1 (EXIF/XMP), APP13 (IPTC/Photoshop), COM
            if (!in_array($marker, [0xE1, 0xED, 0xFE], true)) {
                $out .= substr($data, $pos, 2 + $size);
            }
            $pos += 2 + $size;
        }

        return $out.substr($data, $pos);
    }

    private static function stripPng(string $data): string
    {
        $signature = substr($data, 0, 8);
        if ($signature !== "\x89PNG\r\n\x1A\n") {
            throw new RuntimeException('PNG slika je oštećena.');
        }
        $length = strlen($data);
        $out = $signature;
        $pos = 8;
        while ($pos + 12 <= $length) {
            $size = (int) unpack('N', substr($data, $pos, 4))[1];
            $type = substr($data, $pos + 4, 4);
            if ($pos + 12 + $size > $length) {
                throw new RuntimeException('PNG slika je oštećena.');
            }
            if (!in_array($type, ['eXIf', 'tEXt', 'zTXt', 'iTXt', 'tIME'], true)) {
                $out .= substr($data, $pos, 12 + $size);
            }
            $pos += 12 + $size;
        }

        return $out.substr($data, $pos);
    }

    private static function stripWebp(string $data): string
    {
        $length = strlen($data);
        if ($length < 12 || substr($data, 0, 4) !== 'RIFF' || substr($data, 8, 4) !== 'WEBP') {
            throw new RuntimeException('WebP slika je oštećena.');
        }
        $body = '';
        $dropped = false;
        $pos = 12;
        while ($pos + 8 <= $length) {
            $type = substr($data, $pos, 4);
            $size = (int) unpack('V', substr($data, $pos + 4, 4))[1];
            $total = 8 + $size + ($size & 1);
            if ($pos + 8 + $size > $length) {
                throw new RuntimeException('WebP slika je oštećena.');
            }
            $chunk = substr($data, $pos, $total);
            if ($type === 'EXIF' || $type === 'XMP ') {
                $dropped = true;
            } else {
                if ($type === 'VP8X' && $size >= 1) {
                    $chunk[8] = chr(ord($chunk[8]) & ~0x0C); // clear the EXIF and XMP flags
                }
                $body .= $chunk;
            }
            $pos += $total;
        }
        if (!$dropped) {
            return $data;
        }

        return 'RIFF'.pack('V', 4 + strlen($body)).'WEBP'.$body;
    }
}
