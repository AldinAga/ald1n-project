<?php

declare(strict_types=1);

namespace App\Services\IgSlides;

use Imagick;
use ImagickDraw;
use ImagickPixel;
use RuntimeException;

/**
 * Imagick back end, chosen only when the extension is loaded. IgSlideRenderer
 * falls back to GD when anything here throws.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class ImagickSlideCanvas implements SlideCanvas
{
    private Imagick $im;

    /** @param array{regular: string, bold: string} $fonts */
    public function __construct(private readonly int $w, private readonly int $h, private readonly array $fonts, private readonly int $maxPixels = 16_000_000)
    {
        if (!extension_loaded('imagick') || !class_exists(Imagick::class)) {
            throw new RuntimeException('Imagick is not loaded.');
        }
        // Process-wide ImageMagick limits, so a large photo fails with an exception instead of exhausting the host.
        Imagick::setResourceLimit(Imagick::RESOURCETYPE_AREA, $maxPixels);
        Imagick::setResourceLimit(Imagick::RESOURCETYPE_MEMORY, 256 * 1024 * 1024);
        Imagick::setResourceLimit(Imagick::RESOURCETYPE_MAP, 256 * 1024 * 1024);
        $this->im = new Imagick();
        $this->im->newImage($w, $h, new ImagickPixel('#000000'));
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
        $g = new Imagick();
        $g->newPseudoImage($this->w, $this->h, 'gradient:#'.ltrim($top, '#').'-#'.ltrim($bottom, '#'));
        $this->im->compositeImage($g, Imagick::COMPOSITE_OVER, 0, 0);
    }

    public function loadImage(string $path, int $orientation, int $extraDegrees = 0): object
    {
        $info = @getimagesize($path);
        if ($info === false || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > $this->maxPixels) {
            throw new RuntimeException('Photo is unreadable or too large.');
        }
        $img = new Imagick($path.'[0]'); // first frame only (animated WebP/PNG)
        $img->setImageOrientation(Imagick::ORIENTATION_TOPLEFT);
        if (max($img->getImageWidth(), $img->getImageHeight()) > 2000) {
            $img->thumbnailImage(2000, 2000, true);
        }
        $none = new ImagickPixel('none');
        match ($orientation) {
            2 => $img->flopImage(),
            3 => $img->rotateImage($none, 180),
            4 => $img->flipImage(),
            5 => $img->transposeImage(),
            6 => $img->rotateImage($none, 90),
            7 => $img->transverseImage(),
            8 => $img->rotateImage($none, 270),
            default => null,
        };
        if ($extraDegrees % 360 !== 0) {
            $img->rotateImage($none, $extraDegrees % 360);
        }

        return $img;
    }

    public function size(object $image): array
    {
        /** @var Imagick $image */
        return [$image->getImageWidth(), $image->getImageHeight()];
    }

    public function luminance(object $image, int $cols, int $rows): array
    {
        /** @var Imagick $image */
        $small = clone $image;
        $small->resizeImage($cols, $rows, Imagick::FILTER_BOX, 1);
        $rgb = $small->exportImagePixels(0, 0, $cols, $rows, 'RGB', Imagick::PIXEL_CHAR);
        $out = [];
        for ($i = 0; $i < $cols * $rows; $i++) {
            $out[intdiv($i, $cols)][$i % $cols] = (299 * $rgb[3 * $i] + 587 * $rgb[3 * $i + 1] + 114 * $rgb[3 * $i + 2]) / 1000;
        }

        return $out;
    }

    public function blurBackground(object $image, float $dim): void
    {
        /** @var Imagick $image */
        $small = clone $image;
        $sw = max(8, intdiv($this->w, 4));
        $sh = max(8, intdiv($this->h, 4));
        $small->cropThumbnailImage($sw, $sh);
        $small->blurImage(0, 6);
        $small->resizeImage($this->w, $this->h, Imagick::FILTER_TRIANGLE, 1);
        $this->im->compositeImage($small, Imagick::COMPOSITE_OVER, 0, 0);
        // Black veil of opacity $dim: every colour channel keeps (1 - $dim) of its value.
        $this->im->evaluateImage(Imagick::EVALUATE_MULTIPLY, 1.0 - max(0.0, min(1.0, $dim)), Imagick::CHANNEL_RED | Imagick::CHANNEL_GREEN | Imagick::CHANNEL_BLUE);
    }

    public function drawContain(object $image, int $x, int $y, int $w, int $h): void
    {
        /** @var Imagick $image */
        $sw = $image->getImageWidth();
        $sh = $image->getImageHeight();
        $scale = min($w / $sw, $h / $sh);
        $dw = max(1, (int) round($sw * $scale));
        $dh = max(1, (int) round($sh * $scale));
        $c = clone $image;
        $c->resizeImage($dw, $dh, Imagick::FILTER_LANCZOS, 1);
        $this->im->compositeImage($c, Imagick::COMPOSITE_OVER, $x + intdiv($w - $dw, 2), $y + intdiv($h - $dh, 2));
    }

    public function roundRect(int $x, int $y, int $w, int $h, int $radius, string $hex, float $alpha = 1.0): void
    {
        $this->rect($x, $y, $w, $h, $radius, $hex, $alpha);
    }

    public function text(string $text, int $x, int $baseline, int $px, bool $bold, string $hex): void
    {
        $this->im->annotateImage($this->draw($px, $bold, $hex), $x, $baseline, 0, $text);
    }

    public function gradientText(string $text, int $x, int $baseline, int $px, bool $bold, string $from, string $to): void
    {
        $pad = (int) ceil($px * 0.3);
        $tw = $this->measure($text, $px, $bold) + 2 * $pad;
        $th = (int) ceil($px * 1.5);
        $ascent = (int) round($px * 1.1);
        $mask = new Imagick();
        $mask->newImage($tw, $th, new ImagickPixel('none'));
        $mask->annotateImage($this->draw($px, $bold, 'ffffff'), $pad, $ascent, 0, $text);
        // Vertical gradient built sideways, then turned so "from" is on the left.
        $grad = new Imagick();
        $grad->newPseudoImage($th, $tw, 'gradient:#'.ltrim($from, '#').'-#'.ltrim($to, '#'));
        $grad->rotateImage(new ImagickPixel('none'), 270);
        $grad->setImageAlphaChannel(Imagick::ALPHACHANNEL_SET); // DSTIN needs an alpha channel on the gradient
        $grad->compositeImage($mask, Imagick::COMPOSITE_DSTIN, 0, 0);
        $this->im->compositeImage($grad, Imagick::COMPOSITE_OVER, $x - $pad, $baseline - $ascent);
    }

    public function measure(string $text, int $px, bool $bold): int
    {
        $m = $this->im->queryFontMetrics($this->draw($px, $bold, 'ffffff'), $text);

        return (int) round((float) $m['textWidth']);
    }

    public function jpeg(int $quality): string
    {
        $out = clone $this->im;
        $out->setImageFormat('jpeg');
        $out->setImageCompressionQuality(max(1, min(100, $quality)));
        $out->stripImage();

        return $out->getImageBlob();
    }

    private function rect(int $x, int $y, int $w, int $h, int $radius, string $hex, float $alpha): void
    {
        $d = new ImagickDraw();
        $d->setFillColor(new ImagickPixel(self::css($hex, $alpha)));
        // ImageMagick draws nothing for a rounded rectangle with a zero radius.
        $r = max(0, min($radius, intdiv(min($w, $h), 2)));
        if ($r === 0) {
            $d->rectangle($x, $y, $x + $w - 1, $y + $h - 1);
        } else {
            $d->roundRectangle($x, $y, $x + $w - 1, $y + $h - 1, $r, $r);
        }
        $this->im->drawImage($d);
    }

    private function draw(int $px, bool $bold, string $hex): ImagickDraw
    {
        $d = new ImagickDraw();
        $d->setFont($bold ? $this->fonts['bold'] : $this->fonts['regular']);
        $d->setFontSize($px);
        $d->setTextAntialias(true);
        $d->setFillColor(new ImagickPixel(self::css($hex, 1.0)));

        return $d;
    }

    private static function css(string $hex, float $alpha): string
    {
        $hex = ltrim($hex, '#');

        return sprintf('rgba(%d,%d,%d,%.3F)', hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2)), max(0.0, min(1.0, $alpha)));
    }
}
