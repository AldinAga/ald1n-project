<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Product;
use App\Models\ProductImage;
use App\Support\CsvSafe;
use App\Support\ProductCover;
use App\Support\PublicProductImageFiles;
use App\Support\PublicStorefrontAppearance;
use Illuminate\Database\Eloquent\Builder;
use RuntimeException;
use Throwable;

/**
 * Public Meta (Facebook) catalog feed and its JPEG images. Same storefront
 * allowlist as the public catalog, in stock only: never costs, commissions,
 * internal notes or creator data.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class MetaCatalogFeed
{
    public const MAX_ITEMS = 500;

    private const HEADER = ['id', 'title', 'description', 'availability', 'condition', 'price', 'link', 'image_link', 'additional_image_link', 'brand'];
    private const MAX_EDGE = 1600;
    private const MIN_EDGE = 500;
    private const JPEG_QUALITY = 88;
    private const DECODERS = ['image/jpeg' => 'imagecreatefromjpeg', 'image/png' => 'imagecreatefrompng', 'image/webp' => 'imagecreatefromwebp'];
    /** Leading blanks and formula triggers, removed from free text before CsvSafe sees it. */
    private const FORMULA_PREFIX = '/^[\s\x{00A0}\x{200B}\x{FEFF}=+\-@\x{FF1D}\x{FF0B}\x{FF0D}\x{FF20}\x{2212}]+/u';

    public function __construct(
        private readonly PublicRetailCatalogService $catalog,
        private readonly SettingsService $settings,
    ) {}

    /** The one gate shared by the feed and the images. @return Builder<Product> */
    public function eligible(): Builder
    {
        return $this->catalog->available()->where('stock_quantity', '>', 0);
    }

    /**
     * @throws \LengthException more items than the cap (never a shortened feed)
     * @throws \UnexpectedValueException an RSD item and no EUR rate
     */
    public function csv(): string
    {
        $max = max(1, (int) config('services.meta_feed.max_items', self::MAX_ITEMS));
        $shop = PublicStorefrontAppearance::brandName();
        $out = fopen('php://temp', 'r+');
        fputcsv($out, self::HEADER, ',', '"', '');
        $count = 0;
        $products = $this->eligible()->with([
            'brand:id,name',
            'images:id,product_id,storage_disk,file_path,file_hash,is_primary,sort_order',
            'specificationValues.field',
        ]);

        $products->chunkById(200, function ($chunk) use ($shop, $max, $out, &$count): void {
            ProductCover::warm($chunk);
            foreach ($chunk as $product) {
                $row = $this->row($product, $shop);
                if ($row === null) {
                    continue;
                }
                if (++$count > $max) {
                    throw new \LengthException('Meta feed exceeds the '.$max.' item cap.');
                }
                fputcsv($out, CsvSafe::row($row), ',', '"', '');
            }
        });
        rewind($out);
        $csv = (string) stream_get_contents($out);
        fclose($out);

        return $csv;
    }

    /** Version of the image URL: changes when the file is replaced. */
    public function version(ProductImage $image, string $path): string
    {
        $hash = strtolower(substr((string) $image->file_hash, 0, 12));

        return preg_match('/\A[a-f0-9]{12}\z/', $hash) === 1
            ? $hash
            : substr(hash('sha256', $image->file_path.'|'.filesize($path)), 0, 12);
    }

    /** JPEG bytes, or null when this URL must answer 404. */
    public function jpeg(ProductImage $image, string $version): ?string
    {
        $productId = (int) $image->product_id;
        if (!$this->eligible()->whereKey($productId)->exists()) {
            return null;
        }
        $path = PublicProductImageFiles::original($image, $productId);
        if ($path === null || !hash_equals($this->version($image, $path), $version)) {
            return null;
        }
        $dir = storage_path('app/meta-feed');
        $file = $dir.DIRECTORY_SEPARATOR.(int) $image->getKey().'-'.$version.'.jpg';
        if (is_file($file) && ($cached = file_get_contents($file)) !== false && $cached !== '') {
            return $cached;
        }
        $info = $this->usable($path);
        if ($info === null) {
            return null;
        }
        $bytes = $this->render($path, (string) $info['mime']);

        // The cache is an optimisation: a write failure must not break serving.
        if (is_dir($dir) || @mkdir($dir, 0775, true) || is_dir($dir)) {
            $tmp = $file.'.'.bin2hex(random_bytes(6)).'.tmp';
            if (@file_put_contents($tmp, $bytes) === strlen($bytes) && @rename($tmp, $file)) {
                foreach (glob($dir.DIRECTORY_SEPARATOR.(int) $image->getKey().'-*.jpg') ?: [] as $old) {
                    if (basename($old) !== basename($file)) {
                        @unlink($old);
                    }
                }
            } else {
                @unlink($tmp);
            }
        }

        return $bytes;
    }

    /** @return list<string>|null null when the item does not belong in the feed */
    private function row(Product $product, string $shop): ?array
    {
        $condition = $this->condition($product);
        if ($condition === null) {
            return null;
        }
        $images = [];
        foreach ($product->images->sortBy([['is_primary', 'desc'], ['sort_order', 'asc'], ['id', 'asc']]) as $image) {
            $path = PublicProductImageFiles::original($image, (int) $product->id);
            if ($path !== null && $this->usable($path) !== null) {
                $images[] = $this->absolute(route('meta-catalog.image', ['image' => $image->id, 'v' => $this->version($image, $path)], false));
            }
        }
        $amount = (float) $product->price_amount;
        $currency = (string) $product->price_currency;
        if ($images === [] || !in_array($currency, ['EUR', 'RSD'], true)) {
            return null;
        }
        if ($currency === 'RSD') {
            $rate = $this->settings->eurRsdRate()
                ?? throw new \UnexpectedValueException('No EUR/RSD rate for an RSD item.');
            $amount /= $rate;
        }
        if (($cover = ProductCover::path($product)) !== null) {
            array_unshift($images, $this->absolute($cover));
        }
        $title = $this->text((string) $product->name) ?: $this->text((string) $product->sku);
        $title = trim(str_replace("\n", ' ', $title));
        $description = $this->text((string) $product->description) ?: $title;

        return [
            mb_substr((string) $product->sku, 0, 100),
            mb_substr($title, 0, 200),
            mb_substr($description, 0, 9999),
            'in stock',
            $condition,
            number_format($amount, 2, '.', '').' EUR',
            $this->absolute(route('public-shop.show', ['slug' => $product->slug], false)),
            $images[0],
            implode(',', array_slice($images, 1, 20)),
            $this->text((string) ($product->brand?->name ?? '')) ?: $shop,
        ];
    }

    /** null = defective ("Neispravno"), never advertised. */
    private function condition(Product $product): ?string
    {
        $value = $product->specificationValues
            ->first(static fn ($v): bool => $v->field?->name === 'Stanje uredjaja');

        return match (mb_strtolower(trim((string) ($value?->value_text ?? '')))) {
            'neispravno' => null,
            'novo' => 'new',
            'refurbished' => 'refurbished',
            default => 'used',
        };
    }

    private function text(string $text): string
    {
        $text = (string) preg_replace('~<br\s*/?>|</(p|div|li|h[1-6])>~i', "$0\n", mb_scrub($text, 'UTF-8'));
        $text = $this->withoutTags(html_entity_decode($this->withoutTags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        // Markdown emphasis only: a "*" inside a word or number ("2*8GB") stays.
        $text = (string) preg_replace([
            '/\*\*(?=\S)(.+?)(?<=\S)\*\*/u',
            '/(?<![\p{L}\p{N}*])\*(?=[^\s*])([^*\n]+?)(?<=[^\s*])\*(?![\p{L}\p{N}*])/u',
        ], '$1', $text);

        return trim((string) preg_replace(self::FORMULA_PREFIX, '', $text));
    }

    /** Removes real tags and comments only; strip_tags() would also cut plain text such as "<1ms". */
    private function withoutTags(string $text): string
    {
        return (string) preg_replace('~<!--.*?-->|<[!?][^<>]*>|</?[a-z][a-z0-9:-]*(?=[\s/>])(?:"[^"]*"|\'[^\']*\'|[^\'"<>])*>~is', '', $text);
    }

    /** @return array<int|string,mixed>|null getimagesize() result of a photo that can be decoded here */
    private function usable(string $path): ?array
    {
        try {
            $info = ProductImageMetadataService::assertDimensions($path);
            if (!isset(self::DECODERS[$info['mime'] ?? ''])) {
                return null;
            }
            ProductImageMetadataService::assertMemoryForDecode($path, $info);

            return $info;
        } catch (Throwable) {
            return null;
        }
    }

    private function render(string $path, string $mime): string
    {
        $source = @(self::DECODERS[$mime])($path);
        if ($source === false) {
            throw new RuntimeException('Photo cannot be decoded.');
        }
        if ($mime === 'image/jpeg') {
            $source = ProductImageDerivativeService::orientGd($source, ProductImageDerivativeService::exifOrientation($path));
        }
        imagepalettetotruecolor($source);
        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1.0, self::MAX_EDGE / max($width, $height));
        $w = max(1, (int) round($width * $scale));
        $h = max(1, (int) round($height * $scale));
        $canvas = imagecreatetruecolor(max(self::MIN_EDGE, $w), max(self::MIN_EDGE, $h));
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, intdiv(imagesx($canvas) - $w, 2), intdiv(imagesy($canvas) - $h, 2), 0, 0, $w, $h, $width, $height);
        imagedestroy($source);
        ob_start();
        $saved = imagejpeg($canvas, null, self::JPEG_QUALITY);
        $bytes = (string) ob_get_clean();
        imagedestroy($canvas);
        if (!$saved || $bytes === '') {
            throw new RuntimeException('JPEG cannot be written.');
        }

        return $bytes;
    }

    /** Configured origin only, never request headers. */
    private function absolute(string $relative): string
    {
        return rtrim((string) config('app.url'), '/').$relative;
    }
}
