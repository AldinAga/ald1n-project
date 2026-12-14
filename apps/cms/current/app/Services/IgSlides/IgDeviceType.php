<?php

declare(strict_types=1);

namespace App\Services\IgSlides;

use App\Models\Product;
use Illuminate\Support\Str;

/**
 * Badge on the title slide. PUNJAČ, PERIFERIJA (monitor, keyboard, mouse) and KOMPONENTA come from the product type,
 * GAMING / WORKSTATION / OFFICE from the series name (config/ig_slides.php).
 * Anything unknown returns null and the slide has no badge.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class IgDeviceType
{
    public static function label(Product $product): ?string
    {
        $cfg = (array) config('ig_slides.device');
        $type = self::norm(($product->type?->slug ?? '').' '.($product->type?->name ?? ''));
        // shortcut: a product without any type is judged by its name (type-less monitors/keyboards), a typed one never is.
        $subject = $type !== '' ? $type : self::norm((string) $product->name);
        foreach (['PUNJAČ', 'PERIFERIJA', 'KOMPONENTA'] as $label) {
            if (self::matches($subject,(array) ($cfg['type_keywords'][$label] ?? []))) {
                return $label;
            }
        }
        $line = self::norm((string) ($product->line?->name ?? ''));
        foreach (['GAMING', 'WORKSTATION', 'OFFICE'] as $label) {
            if (self::matches($line, (array) ($cfg['line_keywords'][$label] ?? []))) {
                return $label;
            }
        }

        return null;
    }

    private static function norm(string $value): string
    {
        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($value))));
    }

    /** @param list<string> $keywords */
    private static function matches(string $haystack, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            if ($haystack !== '' && preg_match('/\b'.preg_quote((string) $keyword, '/').'/', $haystack) === 1) {
                return true;
            }
        }

        return false;
    }
}
