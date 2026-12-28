<?php

declare(strict_types=1);

namespace App\Services\IgSlides;

/**
 * Drawing primitives shared by the GD and Imagick back ends. Colours are
 * "rrggbb" hex strings, coordinates are pixels, text size is in pixels and
 * y is the text baseline.
 *
 * @author Ald1n <https://ald1n.com>
 */
interface SlideCanvas
{
    public function width(): int;

    public function height(): int;

    public function gradient(string $top, string $bottom): void;

    /** Loads a photo with EXIF orientation applied by hand plus an extra clockwise rotation. */
    public function loadImage(string $path, int $orientation, int $extraDegrees = 0): object;

    /** @return array{int, int} width and height of a loaded photo */
    public function size(object $image): array;

    /** @return array<int, array<int, int|float>> brightness of the photo shrunk to $cols x $rows, as [y][x] */
    public function luminance(object $image, int $cols, int $rows): array;

    /** Fills the canvas with a blurred, dimmed "cover" version of the photo. */
    public function blurBackground(object $image, float $dim): void;

    public function drawContain(object $image, int $x, int $y, int $w, int $h): void;

    public function roundRect(int $x, int $y, int $w, int $h, int $radius, string $hex, float $alpha = 1.0): void;

    public function text(string $text, int $x, int $baseline, int $px, bool $bold, string $hex): void;

    public function gradientText(string $text, int $x, int $baseline, int $px, bool $bold, string $from, string $to): void;

    public function measure(string $text, int $px, bool $bold): int;

    public function jpeg(int $quality): string;
}
