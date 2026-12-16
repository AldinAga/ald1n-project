<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Product;
use App\Services\IgSlides\IgSlideRenderer;
use App\Support\PublicProductImages;

/**
 * Machine-readable feed of in-stock public catalog items for classified-ad
 * partners (trazimnudim.com). It reuses the storefront allowlist
 * (PublicRetailCatalogService::available): never costs, commissions or
 * creator data, and only items the public catalog itself would show.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class AdFeedService
{
    /** Hard cap so a data error can never produce an unbounded response. */
    public const MAX_ITEMS = 500;

    public function __construct(
        private readonly PublicRetailCatalogService $catalog,
        private readonly IgSlideRenderer $slides,
    ) {}

    /** @return array{verzija:int,generisano:string,ukupno:int,artikli:list<array<string,mixed>>} */
    public function build(): array
    {
        $max = max(1, (int) config('services.ad_feed.max_items', self::MAX_ITEMS));
        $products = $this->catalog->available()
            ->addSelect('updated_at', 'product_line_id')
            ->where('stock_quantity', '>', 0)
            ->with([
                'brand:id,name',
                'line:id,name',
                'type:id,name,slug',
                'images:id,product_id,storage_disk,file_path,file_hash,is_primary,sort_order',
                'categories:id,name,status',
                'specificationValues.field',
            ])
            ->orderBy('id')
            ->limit($max + 1)
            ->get();

        // A silently short list would make the partner remove live ads, so fail instead.
        if ($products->count() > $max) {
            throw new \LengthException('Ad feed exceeds the '.$max.' item cap.');
        }

        $items = [];
        foreach ($products as $product) {
            $item = $this->item($product);
            if ($item['slike'] !== []) { // an ad without a photo is not publishable
                $items[] = $item;
            }
        }

        return [
            'verzija' => 1,
            'generisano' => now()->toIso8601String(),
            'ukupno' => count($items),
            'artikli' => $items,
        ];
    }

    /** @return array<string,mixed> */
    private function item(Product $product): array
    {
        $specs = [];
        foreach ($product->specificationValues as $value) {
            $text = trim((string) ($value->value_text ?? ''));
            if ($value->field !== null && $text !== '') {
                $specs[(string) $value->field->name] = $text;
            }
        }

        $category = $product->categories->firstWhere('status', 'active');
        $original = [];
        $webp = [];
        foreach (PublicProductImages::gallery($product) as $photo) {
            $path = route('public-shop.media', ['image' => $photo['id']], false);
            $original[] = $this->absolute($path);
            $webp[] = $this->absolute($path.'?r=display');
        }

        return [
            'sku' => (string) $product->sku,
            'naziv' => (string) $product->name,
            'brend' => (string) ($product->brand?->name ?? ''),
            'serija' => $product->line !== null ? (string) $product->line->name : null,
            'model' => $this->nullIfBlank($product->model_name),
            'tip_artikla' => $product->type !== null ? (string) $product->type->name : null,
            'kategorija' => $category !== null ? (string) $category->name : null,
            'stanje' => $specs['Stanje uredjaja'] ?? null,
            'cena' => round((float) $product->price_amount, 2),
            'valuta' => (string) $product->price_currency,
            'cena_rsd' => $this->catalog->priceRsd($product),
            'na_lageru' => true,
            'kolicina' => max(0, (int) $product->stock_quantity),
            'opis' => $this->plainText((string) ($product->description ?? '')),
            'specifikacije' => (object) $specs, // always a JSON object, even when empty
            'slike' => $original,
            'slike_webp' => $webp,
            'url' => $this->absolute(route('public-shop.show', ['slug' => $product->slug], false)),
            'azurirano' => $product->updated_at?->toIso8601String(),
            'ig_slajdovi' => $this->igSlides($product),
        ];
    }

    /** @return list<string> absolute /ig/{sku}/{n}.jpg URLs, one per slide the renderer draws for this product */
    private function igSlides(Product $product): array
    {
        $sku = (string) $product->sku;
        // A SKU the route cannot carry (a slash, over 100 characters) has no slide address.
        if (preg_match('/\A[^\/]{1,100}\z/', $sku) !== 1 || !$this->slides->isEligible($product)) {
            return [];
        }
        $urls = [];
        for ($n = 1, $count = $this->slides->slideCount($product); $n <= $count; $n++) {
            $urls[] = $this->absolute(route('ig-slides.show', ['sku' => $sku, 'n' => $n], false));
        }

        return $urls;
    }

    private function nullIfBlank(mixed $value): ?string
    {
        $text = trim((string) ($value ?? ''));

        return $text === '' ? null : $text;
    }

    /** Absolute URL from the configured origin only, never from request headers. */
    private function absolute(string $relative): string
    {
        return rtrim((string) config('app.url'), '/').$relative;
    }

    /** Descriptions are plain text for partners: no markup can reach their pages. */
    private function plainText(string $text): string
    {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return mb_substr(trim($text), 0, 5000);
    }
}
