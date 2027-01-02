<?php

declare(strict_types=1);

namespace App\Services\IgSlides;

use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ProductImageDerivativeService;
use App\Services\ProductImageMetadataService;
use App\Support\PublicProductImageFiles;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Draws Instagram carousel slides (1080x1350 JPEG) from a Product.
 *
 * Slide 1 is the cover (IgCoverSlide: photo over the whole slide, title,
 * brand, CPU, price, specifications). Slide 2 is the specification table, left out when the product has no
 * specification (the photos then follow slide 1 directly). The remaining slides
 * show one whole photo fitted into 4:5 over a blurred copy of itself. Photos come only through PublicProductImageFiles (the original,
 * or its display rendition when the original is too big), so no path or URL from a request ever reaches the file system. Slides do not
 * depend on the public storefront switch.
 *
 * Imagick is used when the extension is loaded, GD otherwise (or when Imagick
 * throws). The fingerprint is for the cache key: product updated_at (it does
 * not change when a photo is replaced, so photo hashes are included) plus the
 * design version.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class IgSlideRenderer
{
    private const MARGIN = 64;

    /** Most slides one carousel can have (Instagram); the route pattern is built from it too. */
    public const MAX_SLIDES = 10;

    /** Slide number of the 1:1 cover (/ig/{sku}/kvadrat.jpg), outside the carousel. */
    public const SQUARE = 0;

    /** Keys of config('ig_slides') that do not change a drawn picture (or are covered per product). */
    private const FINGERPRINT_IGNORED_CONFIG = ['cache_dir', 'cover', 'brand_logo_dir', 'cpu_badge_dir', 'gpu_badge_dir', 'instagram', 'tiktok', 'rate_per_minute', 'lock_wait', 'http_max_age', 'font', 'logo', 'rotations', 'poster_skus'];

    private ?string $lastDriver = null;

    /** @var \WeakMap<Product, array{string, list<array{image: ProductImage, path: string}>, array<int, string>}> */
    private \WeakMap $usable;

    public function __construct()
    {
        $this->usable = new \WeakMap();
    }

    /** Regex alternatives for the {n} route parameter: MAX_SLIDES|...|1. */
    public static function slideNumberPattern(): string
    {
        return implode('|', range(self::MAX_SLIDES, 1));
    }

    /** A SKU the /ig/{sku}/{n}.jpg route cannot carry (a slash, over 100 characters) has no slide address. */
    public static function routeCarries(string $sku): bool
    {
        return preg_match('/\A[^\/]{1,100}\z/', $sku) === 1;
    }

    /**
     * Photos whose file may be served, decodes as jpeg/png/webp and is within max_source_pixels
     * (an oversized one through its display rendition, which is then the path).
     * Computed once per Product instance (isEligible, slideCount, fingerprint and draw all use it).
     *
     * @return list<array{image: ProductImage, path: string}>
     */
    public function usableImages(Product $product): array
    {
        return $this->scanImages($product)[1];
    }

    /**
     * Why each discarded photo cannot be used: no_file (not servable or missing), type (not jpeg/png/webp)
     * or dimensions (empty, or above max_source_pixels with no usable rendition). Keys are the ProductImage ids.
     *
     * @return array<int, 'no_file'|'type'|'dimensions'>
     */
    public function photoRejections(Product $product): array
    {
        return $this->scanImages($product)[2];
    }

    /** @return array{string, list<array{image: ProductImage, path: string}>, array<int, string>} */
    private function scanImages(Product $product): array
    {
        $product->loadMissing('images');
        $key = $product->id.'|'.$product->updated_at?->getTimestamp().'|'.implode(',', $product->images->map(
            static fn (ProductImage $i): string => $i->id.':'.$i->storage_disk.':'.$i->file_path.':'.$i->file_hash,
        )->all());
        if (isset($this->usable[$product]) && $this->usable[$product][0] === $key) {
            return $this->usable[$product];
        }
        $maxPixels = (int) config('ig_slides.max_source_pixels');
        $out = [];
        $rejected = [];
        foreach ($product->images as $image) {
            $path = PublicProductImageFiles::original($image, (int) $product->id);
            $info = $path === null ? false : @getimagesize($path);
            if ($path === null || $info === false) {
                $rejected[(int) $image->id] = $path === null ? 'no_file' : 'type';
            } elseif (!in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
                $rejected[(int) $image->id] = 'type';
            } elseif ($info[0] < 1 || $info[1] < 1) {
                $rejected[(int) $image->id] = 'dimensions';
            } else {
                $small = self::needsCopy($info, $maxPixels) ? $this->displayCopy($image, (int) $product->id, $maxPixels) : null;
                // A photo that only misses the memory check keeps its original: Imagick may still draw it.
                if ($small === null && $info[0] * $info[1] > $maxPixels) {
                    $rejected[(int) $image->id] = 'dimensions';
                } else {
                    $out[] = ['image' => $image, 'path' => $small ?? $path];
                }
            }
        }

        return $this->usable[$product] = [$key, $out, $rejected];
    }

    /**
     * Makes the display renditions that usableImages() would use and that do not exist yet. Only for
     * ig:slides: decoding a big photo is too heavy for a web request.
     *
     * @return array<int, string> ProductImage id => why it could not be made
     */
    public function createMissingCopies(Product $product): array
    {
        $product->loadMissing('images');
        $maxPixels = (int) config('ig_slides.max_source_pixels');
        $failed = [];
        foreach ($product->images as $image) {
            $path = PublicProductImageFiles::original($image, (int) $product->id);
            $info = $path === null ? false : @getimagesize($path);
            if ($info === false || !self::needsCopy($info, $maxPixels)
                || PublicProductImageFiles::derivative($image, (int) $product->id, 'display') !== null) {
                continue;
            }
            try {
                (new ProductImageDerivativeService())->ensure($image);
            } catch (Throwable $e) {
                $failed[(int) $image->id] = $e->getMessage();
            }
        }
        unset($this->usable[$product]);

        return $failed;
    }

    /** Over the pixel limit, or too big for GdSlideCanvas to decode once the slide canvas exists. */
    private static function needsCopy(array $info, int $maxPixels): bool
    {
        if ($info[0] * $info[1] > $maxPixels) {
            return true;
        }
        $canvas = (int) config('ig_slides.width') * (int) config('ig_slides.height') * 4;
        try {
            // Two copies as in GdSlideCanvas::loadImage(); 8 MB for what is allocated between here and there.
            ProductImageMetadataService::assertMemoryFor($info, 2, $canvas + 8 * 1048576);

            return false;
        } catch (RuntimeException) {
            return true;
        }
    }

    /** The existing 1600px WebP rendition (EXIF already applied), or null when there is none to use. */
    private function displayCopy(ProductImage $image, int $productId, int $maxPixels): ?string
    {
        $path = PublicProductImageFiles::derivative($image, $productId, 'display');
        $size = PublicProductImageFiles::size($path);

        return $size !== null && $size[0] * $size[1] <= $maxPixels ? $path : null;
    }

    public function isEligible(Product $product): bool
    {
        return $this->ineligibleReason($product) === null;
    }

    /**
     * The one source of truth for "can this product have slides": null when it can, otherwise the first
     * failing rule: status, deleted, stock, price or no_usable_photo (see photoRejections for the photos).
     *
     * @return 'status'|'deleted'|'stock'|'price'|'no_usable_photo'|null
     */
    public function ineligibleReason(Product $product): ?string
    {
        return match (true) {
            $product->status !== 'active' => 'status',
            $product->deleted_at !== null => 'deleted',
            (int) $product->stock_quantity <= 0 => 'stock',
            (float) $product->price_amount <= 0 => 'price',
            $this->usableImages($product) === [] => 'no_usable_photo',
            default => null,
        };
    }

    public function slideCount(Product $product): int
    {
        return min(self::MAX_SLIDES, max(1, (int) config('ig_slides.max_slides')), count($this->plan($product)));
    }

    /** A carousel slide, or the 1:1 cover, which posters (finished artwork) do not have. */
    public function hasSlide(Product $product, int $n): bool
    {
        return $n === self::SQUARE ? !$this->isPoster($product) : $n >= 1 && $n <= $this->slideCount($product);
    }

    /**
     * What each slide shows, in order: title, specifications (only when the product has any; posters have
     * neither), then one slide per photo. The route and the feed both count through slideCount().
     *
     * @return list<array{kind: 'title'|'specs'|'photo', photo: int}>
     */
    private function plan(Product $product): array
    {
        $plan = [];
        if (!$this->isPoster($product)) {
            $plan[] = ['kind' => 'title', 'photo' => 0];
            if ($this->specRows($product) !== []) {
                $plan[] = ['kind' => 'specs', 'photo' => 0];
            }
        }
        foreach (array_keys($this->usableImages($product)) as $i) {
            $plan[] = ['kind' => 'photo', 'photo' => $i];
        }

        return $plan;
    }

    /**
     * Cache key part: everything that changes a drawn picture. file_hash is rewritten when a photo is
     * replaced or physically rotated (ProductImageService), so rotation_degrees is not repeated here.
     */
    public function fingerprint(Product $product): string
    {
        $product->loadMissing(['brand', 'line', 'type', 'specificationValues.field']);
        $rotations = (array) config('ig_slides.rotations');
        $photos = [];
        foreach ($this->usableImages($product) as $item) {
            $image = $item['image'];
            // Without a hash, stat the original: whether a copy is drawn depends on the process memory.
            $file = $image->file_hash ? null : (string) PublicProductImageFiles::original($image, (int) $product->id);
            $photos[] = [$image->id, $image->file_hash ?: filesize($file).'-'.filemtime($file), (int) ($rotations[$image->id] ?? 0)];
        }
        $fonts = (array) config('ig_slides.font.preferred');

        return substr(hash('sha256', (string) json_encode([
            $product->updated_at?->getTimestamp(),
            config('ig_slides.design_version'),
            $product->sku, $product->name, $product->model_name, $product->price_amount, $product->price_currency,
            $product->brand?->name, $product->line?->name, $product->type?->name, $product->type?->slug,
            IgDeviceType::label($product),
            $this->isPoster($product),
            // Added only for finished posters, so the other products keep their cached slides.
            ...(self::hasFinishedPoster((string) $product->sku) ? ['poster-as-is'] : []),
            $this->coverData($product),
            $this->brandLogo($product) !== null, // presence only: the web and cron paths may differ
            self::assetHash($this->cpuBadge($product)),
            self::assetHash($this->gpuBadge($product)),
            self::assetHash((string) config('ig_slides.instagram')),
            self::assetHash((string) config('ig_slides.tiktok')),
            $this->specRows($product),
            $photos,
            array_diff_key((array) config('ig_slides'), array_flip(self::FINGERPRINT_IGNORED_CONFIG)),
            [is_file((string) ($fonts['regular'] ?? '')) && is_file((string) ($fonts['bold'] ?? '')), is_file((string) config('ig_slides.logo')), is_file((string) config('ig_slides.instagram'))],
        ])), 0, 20);
    }

    /**
     * JPEG bytes of slide $n (1-based, or SQUARE). IgSlideUnavailable only means "this product has no such slide"
     * (not eligible, index out of range); a missing FreeType or an undecodable photo is a RuntimeException.
     */
    public function render(Product $product, int $n): string
    {
        if (!$this->isEligible($product)) {
            throw new IgSlideUnavailable('Product is not eligible.');
        }
        if (!$this->hasSlide($product, $n)) {
            throw new IgSlideUnavailable('Slide index out of range.');
        }
        $drivers = $this->drivers();
        foreach ($drivers as $i => $driver) {
            try {
                $bytes = $this->draw($product, $n, $this->canvas($driver, $n === self::SQUARE));
                $this->lastDriver = $driver;

                return $bytes;
            } catch (IgSlideUnavailable $e) {
                throw $e;
            } catch (Throwable $e) {
                if ($i === array_key_last($drivers)) {
                    throw $e;
                }
                Log::warning('IG slide: '.$driver.' failed, falling back to GD.', ['error' => $e->getMessage()]);
            }
        }
        throw new RuntimeException('No drawing driver.');
    }

    public function lastDriver(): ?string
    {
        return $this->lastDriver;
    }

    /** Shortens text with an ellipsis until it fits maxW pixels (never overflows). */
    public function fit(SlideCanvas $canvas, string $text, int $maxW, int $px, bool $bold): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));
        if ($canvas->measure($text, $px, $bold) <= $maxW) {
            return $text;
        }
        while ($text !== '' && $canvas->measure($text.'…', $px, $bold) > $maxW) {
            $text = rtrim(mb_substr($text, 0, -1));
        }

        return $text === '' ? '' : $text.'…';
    }

    /** @return list<string> driver names to try, in order */
    private function drivers(): array
    {
        $want = (string) config('ig_slides.driver', 'auto');
        $imagick = $want !== 'gd' && extension_loaded('imagick') && class_exists(\Imagick::class);

        return $imagick ? ['imagick', 'gd'] : ['gd'];
    }

    private function canvas(string $driver, bool $square): SlideCanvas
    {
        $w = (int) config('ig_slides.width');
        $h = $square ? $w : (int) config('ig_slides.height');
        $fonts = $this->fonts();
        $max = (int) config('ig_slides.max_source_pixels');

        return $driver === 'imagick' ? new ImagickSlideCanvas($w, $h, $fonts, $max) : new GdSlideCanvas($w, $h, $fonts, $max);
    }

    /** @return array{regular: string, bold: string} Inter when both files exist, DejaVu otherwise */
    private function fonts(): array
    {
        $preferred = (array) config('ig_slides.font.preferred');
        if (is_file((string) ($preferred['regular'] ?? '')) && is_file((string) ($preferred['bold'] ?? ''))) {
            return ['regular' => (string) $preferred['regular'], 'bold' => (string) $preferred['bold']];
        }
        $fallback = (array) config('ig_slides.font.fallback');

        return ['regular' => (string) $fallback['regular'], 'bold' => (string) $fallback['bold']];
    }

    /**
     * The primary photo is a finished poster (cover_skip_skus). Unlike poster_skus the carousel keeps
     * all its slides; only the title card gives way to the poster itself.
     */
    public static function hasFinishedPoster(string $sku): bool
    {
        return in_array($sku, (array) config('ig_slides.cover_skip_skus', []), true);
    }

    private function isPoster(Product $product): bool
    {
        return in_array((string) $product->sku, (array) config('ig_slides.poster_skus'), true);
    }

    private function draw(Product $product, int $n, SlideCanvas $canvas): string
    {
        $photos = $this->usableImages($product);
        $step = $this->plan($product)[max($n, 1) - 1]; // SQUARE is the title card on a square canvas
        $c = (array) config('ig_slides.colors');
        if ($step['kind'] === 'specs') {
            $canvas->gradient($c['bg_top'], $c['bg_bottom']);
            $this->specsSlide($product, $canvas);

            return $canvas->jpeg((int) config('ig_slides.jpeg_quality'));
        }
        // The title card shows the first photo; photo slides show their own.
        $item = $photos[$step['photo']];
        $photo = $canvas->loadImage(
            $item['path'],
            ProductImageDerivativeService::exifOrientation($item['path']),
            (int) (config('ig_slides.rotations')[$item['image']->id] ?? 0),
        );
        // A finished poster already says everything: it is shown like any photo, with nothing on top.
        // If the primary photo is unusable, the next one is not the poster and gets the title card.
        $poster = self::hasFinishedPoster((string) $product->sku) && $item['image']->id === $product->images->first()?->id;
        if ($step['kind'] === 'title' && !$poster) {
            $this->titleSlide($product, $canvas, $photo);
        } else {
            $canvas->gradient($c['bg_top'], $c['bg_bottom']);
            $canvas->blurBackground($photo, 0.45);
            $canvas->drawContain($photo, 0, 0, $canvas->width(), $canvas->height());
        }

        return $canvas->jpeg((int) config('ig_slides.jpeg_quality'));
    }

    /** Slide 1, the cover (IgCoverSlide). Public pictures use the same file. */
    private function titleSlide(Product $product, SlideCanvas $canvas, object $photo): void
    {
        IgCoverSlide::draw($canvas, $photo, $this->coverData($product), [
            'badge' => IgDeviceType::label($product),
            'brand' => trim((string) $product->brand?->name),
            'price' => $this->price($product),
            'logo' => (string) config('ig_slides.logo'),
            'brand_logo' => $this->brandLogo($product),
            'cpu_badge' => $this->cpuBadge($product),
            'gpu_badge' => $this->gpuBadge($product),
            'instagram' => (string) config('ig_slides.instagram'),
            'tiktok' => (string) config('ig_slides.tiktok'),
            'handle' => (string) config('ig_slides.handle'),
        ]);
    }

    private function coverData(Product $product): array
    {
        $product->loadMissing(['brand', 'specificationValues.field']);
        $specs = [];
        foreach ($product->specificationValues as $value) {
            $text = trim((string) $value->value_text);
            if ($value->field !== null && $text !== '') {
                $specs[trim((string) $value->field->name)] = $text;
            }
        }

        return IgCoverData::from((string) $product->name, trim((string) $product->brand?->name), (string) $product->description, $specs);
    }

    /** Content, not path: the web and cron paths may differ. */
    private static function assetHash(?string $path): ?string
    {
        return $path !== null && is_file($path) ? (string) hash_file('sha256', $path) : null;
    }

    /** {cpu_badge_dir}/{family}-gen{generation}.png (IgCoverData badge key), when such a file exists. */
    private function cpuBadge(Product $product): ?string
    {
        return self::badgeFile('ig_slides.cpu_badge_dir', $this->coverData($product)['cpu']['badge'] ?? null);
    }

    /** {gpu_badge_dir}/{maker}-{family}-{series}.png, when such a file exists. */
    private function gpuBadge(Product $product): ?string
    {
        return self::badgeFile('ig_slides.gpu_badge_dir', $this->coverData($product)['gpu_badge']);
    }

    private static function badgeFile(string $dirKey, ?string $key): ?string
    {
        $path = rtrim((string) config($dirKey), '/\\').DIRECTORY_SEPARATOR.$key.'.png';

        return $key !== null && is_file($path) ? $path : null;
    }

    /** {brand_logo_dir}/{brand in a-z0-9}.png, when such a file exists; the brand name is written otherwise. */
    private function brandLogo(Product $product): ?string
    {
        $slug = (string) preg_replace('/[^a-z0-9]/', '', strtolower((string) $product->brand?->name));
        $path = rtrim((string) config('ig_slides.brand_logo_dir'), '/\\').DIRECTORY_SEPARATOR.$slug.'.png';

        return $slug !== '' && is_file($path) ? $path : null;
    }

    /** Slide 2: the product's specifications as a two-column table (field name, value). */
    private function specsSlide(Product $product, SlideCanvas $canvas): void
    {
        $product->loadMissing(['brand', 'line', 'type']);
        $c = (array) config('ig_slides.colors');
        $m = self::MARGIN;
        $inner = $canvas->width() - 2 * $m;

        $this->header($product, $canvas);
        $eyebrow = mb_strtoupper(trim(($product->brand?->name ?? '').' '.($product->line?->name ?? '')));
        if ($eyebrow !== '') {
            $canvas->text($this->fit($canvas, $eyebrow, $inner, 32, true), $m, 250, 32, true, $c['accent']);
        }
        $canvas->text($this->fit($canvas, trim((string) ($product->model_name ?: $product->name)), $inner, 56, true), $m, 330, 56, true, $c['text']);
        $canvas->text('Specifikacije', $m, 410, 30, false, $c['text_secondary']);

        $rowH = 80;
        $labelW = 300;
        foreach ($this->specRows($product) as $i => [, , $name, $value]) {
            $y = 440 + $i * ($rowH + 8);
            $canvas->roundRect($m, $y, $inner, $rowH, 28, 'ffffff', 0.09);
            $canvas->text($this->fit($canvas, $name, $labelW - 24, 26, false), $m + 32, $y + 52, 26, false, $c['text_secondary']);
            $canvas->text($this->fit($canvas, $value, $inner - $labelW - 56, 30, true), $m + $labelW + 24, $y + 52, 30, true, $c['text']);
        }

        $this->priceRow($product, $canvas);
    }

    /** Header: logo (or a text mark) on the left, device badge on the right. */
    private function header(Product $product, SlideCanvas $canvas): void
    {
        $c = (array) config('ig_slides.colors');
        $m = self::MARGIN;
        $logo = (string) config('ig_slides.logo');
        if ($logo !== '' && is_file($logo)) {
            try {
                $canvas->drawContain($canvas->loadImage($logo, 1), $m, 52, 140, 104);
            } catch (Throwable) {
                $this->textMark($canvas);
            }
        } else {
            $this->textMark($canvas);
        }
        $badge = IgDeviceType::label($product);
        if ($badge !== null) {
            $bw = $canvas->measure($badge, 28, true) + 56;
            $x = $canvas->width() - $m - $bw;
            $canvas->roundRect($x, 78, $bw, 56, 28, $c['accent_deep'], 0.22);
            $canvas->text($badge, $x + 28, 116, 28, true, $c['accent']);
        }
    }

    /** Price and stock marker at the bottom of the title and specification slides. */
    private function priceRow(Product $product, SlideCanvas $canvas): void
    {
        $c = (array) config('ig_slides.colors');
        $m = self::MARGIN;
        $inner = $canvas->width() - 2 * $m;
        $price = $this->price($product);
        $canvas->text($this->fit($canvas, $price, $inner - 240, 76, true), $m, 1288, 76, true, $c['text']);
        $stock = 'Na lageru';
        $sw = $canvas->measure($stock, 28, true) + 56;
        $canvas->roundRect($canvas->width() - $m - $sw, 1236, $sw, 56, 28, $c['accent_deep'], 0.22);
        $canvas->text($stock, $canvas->width() - $m - $sw + 28, 1274, 28, true, $c['accent']);
    }

    private function textMark(SlideCanvas $canvas): void
    {
        $c = (array) config('ig_slides.colors');
        $canvas->roundRect(self::MARGIN, 60, 96, 96, 28, $c['accent_deep'], 0.22);
        $canvas->text('AP', self::MARGIN + 18, 124, 44, true, $c['accent']);
    }

    /**
     * Specification rows in catalog order, same filter as the public catalog (PublicShopController::show):
     * value_text only, so a field that has just a number never reaches a slide. Repeated values are dropped.
     * Capped for the slide-2 table.
     *
     * @return list<array{int, int, string, string}> sort order, field id, field name, text
     */
    private function specRows(Product $product): array
    {
        $product->loadMissing('specificationValues.field');
        $cfg = (array) config('ig_slides.specs');
        $rows = [];
        foreach ($product->specificationValues as $value) {
            $field = $value->field;
            $text = trim((string) $value->value_text);
            if ($field === null || $text === '' || mb_strlen($text) > (int) $cfg['max_length'] || in_array($field->slug, (array) $cfg['skip_slugs'], true)) {
                continue;
            }
            $rows[] = [(int) $field->sort_order, (int) $field->id, trim((string) $field->name), $text];
        }
        usort($rows, static fn (array $a, array $b): int => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
        $seen = [];
        $rows = array_values(array_filter($rows, static function (array $r) use (&$seen): bool {
            return !($seen[$r[3]] ?? false) && ($seen[$r[3]] = true);
        }));

        return array_slice($rows, 0, min(8, max(1, (int) ($cfg['table_rows'] ?? 8))));
    }

    private function price(Product $product): string
    {
        $amount = (float) $product->price_amount;
        $text = number_format($amount, fmod($amount, 1.0) === 0.0 ? 0 : 2, ',', '.');

        return $product->price_currency === 'EUR' ? $text.' €' : $text.' RSD';
    }
}
