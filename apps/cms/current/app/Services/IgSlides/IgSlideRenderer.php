<?php

declare(strict_types=1);

namespace App\Services\IgSlides;

use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ProductImageDerivativeService;
use App\Support\PublicProductImageFiles;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Draws Instagram carousel slides (1080x1350 JPEG) from a Product.
 *
 * Slide 1 is the title slide (brand, series/model, badge, photo card, specs,
 * price). Slide 2 is the specification table, left out when the product has no
 * specification (the photos then follow slide 1 directly). The remaining slides
 * show one whole photo fitted into 4:5 over a blurred copy of itself. Photos come only through PublicProductImageFiles::original(), so
 * no path or URL from a request ever reaches the file system. Slides do not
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

    /** Keys of config('ig_slides') that do not change a drawn picture (or are covered per product). */
    private const FINGERPRINT_IGNORED_CONFIG = ['cache_dir', 'rate_per_minute', 'lock_wait', 'http_max_age', 'font', 'logo', 'rotations', 'poster_skus'];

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
     * Photos whose file may be served, decodes as jpeg/png/webp and is within max_source_pixels.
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
     * or dimensions (empty or above max_source_pixels). Keys are the ProductImage ids.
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
            } elseif ($info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > $maxPixels) {
                $rejected[(int) $image->id] = 'dimensions';
            } else {
                $out[] = ['image' => $image, 'path' => $path];
            }
        }

        return $this->usable[$product] = [$key, $out, $rejected];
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
            $photos[] = [$image->id, $image->file_hash ?: filesize($item['path']).'-'.filemtime($item['path']), (int) ($rotations[$image->id] ?? 0)];
        }
        $fonts = (array) config('ig_slides.font.preferred');

        return substr(hash('sha256', (string) json_encode([
            $product->updated_at?->getTimestamp(),
            config('ig_slides.design_version'),
            $product->sku, $product->name, $product->model_name, $product->price_amount, $product->price_currency,
            $product->brand?->name, $product->line?->name, $product->type?->name, $product->type?->slug,
            IgDeviceType::label($product),
            $this->isPoster($product),
            $this->specs($product),
            $this->specRows($product),
            $photos,
            array_diff_key((array) config('ig_slides'), array_flip(self::FINGERPRINT_IGNORED_CONFIG)),
            [is_file((string) ($fonts['regular'] ?? '')) && is_file((string) ($fonts['bold'] ?? '')), is_file((string) config('ig_slides.logo'))],
        ])), 0, 20);
    }

    /**
     * JPEG bytes of slide $n (1-based). IgSlideUnavailable only means "this product has no such slide"
     * (not eligible, index out of range); a missing FreeType or an undecodable photo is a RuntimeException.
     */
    public function render(Product $product, int $n): string
    {
        if (!$this->isEligible($product)) {
            throw new IgSlideUnavailable('Product is not eligible.');
        }
        if ($n < 1 || $n > $this->slideCount($product)) {
            throw new IgSlideUnavailable('Slide index out of range.');
        }
        $drivers = $this->drivers();
        foreach ($drivers as $i => $driver) {
            try {
                $bytes = $this->draw($product, $n, $this->canvas($driver));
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
        throw new \RuntimeException('No drawing driver.');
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

    private function canvas(string $driver): SlideCanvas
    {
        $w = (int) config('ig_slides.width');
        $h = (int) config('ig_slides.height');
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

    private function isPoster(Product $product): bool
    {
        return in_array((string) $product->sku, (array) config('ig_slides.poster_skus'), true);
    }

    private function draw(Product $product, int $n, SlideCanvas $canvas): string
    {
        $photos = $this->usableImages($product);
        $step = $this->plan($product)[$n - 1];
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
        $canvas->gradient($c['bg_top'], $c['bg_bottom']);
        if ($step['kind'] === 'title') {
            $this->titleSlide($product, $canvas, $photo);
        } else {
            $canvas->blurBackground($photo, 0.45);
            $canvas->drawContain($photo, 0, 0, $canvas->width(), $canvas->height());
        }

        return $canvas->jpeg((int) config('ig_slides.jpeg_quality'));
    }

    private function titleSlide(Product $product, SlideCanvas $canvas, object $photo): void
    {
        $product->loadMissing(['brand', 'line', 'type', 'specificationValues.field']);
        $c = (array) config('ig_slides.colors');
        $m = self::MARGIN;
        $inner = $canvas->width() - 2 * $m;

        $this->header($product, $canvas);

        // Eyebrow (brand / series) and gradient title (model or name, at most two lines).
        $eyebrow = mb_strtoupper(trim(($product->brand?->name ?? '').' '.($product->line?->name ?? '')));
        if ($eyebrow !== '') {
            $canvas->text($this->fit($canvas, $eyebrow, $inner, 32, true), $m, 250, 32, true, $c['accent']);
        }
        $title = trim((string) ($product->model_name ?: $product->name));
        [$px, $lines] = $this->titleLines($canvas, $title, $inner);
        foreach ($lines as $i => $line) {
            $canvas->gradientText($line, $m, 330 + $i * 96, $px, true, $c['text'], $c['accent_deep']);
        }

        // Photo card with rounded corners.
        $canvas->roundRect($m, 470, $inner, 560, 44, $c['card']);
        $canvas->drawContain($photo, $m + 28, 470 + 28, $inner - 56, 560 - 56);

        // Specification strip: two columns, up to four pills.
        $pillW = intdiv($inner - 24, 2);
        foreach ($this->specs($product) as $i => $spec) {
            $x = $m + ($i % 2) * ($pillW + 24);
            $y = 1056 + intdiv($i, 2) * 80;
            $canvas->roundRect($x, $y, $pillW, 68, 34, 'ffffff', 0.09);
            $canvas->text($this->fit($canvas, $spec, $pillW - 48, 26, false), $x + 24, $y + 44, 26, false, $c['text_secondary']);
        }

        $this->priceRow($product, $canvas);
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

    /** @return array{int, list<string>} font size and at most two lines that fit the width */
    private function titleLines(SlideCanvas $canvas, string $title, int $maxW): array
    {
        foreach ([84, 76, 68, 60, 54] as $px) {
            $lines = $this->wrap($canvas, $title, $maxW, $px);
            if (count($lines) <= 2) {
                return [$px, $lines];
            }
        }
        $lines = $this->wrap($canvas, $title, $maxW, 54);
        $second = $this->fit($canvas, implode(' ', array_slice($lines, 1)), $maxW, 54, true);

        return [54, [$lines[0], $second]];
    }

    /** @return list<string> greedy word wrap; a single over-long word is ellipsized */
    private function wrap(SlideCanvas $canvas, string $text, int $maxW, int $px): array
    {
        $lines = [];
        $line = '';
        foreach (preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $try = $line === '' ? $word : $line.' '.$word;
            if ($canvas->measure($try, $px, true) <= $maxW) {
                $line = $try;
                continue;
            }
            if ($line !== '') {
                $lines[] = $line;
            }
            $line = $this->fit($canvas, $word, $maxW, $px, true);
        }
        if ($line !== '') {
            $lines[] = $line;
        }

        return $lines ?: [''];
    }

    /** @return list<string> */
    private function specs(Product $product): array
    {
        return array_slice(array_column($this->specRows($product, false), 3), 0, (int) config('ig_slides.specs.count'));
    }

    /**
     * Specification rows in catalog order, same filter as the public catalog (PublicShopController::show):
     * value_text only, so a field that has just a number never reaches a slide. Repeated values are dropped.
     * Capped for the slide-2 table; $capped = false returns them all (the title pills take their own four).
     *
     * @return list<array{int, int, string, string}> sort order, field id, field name, text
     */
    private function specRows(Product $product, bool $capped = true): array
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

        return $capped ? array_slice($rows, 0, min(8, max(1, (int) ($cfg['table_rows'] ?? 8)))) : $rows;
    }

    private function price(Product $product): string
    {
        $amount = (float) $product->price_amount;
        $text = number_format($amount, fmod($amount, 1.0) === 0.0 ? 0 : 2, ',', '.');

        return $product->price_currency === 'EUR' ? $text.' €' : $text.' RSD';
    }
}
