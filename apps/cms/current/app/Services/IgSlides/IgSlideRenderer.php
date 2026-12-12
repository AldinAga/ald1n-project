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
 * price). Slides 2..N show one whole photo fitted into 4:5 over a blurred copy
 * of itself. Photos come only through PublicProductImageFiles::original(), so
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

    private ?string $lastDriver = null;

    /** @return list<array{image: ProductImage, path: string}> photos whose file may be served and decodes as jpeg/png/webp */
    public function usableImages(Product $product): array
    {
        $product->loadMissing('images');
        $out = [];
        foreach ($product->images as $image) {
            $path = PublicProductImageFiles::original($image, (int) $product->id);
            $info = $path === null ? false : @getimagesize($path);
            if ($info !== false && in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
                $out[] = ['image' => $image, 'path' => $path];
            }
        }

        return $out;
    }

    public function isEligible(Product $product): bool
    {
        return $product->status === 'active'
            && $product->deleted_at === null
            && (int) $product->stock_quantity > 0
            && (float) $product->price_amount > 0
            && $this->usableImages($product) !== [];
    }

    public function slideCount(Product $product): int
    {
        $photos = count($this->usableImages($product));
        $max = max(1, (int) config('ig_slides.max_slides'));

        return min($max, $this->isPoster($product) ? $photos : 1 + $photos);
    }

    public function fingerprint(Product $product): string
    {
        $product->loadMissing(['brand', 'line', 'type', 'specificationValues.field']);
        $photos = [];
        foreach ($this->usableImages($product) as $item) {
            $image = $item['image'];
            $photos[] = [$image->id, $image->file_hash ?: filesize($item['path']).'-'.filemtime($item['path']), $image->rotation_degrees];
        }

        return substr(hash('sha256', (string) json_encode([
            $product->updated_at?->getTimestamp(),
            config('ig_slides.design_version'),
            $product->sku, $product->name, $product->model_name, $product->price_amount, $product->price_currency,
            $product->brand?->name, $product->line?->name, $product->type?->name,
            $this->specs($product),
            $photos,
        ])), 0, 20);
    }

    /** JPEG bytes of slide $n (1-based); throws IgSlideUnavailable when it must not be drawn. */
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
        throw new IgSlideUnavailable('No drawing driver.');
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
        $title = $n === 1 && !$this->isPoster($product);
        $item = $photos[$this->isPoster($product) ? $n - 1 : max(0, $n - 2)];
        $photo = $canvas->loadImage(
            $item['path'],
            ProductImageDerivativeService::exifOrientation($item['path']),
            (int) (config('ig_slides.rotations')[$item['image']->id] ?? 0),
        );
        $c = (array) config('ig_slides.colors');
        $canvas->gradient($c['bg_top'], $c['bg_bottom']);
        if ($title) {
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

        // Header: logo (or a text mark) on the left, device badge on the right.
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

        // Price and stock marker.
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
        $product->loadMissing('specificationValues.field');
        $cfg = (array) config('ig_slides.specs');
        $rows = [];
        foreach ($product->specificationValues as $value) {
            $field = $value->field;
            $text = trim((string) $value->value_text);
            if ($text === '' && $value->value_number !== null) {
                $number = rtrim(rtrim(number_format((float) $value->value_number, 4, '.', ''), '0'), '.');
                $text = trim($number.' '.($field?->unit ?? ''));
            }
            if ($text === '' || mb_strlen($text) > (int) $cfg['max_length'] || in_array($field?->slug, (array) $cfg['skip_slugs'], true)) {
                continue;
            }
            $rows[] = [(int) ($field?->sort_order ?? 0), (int) ($field?->id ?? 0), $text];
        }
        usort($rows, static fn (array $a, array $b): int => [$a[0], $a[1]] <=> [$b[0], $b[1]]);

        return array_slice(array_values(array_unique(array_column($rows, 2))), 0, (int) $cfg['count']);
    }

    private function price(Product $product): string
    {
        $amount = (float) $product->price_amount;
        $text = number_format($amount, fmod($amount, 1.0) === 0.0 ? 0 : 2, ',', '.');

        return $product->price_currency === 'EUR' ? $text.' €' : $text.' RSD';
    }
}
