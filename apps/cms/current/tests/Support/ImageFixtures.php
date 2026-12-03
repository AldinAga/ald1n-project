<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Services\ProductImageDerivativeService;

/** Synthetic images that carry metadata (no real photos, no real GPS data). */
trait ImageFixtures
{
    /** JPEG with an EXIF block: camera make, GPS latitude reference and the given orientation. */
    private function jpegWithExif(int $width, int $height, int $orientation): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 200, 30, 30));
        ob_start();
        imagejpeg($image, null, 90);
        $jpeg = $this->withoutGdComment((string) ob_get_clean());
        imagedestroy($image);

        $ifd0 = pack('v', 3)
            .pack('vvVV', 0x010F, 2, 10, 50)
            .pack('vvV', 0x0112, 3, 1).pack('vv', $orientation, 0)
            .pack('vvVV', 0x8825, 4, 1, 60)
            .pack('V', 0);
        $gps = pack('v', 1).pack('vvV', 0x0001, 2, 2)."N\0\0\0".pack('V', 0);
        $app1 = "Exif\0\0"."II\x2A\x00".pack('V', 8).$ifd0."SECRETCAM\0".$gps;

        return substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($app1) + 2).$app1.substr($jpeg, 2);
    }

    private function plainJpeg(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        ob_start();
        imagejpeg($image, null, 80);

        return $this->withoutGdComment((string) ob_get_clean());
    }

    /** GD writes a "CREATOR: gd-jpeg" COM segment after APP0; drop it so fixtures start without any comment. */
    private function withoutGdComment(string $jpeg): string
    {
        $app0 = 2 + 2 + (int) unpack('n', substr($jpeg, 4, 2))[1];
        if (substr($jpeg, $app0, 2) !== "\xFF\xFE") {
            return $jpeg;
        }
        $comment = 2 + (int) unpack('n', substr($jpeg, $app0 + 2, 2))[1];

        return substr($jpeg, 0, $app0).substr($jpeg, $app0 + $comment);
    }

    private function pngWithTextChunk(): string
    {
        $image = imagecreatetruecolor(4, 4);
        ob_start();
        imagepng($image);
        $png = (string) ob_get_clean();
        $data = "Comment\0SECRETCAM";
        $chunk = pack('N', strlen($data)).'tEXt'.$data.pack('N', crc32('tEXt'.$data));

        return substr($png, 0, 33).$chunk.substr($png, 33); // 8 signature + 25 IHDR
    }

    private function webpWithExif(): string
    {
        $image = imagecreatetruecolor(8, 8);
        ob_start();
        imagewebp($image, null, 80);
        $webp = (string) ob_get_clean();
        $exif = "SECRETCAM\0";
        $chunks = substr($webp, 12).'EXIF'.pack('V', strlen($exif)).$exif;
        // Extended header (VP8X) with the EXIF flag set, canvas 8x8.
        $vp8x = 'VP8X'.pack('V', 10).chr(0x08)."\0\0\0".substr(pack('V', 7), 0, 3).substr(pack('V', 7), 0, 3);

        return 'RIFF'.pack('V', 4 + strlen($vp8x) + strlen($chunks)).'WEBP'.$vp8x.$chunks;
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
}
