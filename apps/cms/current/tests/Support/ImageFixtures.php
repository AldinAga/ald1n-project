<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Services\ProductImageDerivativeService;

/** Synthetic images that carry metadata (no real photos, no real GPS data). */
trait ImageFixtures
{
    /** TIFF block: camera make "SECRETCAM", GPS latitude reference and the given orientation. */
    private function tiffWithGps(int $orientation, bool $bigEndian = false): string
    {
        [$s, $l] = $bigEndian ? ['n', 'N'] : ['v', 'V'];
        $ifd0 = pack($s, 3)
            .pack($s.$s.$l.$l, 0x010F, 2, 10, 50)
            .pack($s.$s.$l, 0x0112, 3, 1).pack($s.$s, $orientation, 0)
            .pack($s.$s.$l.$l, 0x8825, 4, 1, 60)
            .pack($l, 0);
        $gps = pack($s, 1).pack($s.$s.$l, 0x0001, 2, 2)."N\0\0\0".pack($l, 0);

        return ($bigEndian ? "MM\x00\x2A" : "II\x2A\x00").pack($l, 8).$ifd0."SECRETCAM\0".$gps;
    }

    private function plainJpeg(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 200, 30, 30));
        imagefilledrectangle($image, intdiv($width, 2), 0, $width - 1, $height - 1, imagecolorallocate($image, 20, 30, 220));
        ob_start();
        imagejpeg($image, null, 85);
        $jpeg = (string) ob_get_clean();
        imagedestroy($image);
        // GD writes a "CREATOR: gd-jpeg" COM segment after APP0; drop it so fixtures start without any comment.
        $app0 = 4 + (int) unpack('n', substr($jpeg, 4, 2))[1];
        if (substr($jpeg, $app0, 2) === "\xFF\xFE") {
            $jpeg = substr($jpeg, 0, $app0).substr($jpeg, $app0 + 2 + (int) unpack('n', substr($jpeg, $app0 + 2, 2))[1]);
        }

        return $jpeg;
    }

    /** Two-colour JPEG (left red, right blue) with EXIF (GPS, make, orientation) after APP0. */
    private function jpegWithExif(int $width, int $height, int $orientation, bool $bigEndian = false): string
    {
        $jpeg = $this->plainJpeg($width, $height);
        $app1 = "Exif\0\0".$this->tiffWithGps($orientation, $bigEndian);

        return $this->afterApp0($jpeg, "\xFF\xE1".pack('n', strlen($app1) + 2).$app1);
    }

    /** Inserts an ICC profile (APP2) and an Adobe (APP14) segment after APP0. */
    private function withColourSegments(string $jpeg): string
    {
        $icc = "ICC_PROFILE\0\x01\x01".str_repeat('P', 40);
        $adobe = "Adobe\0\x64\x00\x00\x00\x00\x01";

        return $this->afterApp0(
            $jpeg,
            "\xFF\xE2".pack('n', strlen($icc) + 2).$icc."\xFF\xEE".pack('n', strlen($adobe) + 2).$adobe,
        );
    }

    private function afterApp0(string $jpeg, string $segments): string
    {
        $app0 = 4 + (int) unpack('n', substr($jpeg, 4, 2))[1];

        return substr($jpeg, 0, $app0).$segments.substr($jpeg, $app0);
    }

    private function pngChunk(string $type, string $data): string
    {
        return pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
    }

    /** PNG with tEXt, eXIf (GPS make, orientation) and an iCCP chunk after IHDR; optional trailing bytes. */
    private function pngWithMeta(int $orientation = 1, string $trailer = '', bool $bigEndian = false): string
    {
        $image = imagecreatetruecolor(4, 4);
        ob_start();
        imagepng($image);
        $png = (string) ob_get_clean();
        $meta = $this->pngChunk('tEXt', "Comment\0SECRETCAM")
            .$this->pngChunk('eXIf', $this->tiffWithGps($orientation, $bigEndian))
            .$this->pngIccChunk();

        return substr($png, 0, 33).$meta.substr($png, 33).$trailer; // 8 signature + 25 IHDR
    }

    private function pngIccChunk(): string
    {
        return $this->pngChunk('iCCP', "icc\0\0".gzcompress('PROFILEBYTES'));
    }

    /** The orientation entry of a minimal EXIF block (tag, type SHORT, count 1, value), as stored after stripping. */
    private function orientationEntry(int $orientation): string
    {
        return pack('vvV', 0x0112, 3, 1).pack('v', $orientation);
    }

    /** WebP (VP8X) with ICCP and EXIF chunks. */
    private function webpWithMeta(int $orientation = 1, bool $bigEndian = false): string
    {
        $image = imagecreatetruecolor(8, 8);
        ob_start();
        imagewebp($image, null, 80);
        $webp = (string) ob_get_clean();
        $icc = 'ICCPROFILE';
        $exif = $this->tiffWithGps($orientation, $bigEndian);
        if (strlen($exif) & 1) {
            $exif .= "\0";
        }
        $chunks = 'ICCP'.pack('V', strlen($icc)).$icc.substr($webp, 12).'EXIF'.pack('V', strlen($exif)).$exif;
        $vp8x = 'VP8X'.pack('V', 10).chr(0x28)."\0\0\0".substr(pack('V', 7), 0, 3).substr(pack('V', 7), 0, 3); // ICC + EXIF flags

        return 'RIFF'.pack('V', 4 + strlen($vp8x) + strlen($chunks)).'WEBP'.$vp8x.$chunks;
    }

    /** Plain GD WebP whose RIFF size field is deliberately wrong (as some encoders write it). */
    private function webpWithWrongRiffSize(): string
    {
        $image = imagecreatetruecolor(8, 8);
        ob_start();
        imagewebp($image, null, 80);
        $webp = (string) ob_get_clean();

        return substr($webp, 0, 4).pack('V', (int) unpack('V', substr($webp, 4, 4))[1] + 6).substr($webp, 8);
    }

    private function orientationOf(string $bytes): int
    {
        $file = tempnam(sys_get_temp_dir(), 'exif');
        file_put_contents($file, $bytes);
        try {
            return ProductImageDerivativeService::exifOrientation($file);
        } finally {
            @unlink($file);
        }
    }

    /** Bytes of a JPEG from its start-of-scan marker on (the compressed pixels). */
    private function scanData(string $jpeg): string
    {
        return substr($jpeg, (int) strpos($jpeg, "\xFF\xDA"));
    }
}
