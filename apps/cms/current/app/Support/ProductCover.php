<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Product;
use App\Services\IgSlides\IgSlideCache;
use App\Services\IgSlides\IgSlideRenderer;
use Illuminate\Support\Facades\Log;
use Throwable;
use WeakMap;

/**
 * The cover picture of a product: the address of its generated slide 1, or
 * null when it is not drawn yet (or has none) and the caller keeps the original
 * photo. Nothing is drawn here; the scheduled ig:slides --all fills the cache. Display only:
 * product_images and is_primary are never touched, and the slide itself is
 * drawn from the original files, so it cannot feed back into itself.
 *
 * Not for the partner ad feed (AdFeedService), which lists original photos.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class ProductCover
{
    /** @var WeakMap<Product, string>|null '' = no slide */
    private static ?WeakMap $memo = null;

    /** Relative "/ig/{sku}/1.jpg?v=..." or null. */
    public static function path(Product $product): ?string
    {
        self::warm([$product]);
        $path = self::$memo[$product] ?? '';

        return $path === '' ? null : $path;
    }

    /**
     * Loads a whole list in one go. Products are read again in full because list
     * queries select only some columns, and the version must equal the one the route computes.
     *
     * @param iterable<Product> $products
     */
    public static function warm(iterable $products): void
    {
        if (!config('ig_slides.cover', true)) {
            return;
        }
        self::$memo ??= new WeakMap();
        $pending = [];
        foreach ($products as $product) {
            if (!isset(self::$memo[$product])) {
                $pending[] = $product;
            }
        }
        if ($pending === []) {
            return;
        }
        $full = Product::query()->with(['brand', 'line', 'type', 'images', 'specificationValues.field'])
            ->whereKey(array_map(static fn (Product $p) => $p->getKey(), $pending))->get()->keyBy('id');
        $renderer = app(IgSlideRenderer::class);
        foreach ($pending as $product) {
            self::$memo[$product] = self::build($renderer, $full->get($product->getKey()));
        }
    }

    /**
     * shortcut: no thumbnails, cards load the full 1080x1350 file; add a small cached size if lists get slow.
     *
     * @return array<string,mixed>|null the cover in the shape of PublicProductImages::photo()
     */
    public static function photo(Product $product): ?array
    {
        $path = self::path($product);
        if ($path === null) {
            return null;
        }
        $width = (int) config('ig_slides.width');
        $height = (int) config('ig_slides.height');

        return [
            'id' => 0, 'src' => $path, 'width' => $width, 'height' => $height, 'srcset' => null,
            'large' => $path, 'large_width' => $width, 'large_height' => $height,
            'ratio' => PublicProductImages::ratio($width, $height),
        ];
    }

    private static function build(IgSlideRenderer $renderer, ?Product $product): string
    {
        try {
            if ($product === null || in_array((string) $product->sku, (array) config('ig_slides.cover_skip_skus', []), true)
                || !IgSlideRenderer::routeCarries((string) $product->sku) || !$renderer->isEligible($product)) {
                return '';
            }

            $fingerprint = $renderer->fingerprint($product);
            if (!is_file(app(IgSlideCache::class)->file($product, 1, $fingerprint))) {
                return '';
            }

            return route('ig-slides.show', ['sku' => (string) $product->sku, 'n' => 1, 'v' => $fingerprint], false);
        } catch (Throwable $e) {
            // A list must never fail because of a cover.
            Log::warning('Cover slide skipped.', ['product' => $product?->getKey(), 'error' => $e->getMessage()]);

            return '';
        }
    }
}
