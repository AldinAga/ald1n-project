<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Product;
use App\Services\IgSlides\IgSlideRenderer;

/**
 * Cheap hints for the main photo check. They do not look at the picture itself,
 * so cropping or a closed lid is not detected.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class ProductPhotoWarnings
{
    /** @return list<string> */
    public static function of(Product $product): array
    {
        $warnings = [];
        $primary = $product->images->first();
        if ($primary !== null) {
            $path = PublicProductImageFiles::original($primary, (int) $product->id);
            $size = PublicProductImageFiles::size($path);
            if ($size !== null && self::looksLikeScreenshot($size[0], $size[1], (int) filesize((string) $path))) {
                $warnings[] = 'Liči na snimak ekrana';
            }
            if (isset(app(IgSlideRenderer::class)->photoRejections($product)[(int) $primary->id])) {
                $warnings[] = 'Glavna fotografija ne može na slajd';
            }
        }
        if ($product->images->count() === 1) {
            $warnings[] = 'Samo jedna fotografija';
        }

        return $warnings;
    }

    /**
     * Not a usual camera or square shape AND very few bytes per pixel.
     * shortcut: fixed thresholds; tune them if real photos get flagged.
     */
    public static function looksLikeScreenshot(int $width, int $height, int $bytes): bool
    {
        $ratio = max($width, $height) / max(1, min($width, $height));
        foreach ([1.0, 4 / 3, 3 / 2] as $usual) {
            if (abs($ratio - $usual) <= 0.03) {
                return false;
            }
        }

        return $bytes / max(1, $width * $height) < 0.10;
    }
}
