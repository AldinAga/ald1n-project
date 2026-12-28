<?php

declare(strict_types=1);

namespace App\Services\IgSlides;

use App\Services\ProductImageDerivativeService;
use App\Services\ProductImageMetadataService;
use GdImage;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * GD back end (always available in CI). Needs FreeType for text.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class GdSlideCanvas implements SlideCanvas
{
    private GdImage $im;

    /** @param array{regular: string, bold: string} $fonts */
    public function __construct(private readonly int $w, private readonly int $h, private readonly array $fonts, private readonly int $maxPixels = 16_000_000)
    {
        if (!extension_loaded('gd') || !function_exists('imagettftext')) {
            throw new RuntimeException('GD with FreeType is required.'); // the server is lacking, not the product
        }
        $this->im = imagecreatetruecolor($w, $h);
        imagealphablending($this->im, true);
    }

    public function width(): int
    {
        return $this->w;
    }

    public function height(): int
    {
        return $this->h;
    }

    public function gradient(string $top, string $bottom): void
    {
        [$r1, $g1, $b1] = self::rgb($top);
        [$r2, $g2, $b2] = self::rgb($bottom);
        for ($y = 0; $y < $this->h; $y++) {
            $t = $y / max(1, $this->h - 1);
            $c = imagecolorallocate($this->im, (int) round($r1 + ($r2 - $r1) * $t), (int) round($g1 + ($g2 - $g1) * $t), (int) round($b1 + ($b2 - $b1) * $t));
            imageline($this->im, 0, $y, $this->w - 1, $y, $c);
        }
    }

    public function loadImage(string $path, int $orientation, int $extraDegrees = 0): object
    {
        $info = @getimagesize($path);
        if ($info === false || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > $this->maxPixels) {
            Log::warning('IG slide: photo is unreadable or above the pixel limit.', ['file' => basename($path)]);
            throw new RuntimeException('Photo is unreadable or too large.');
        }
        try {
            ProductImageMetadataService::assertMemoryFor($info, 2); // the bitmap, plus a second one while rotating
        } catch (RuntimeException) {
            throw new IgSlideUnavailable('Photo is too large for the memory of this server.');
        }
        $data = @file_get_contents($path);
        $src = is_string($data) ? @imagecreatefromstring($data) : false;
        if (!$src instanceof GdImage) {
            Log::warning('IG slide: photo cannot be decoded.', ['file' => basename($path)]);
            throw new RuntimeException('Photo cannot be decoded.');
        }
        // Shrink first: everything drawn is at most canvas sized, so big sources only cost time.
        $max = 2000;
        $sw = imagesx($src);
        $sh = imagesy($src);
        if (max($sw, $sh) > $max) {
            $scale = $max / max($sw, $sh);
            $small = imagecreatetruecolor((int) max(1, round($sw * $scale)), (int) max(1, round($sh * $scale)));
            // Keep the alpha channel of a PNG: copy it as is onto a transparent bitmap.
            imagealphablending($small, false);
            imagesavealpha($small, true);
            imagefill($small, 0, 0, (int) imagecolorallocatealpha($small, 0, 0, 0, 127));
            imagecopyresampled($small, $src, 0, 0, 0, 0, imagesx($small), imagesy($small), $sw, $sh);
            $src = $small;
        }
        $src = ProductImageDerivativeService::orientGd($src, $orientation);
        if ($extraDegrees % 360 !== 0) {
            $turned = imagerotate($src, -($extraDegrees % 360), (int) imagecolorallocatealpha($src, 0, 0, 0, 127));
            if ($turned !== false) {
                imagesavealpha($turned, true);
                $src = $turned;
            }
        }

        return $src;
    }

    public function size(object $image): array
    {
        /** @var GdImage $image */
        return [imagesx($image), imagesy($image)];
    }

    public function luminance(object $image, int $cols, int $rows): array
    {
        /** @var GdImage $image */
        $small = imagecreatetruecolor($cols, $rows);
        imagecopyresampled($small, $image, 0, 0, 0, 0, $cols, $rows, imagesx($image), imagesy($image));
        $out = [];
        for ($y = 0; $y < $rows; $y++) {
            for ($x = 0; $x < $cols; $x++) {
                $rgb = imagecolorat($small, $x, $y);
                $out[$y][$x] = (299 * (($rgb >> 16) & 255) + 587 * (($rgb >> 8) & 255) + 114 * ($rgb & 255)) / 1000;
            }
        }

        return $out;
    }

    public function blurBackground(object $image, float $dim): void
    {
        /** @var GdImage $image */
        $sw = imagesx($image);
        $sh = imagesy($image);
        $target = $this->w / $this->h;
        if ($sw / $sh > $target) {
            $cw = (int) round($sh * $target);
            $cx = intdiv($sw - $cw, 2);
            $cy = 0;
            $ch = $sh;
        } else {
            $cw = $sw;
            $cx = 0;
            $ch = (int) round($sw / $target);
            $cy = intdiv($sh - $ch, 2);
        }
        $smallW = max(8, intdiv($this->w, 8));
        $smallH = max(8, intdiv($this->h, 8));
        $small = imagecreatetruecolor($smallW, $smallH);
        imagecopyresampled($small, $image, 0, 0, $cx, $cy, $smallW, $smallH, $cw, $ch);
        for ($i = 0; $i < 6; $i++) {
            imagefilter($small, IMG_FILTER_GAUSSIAN_BLUR);
        }
        imagecopyresampled($this->im, $small, 0, 0, 0, 0, $this->w, $this->h, $smallW, $smallH);
        imagefilledrectangle($this->im, 0, 0, $this->w - 1, $this->h - 1, $this->color('000000', $dim)); // $dim = opacity of the black veil, as in ImagickSlideCanvas
    }

    public function drawContain(object $image, int $x, int $y, int $w, int $h): void
    {
        /** @var GdImage $image */
        $sw = imagesx($image);
        $sh = imagesy($image);
        $scale = min($w / $sw, $h / $sh);
        $dw = max(1, (int) round($sw * $scale));
        $dh = max(1, (int) round($sh * $scale));
        imagecopyresampled($this->im, $image, $x + intdiv($w - $dw, 2), $y + intdiv($h - $dh, 2), 0, 0, $dw, $dh, $sw, $sh);
    }

    public function roundRect(int $x, int $y, int $w, int $h, int $radius, string $hex, float $alpha = 1.0): void
    {
        $r = max(0, min($radius, intdiv(min($w, $h), 2)));
        $c = $this->color($hex, $alpha);
        if ($h - 2 * $r > 0) {
            imagefilledrectangle($this->im, $x, $y + $r, $x + $w - 1, $y + $h - $r - 1, $c);
        }
        if ($r > 0) { // GD swaps reversed corners, so a zero radius would paint these rows twice
            imagefilledrectangle($this->im, $x + $r, $y, $x + $w - $r - 1, $y + $r - 1, $c);
            imagefilledrectangle($this->im, $x + $r, $y + $h - $r, $x + $w - $r - 1, $y + $h - 1, $c);
        }
        // Corners are drawn pixel by pixel so they are anti-aliased and never overlap (alpha stays exact).
        for ($i = 0; $i < $r; $i++) {
            for ($j = 0; $j < $r; $j++) {
                $coverage = max(0.0, min(1.0, $r - hypot($r - ($i + 0.5), $r - ($j + 0.5)) + 0.5));
                if ($coverage <= 0.0) {
                    continue;
                }
                $pc = $this->color($hex, $alpha * $coverage);
                imagesetpixel($this->im, $x + $i, $y + $j, $pc);
                imagesetpixel($this->im, $x + $w - 1 - $i, $y + $j, $pc);
                imagesetpixel($this->im, $x + $i, $y + $h - 1 - $j, $pc);
                imagesetpixel($this->im, $x + $w - 1 - $i, $y + $h - 1 - $j, $pc);
            }
        }
    }

    public function text(string $text, int $x, int $baseline, int $px, bool $bold, string $hex): void
    {
        imagettftext($this->im, $px * 0.75, 0, $x, $baseline, $this->color($hex), $this->font($bold), $text);
    }

    public function gradientText(string $text, int $x, int $baseline, int $px, bool $bold, string $from, string $to): void
    {
        $pad = (int) ceil($px * 0.3);
        $tw = $this->measure($text, $px, $bold) + 2 * $pad;
        $th = (int) ceil($px * 1.5);
        $layer = imagecreatetruecolor($tw, $th);
        imagealphablending($layer, false);
        imagesavealpha($layer, true);
        imagefill($layer, 0, 0, imagecolorallocatealpha($layer, 0, 0, 0, 127));
        imagealphablending($layer, true);
        $ascent = (int) round($px * 1.1);
        imagettftext($layer, $px * 0.75, 0, $pad, $ascent, imagecolorallocate($layer, 255, 255, 255), $this->font($bold), $text);
        imagealphablending($layer, false);
        [$r1, $g1, $b1] = self::rgb($from);
        [$r2, $g2, $b2] = self::rgb($to);
        for ($ix = 0; $ix < $tw; $ix++) {
            $t = $ix / max(1, $tw - 1);
            $r = (int) round($r1 + ($r2 - $r1) * $t);
            $g = (int) round($g1 + ($g2 - $g1) * $t);
            $b = (int) round($b1 + ($b2 - $b1) * $t);
            for ($iy = 0; $iy < $th; $iy++) {
                $alpha = (imagecolorat($layer, $ix, $iy) >> 24) & 0x7F;
                if ($alpha < 127) {
                    imagesetpixel($layer, $ix, $iy, imagecolorallocatealpha($layer, $r, $g, $b, $alpha));
                }
            }
        }
        imagealphablending($layer, true);
        imagecopy($this->im, $layer, $x - $pad, $baseline - $ascent, 0, 0, $tw, $th);
    }

    public function measure(string $text, int $px, bool $bold): int
    {
        $box = imagettfbbox($px * 0.75, 0, $this->font($bold), $text);

        return $box === false ? 0 : (int) ($box[2] - $box[0]);
    }

    public function jpeg(int $quality): string
    {
        ob_start();
        imagejpeg($this->im, null, max(1, min(100, $quality)));

        return (string) ob_get_clean();
    }

    private function font(bool $bold): string
    {
        return $bold ? $this->fonts['bold'] : $this->fonts['regular'];
    }

    private function color(string $hex, float $alpha = 1.0): int
    {
        [$r, $g, $b] = self::rgb($hex);

        return (int) imagecolorallocatealpha($this->im, $r, $g, $b, (int) round(127 * (1 - max(0.0, min(1.0, $alpha)))));
    }

    /** @return array{int, int, int} */
    private static function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [(int) hexdec(substr($hex, 0, 2)), (int) hexdec(substr($hex, 2, 2)), (int) hexdec(substr($hex, 4, 2))];
    }
}
