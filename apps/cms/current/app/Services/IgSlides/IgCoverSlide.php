<?php

declare(strict_types=1);

namespace App\Services\IgSlides;

use Throwable;

/**
 * The cover layout, 1080x1350 or square 1080x1080: the photo over the whole slide,
 * logo, badges and title on top, a panel with brand, CPU, price and specifications at
 * the bottom. Bottom parts are placed from the bottom edge, so nothing is cut off.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class IgCoverSlide
{
    private const M = 48;
    private const INK = 'eef2f5';
    private const MUTED = 'a7b4bd';
    private const SURFACE = '0d1216';
    private const PANEL = '182026';
    private const LINE = 'cedeea';

    /**
     * @param array{title: string, os: ?string, cpu: ?array{vendor: string, small: string, big: string}, specs: list<array{string, string}>} $data
     * @param array{badge: ?string, brand: string, price: string, logo: string, brand_logo: ?string, cpu_badge: ?string, gpu_badge: ?string, instagram: string, tiktok: string, handle: string} $extra
     */
    public static function draw(SlideCanvas $canvas, object $photo, array $data, array $extra): void
    {
        if ($canvas->height() < 1350) {
            self::square($canvas, $photo, $data, $extra);

            return;
        }
        self::background($canvas, $photo);
        self::scrim($canvas, 0, 520, 0.84, 0.0);
        self::scrim($canvas, 700, $canvas->height(), 0.0, 0.94);
        self::header($canvas, $data['os'], $extra);
        self::title($canvas, $data['title']);
        self::panel($canvas, $data, $extra);
        self::footer($canvas, $extra);
    }

    /** 1:1: the whole photo (never cropped) on the left, brand, CPU, price and specifications on the right. */
    private static function square(SlideCanvas $canvas, object $photo, array $data, array $extra): void
    {
        $canvas->blurBackground($photo, 0.6);
        self::header($canvas, $data['os'], $extra);
        self::title($canvas, $data['title']);
        $canvas->drawContain($photo, self::M, 350, 564, 626);
        $canvas->roundRect(636, 350, 396, 626, 34, self::PANEL, 0.86);
        self::marks($canvas, $extra, 660, 372, 1008, $extra['gpu_badge'] === null ? 200 : 96);
        $price = $extra['price'];
        for ($px = 96; $px > 48 && $canvas->measure($price, $px, true) > 348; $px -= 4);
        $canvas->text($price, 1008 - $canvas->measure($price, $px, true), 566, $px, true, self::INK);
        foreach ($data['specs'] as $i => [$value, $label]) {
            $y = 590 + $i * 75;
            $canvas->roundRect(660, $y, 348, 2, 0, self::LINE, 0.2);
            $canvas->text(self::fit($canvas, $value, 348, 34), 660, $y + 40, 34, true, self::INK);
            $canvas->text($label, 660, $y + 66, 21, false, self::MUTED);
        }
        self::footer($canvas, $extra);
    }

    /** Fills the slide and crops around the part of the photo with the most detail. */
    private static function background(SlideCanvas $canvas, object $photo): void
    {
        [$sw, $sh] = $canvas->size($photo);
        $w = $canvas->width();
        $h = $canvas->height();
        $scale = max($w / $sw, $h / $sh);
        $dw = (int) ceil($sw * $scale);
        $dh = (int) ceil($sh * $scale);
        $wide = $dw - $w > $dh - $h;
        $grid = $canvas->luminance($photo, 64, 64);
        $detail = array_fill(0, 64, 0);
        foreach ($grid as $y => $row) {
            foreach ($row as $x => $value) {
                $edge = abs($value - ($row[$x + 1] ?? $value)) + abs($value - ($grid[$y + 1][$x] ?? $value));
                $detail[$wide ? $x : $y] += $edge;
            }
        }
        $window = max(1, min(64, (int) round(64 * ($wide ? $w / $dw : $h / $dh))));
        $sum = array_sum(array_slice($detail, 0, $window));
        // Ties keep the middle.
        $best = intdiv(64 - $window, 2);
        $bestSum = array_sum(array_slice($detail, $best, $window));
        for ($i = 0; $i + $window <= 64; $i++) {
            if ($sum > $bestSum) {
                [$best, $bestSum] = [$i, $sum];
            }
            $sum += ($detail[$i + $window] ?? 0) - $detail[$i];
        }
        $at = $window === 64 ? 0.5 : $best / (64 - $window);
        $canvas->drawContain($photo, -(int) round(($dw - $w) * ($wide ? $at : 0.5)), -(int) round(($dh - $h) * ($wide ? 0.5 : $at)), $dw, $dh);
    }

    private static function scrim(SlideCanvas $canvas, int $from, int $to, float $top, float $bottom): void
    {
        for ($y = $from; $y < $to; $y += 2) {
            $alpha = $top + ($bottom - $top) * ($y - $from) / max(1, $to - $from);
            $canvas->roundRect(0, $y, $canvas->width(), 2, 0, self::SURFACE, $alpha);
        }
    }

    private static function header(SlideCanvas $canvas, ?string $os, array $extra): void
    {
        $right = $canvas->width() - self::M;
        if (!self::picture($canvas, $extra['logo'], 42, 30, 240, 150)) {
            $canvas->text('AP.Computers', self::M, 104, 58, true, self::INK);
        }
        if ($extra['badge'] !== null) {
            $w = $canvas->measure($extra['badge'], 30, true) + 64;
            $canvas->roundRect($right - $w, 62, $w, 60, 30, '3557c7');
            $canvas->text($extra['badge'], $right - $w + 32, 103, 30, true, 'ffffff');
        }
        if ($os !== null) {
            $w = $canvas->measure($os, 22, true) + 28;
            $canvas->roundRect($right - $w, 136, $w, 46, 12, self::PANEL, 0.86);
            $canvas->text($os, $right - $w + 14, 167, 22, true, self::INK);
        }
    }

    private static function title(SlideCanvas $canvas, string $title): void
    {
        $max = $canvas->width() - 2 * self::M;
        for ($px = 78; $px > 56 && $canvas->measure($title, $px, true) > $max; $px -= 2);
        $lines = [$title];
        if ($canvas->measure($title, $px, true) > $max) {
            $px = 56;
            $lines = [''];
            foreach (preg_split('/\s+/u', $title, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
                $i = count($lines) - 1;
                $try = ltrim($lines[$i].' '.$word);
                if ($lines[$i] === '' || $canvas->measure($try, $px, true) <= $max) {
                    $lines[$i] = $try;
                } elseif ($i === 0) {
                    $lines[] = $word;
                } else {
                    $lines[$i] = $try; // the second line takes the rest and is shortened below
                }
            }
        }
        foreach ($lines as $i => $line) {
            $canvas->gradientText(self::fit($canvas, $line, $max, $px), self::M, 270 + ($px > 56 ? 16 : 0) + $i * 68 - ($canvas->height() < 1350 ? 36 : 0), $px, true, 'ffffff', 'c6d6ff');
        }
    }

    private static function panel(SlideCanvas $canvas, array $data, array $extra): void
    {
        $left = self::M + 32;
        $right = $canvas->width() - self::M - 32;
        $specs = $data['specs'];
        $d = $canvas->height() - 1350;
        $top = ($specs === [] ? 1098 : 968) + $d;
        $canvas->roundRect(self::M, $top, $canvas->width() - 2 * self::M, 1238 + $d - $top, 34, self::PANEL, 0.82);

        $rowTop = $top + 22;
        $x = self::marks($canvas, $extra, $left, $rowTop, $right, 200);
        $price = $extra['price'];
        for ($px = 108; $px > 60 && $canvas->measure($price, $px, true) > $right - $x - 16; $px -= 4);
        $canvas->text($price, $right - $canvas->measure($price, $px, true), $rowTop + 100, $px, true, self::INK);

        if ($specs === []) {
            return;
        }
        $canvas->roundRect($left, 1108 + $d, $right - $left, 2, 0, self::LINE, 0.2);
        $count = count($specs);
        $px = $count < 4 ? 42 : ($count === 4 ? 36 : 31);
        do {
            $widths = array_map(static fn (array $s): int => max($canvas->measure($s[0], $px, true), $canvas->measure($s[1], $count < 5 ? 25 : 21, false)), $specs);
            $fits = array_sum($widths) + ($count - 1) * 36 <= $right - $left;
        } while (!$fits && --$px > 22);
        if (!$fits) { // one endless value: cut every column to an equal share
            $slot = intdiv($right - $left - ($count - 1) * 36, $count);
            $specs = array_map(static fn (array $s): array => [self::fit($canvas, $s[0], $slot, $px), self::fit($canvas, $s[1], $slot, 25)], $specs);
            $widths = array_fill(0, $count, $slot);
        }
        $gap = $count > 1 ? ($right - $left - array_sum($widths)) / ($count - 1) : 0;
        $x = (float) $left;
        foreach ($specs as $i => [$value, $label]) {
            if ($i > 0) {
                $canvas->roundRect((int) round($x - $gap / 2), 1132 + $d, 2, 76, 0, self::LINE, 0.2);
            }
            $canvas->text($value, (int) round($x), 1167 + $d, $px, true, self::INK);
            $canvas->text($label, (int) round($x), 1201 + $d, $count < 5 ? 25 : 21, false, self::MUTED);
            $x += $widths[$i] + $gap;
        }
    }

    /**
     * Brand (logo or name), processor badge and graphics badge from $x, none past $right; returns the x
     * behind them. A badge is only ever the maker's original file: without one the chip stays in the
     * specification text.
     */
    private static function marks(SlideCanvas $canvas, array $extra, int $x, int $rowTop, int $right, int $logoMax): int
    {
        $size = $extra['brand_logo'] === null ? false : @getimagesize($extra['brand_logo']);
        // The logo takes its own width, so a round one sits right next to the processor badge.
        $logoW = $size === false ? 0 : min($logoMax, (int) round(80 * $size[0] / $size[1]));
        if ($logoW > 0 && self::picture($canvas, $extra['brand_logo'], $x, $rowTop + 16, $logoW, 80)) {
            $x += $logoW + 16;
        } elseif ($extra['brand'] !== '') {
            $name = self::fit($canvas, $extra['brand'], 190, 40);
            $w = $canvas->measure($name, 40, true) + 36;
            $canvas->roundRect($x, $rowTop + 21, $w, 66, 8, 'ffffff');
            $canvas->text($name, $x + 18, $rowTop + 68, 40, true, '14171a');
            $x += $w + 24;
        }
        if ($extra['cpu_badge'] !== null && self::picture($canvas, $extra['cpu_badge'], $x, $rowTop + 2, 108, 108)) {
            $x += 108 + 24;
        }
        $gpuW = min(150, $right - $x);
        if ($extra['gpu_badge'] !== null && self::picture($canvas, $extra['gpu_badge'], $x, $rowTop + 2, $gpuW, 108)) {
            $x += $gpuW + 24;
        }

        return $x;
    }

    /** Instagram and TikTok marks and the handle, centred. */
    private static function footer(SlideCanvas $canvas, array $extra): void
    {
        $handle = $extra['handle'];
        $x = intdiv($canvas->width() - (2 * 52 + 2 * 14 + $canvas->measure($handle, 34, true)), 2);
        $y = $canvas->height() - 78;
        self::picture($canvas, $extra['instagram'], $x, $y, 52, 52);
        $x += 66;
        self::picture($canvas, $extra['tiktok'], $x, $y, 52, 52);
        $canvas->text($handle, $x + 66, $y + 39, 34, true, self::INK);
    }

    private static function picture(SlideCanvas $canvas, string $path, int $x, int $y, int $w, int $h): bool
    {
        if ($path === '' || !is_file($path)) {
            return false;
        }
        try {
            $canvas->drawContain($canvas->loadImage($path, 1), $x, $y, $w, $h);
        } catch (Throwable) {
            return false;
        }

        return true;
    }

    private static function fit(SlideCanvas $canvas, string $text, int $max, int $px): string
    {
        if ($canvas->measure($text, $px, true) <= $max) {
            return $text;
        }
        while ($text !== '' && $canvas->measure($text.'…', $px, true) > $max) {
            $text = rtrim(mb_substr($text, 0, -1));
        }

        return $text.'…';
    }
}
