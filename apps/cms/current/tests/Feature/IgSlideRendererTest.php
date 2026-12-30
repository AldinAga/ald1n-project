<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\{Brand, Product, ProductImage, ProductLine, ProductSpecValue, ProductType, SpecificationField};
use App\Services\IgSlides\{GdSlideCanvas, IgDeviceType, IgSlideRenderer, IgSlideUnavailable};
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * IG slide renderer on the GD path (CI has no Imagick). Models are built in
 * memory, so no database is needed.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class IgSlideRendererTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        config()->set('ig_slides.driver', 'gd');
    }

    public function test_title_and_plain_slide_are_1080x1350_jpeg_on_the_gd_path(): void
    {
        $product = $this->product(7, [[300, 200]]);
        $renderer = new IgSlideRenderer();

        $this->assertSame(3, $renderer->slideCount($product)); // title + specifications + 1 photo
        foreach ([1, 2, 3] as $n) {
            $bytes = $renderer->render($product, $n);
            $info = getimagesizefromstring($bytes);
            $this->assertSame("\xFF\xD8", substr($bytes, 0, 2));
            $this->assertSame([1080, 1350, IMAGETYPE_JPEG], [$info[0], $info[1], $info[2]]);
        }
        $this->assertSame('gd', $renderer->lastDriver());
    }

    public function test_slide_count_is_capped_and_out_of_range_is_refused(): void
    {
        $product = $this->product(8, array_fill(0, 12, [60, 40]));
        $renderer = new IgSlideRenderer();

        $this->assertSame(10, $renderer->slideCount($product));
        config()->set('ig_slides.max_slides', 99); // the setting cannot raise the carousel limit
        $this->assertSame(10, $renderer->slideCount($product));
        config()->set('ig_slides.max_slides', 3);
        $this->assertSame(3, $renderer->slideCount($product));
        config()->set('ig_slides.max_slides', 10);
        foreach ([11, -1] as $n) { // 0 is IgSlideRenderer::SQUARE, the square cover
            try {
                $renderer->render($product, $n);
                $this->fail("slide $n should be refused");
            } catch (IgSlideUnavailable) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_fingerprint_changes_with_price_and_with_a_replaced_photo(): void
    {
        $product = $this->product(9, [[100, 80]]);
        $renderer = new IgSlideRenderer();
        $base = $renderer->fingerprint($product);

        $this->assertSame($base, $renderer->fingerprint($product));

        $priced = clone $product;
        $priced->price_amount = '999.00';
        $this->assertNotSame($base, $renderer->fingerprint($priced));

        // Photo swap: updated_at of the product is untouched, only file_hash changes.
        $product->images->first()->file_hash = hash('sha256', 'other photo');
        $this->assertNotSame($base, $renderer->fingerprint($product));

        $this->assertNotSame($base, $this->withDesignVersion($renderer, $product, '2'));
    }

    public function test_fingerprint_follows_rotation_poster_list_badge_and_drawing_settings(): void
    {
        $product = $this->product(16, [[100, 80]]);
        $renderer = new IgSlideRenderer();
        $base = $renderer->fingerprint($product);

        config()->set('ig_slides.rotations', [1601 => 90]); // product 16, image 1
        $rotated = $renderer->fingerprint($product);
        $this->assertNotSame($base, $rotated);
        config()->set('ig_slides.rotations', [9999 => 90]); // another image: this product is unchanged
        $this->assertSame($base, $renderer->fingerprint($product));
        config()->set('ig_slides.rotations', []);

        config()->set('ig_slides.poster_skus', ['SKU-16']);
        $this->assertNotSame($base, $renderer->fingerprint($product));
        config()->set('ig_slides.poster_skus', []);

        $badged = clone $product;
        $badged->setRelation('type', (new ProductType())->forceFill(['name' => 'Punjači za laptopove', 'slug' => 'punjaci']));
        $this->assertSame('PUNJAČ', IgDeviceType::label($badged));
        $this->assertNotSame($base, $renderer->fingerprint($badged));

        config()->set('ig_slides.jpeg_quality', 70);
        $this->assertNotSame($base, $renderer->fingerprint($product));
        config()->set('ig_slides.jpeg_quality', 88);

        // Settings that do not change the picture leave the cache alone.
        config()->set('ig_slides.lock_wait', 99);
        config()->set('ig_slides.rate_per_minute', 5);
        config()->set('ig_slides.cache_dir', '/somewhere/else');
        $this->assertSame($base, $renderer->fingerprint($product));
    }

    public function test_specifications_use_the_catalog_filter_text_only(): void
    {
        $product = $this->product(18, [[100, 80]]);
        $renderer = new IgSlideRenderer();
        $base = $renderer->fingerprint($product);

        $numberOnly = (new ProductSpecValue())->forceFill(['product_id' => 0, 'field_id' => 9, 'value_text' => null, 'value_number' => 5]);
        $numberOnly->setRelation('field', (new SpecificationField())->forceFill(['id' => 9, 'name' => 'Broj', 'slug' => 'broj', 'sort_order' => 9, 'unit' => 'GB']));
        $product->setRelation('specificationValues', $product->specificationValues->push($numberOnly));
        $this->assertSame($base, $renderer->fingerprint($product)); // not on the slide, so the picture is the same

        $product->setRelation('specificationValues', $product->specificationValues->push($this->spec(10, 'Ekran', '14" FHD')));
        $this->assertNotSame($base, $renderer->fingerprint($product));
    }

    public function test_photos_above_the_pixel_limit_are_left_out_of_the_slides(): void
    {
        config()->set('ig_slides.max_source_pixels', 5000);
        $product = $this->product(15, [[60, 40], [100, 80], [60, 40]]); // 2400, 8000, 2400 pixels
        $renderer = new IgSlideRenderer();

        $this->assertCount(2, $renderer->usableImages($product));
        $this->assertSame(4, $renderer->slideCount($product)); // title + specifications + 2 photos, not 3
        $this->assertNotSame('', $renderer->render($product, 4));
        $this->expectException(IgSlideUnavailable::class);
        $renderer->render($product, 5);
    }

    public function test_an_oversized_primary_photo_is_drawn_from_its_upright_display_copy(): void
    {
        config()->set('ig_slides.max_source_pixels', 2_000_000);
        $product = $this->product(25, []);
        // 2400x1200 (2.9 MP) with EXIF orientation 6: upright it is red on top, blue at the bottom.
        Storage::disk('public')->put('products/25/big.jpg', $this->withOrientation($this->twoToneJpeg(2400, 1200), 6));
        Storage::disk('public')->put('products/25/small.jpg', $this->solidJpeg(300, 200, 128));
        $product->setRelation('images', collect([
            $this->image(25, 1, 'products/25/big.jpg'),
            $this->image(25, 2, 'products/25/small.jpg'),
        ]));
        $product->setRelation('specificationValues', collect()); // slide 2 is the first photo
        $renderer = new IgSlideRenderer();

        $this->assertSame([2501 => 'dimensions'], $renderer->photoRejections($product)); // no copy yet, and none is made
        Storage::disk('public')->assertMissing('products/_optimized/25/2501/display.webp');
        $this->assertSame([], $renderer->createMissingCopies($product));

        $first = $renderer->usableImages($product)[0];
        $this->assertSame(2501, $first['image']->id);
        $this->assertStringEndsWith('display.webp', $first['path']);
        $this->assertSame([], $renderer->photoRejections($product));
        $this->assertSame(3, $renderer->slideCount($product));

        $slide = imagecreatefromstring($renderer->render($product, 2));
        $this->assertGreaterThan(200, imagecolorsforindex($slide, imagecolorat($slide, 540, 300))['red']);
        $this->assertGreaterThan(200, imagecolorsforindex($slide, imagecolorat($slide, 540, 1050))['blue']);
    }

    public function test_slide_two_is_the_specification_table_and_not_a_photo(): void
    {
        $product = $this->product(20, [[300, 200]]);
        $renderer = new IgSlideRenderer();

        $this->assertSame(3, $renderer->slideCount($product));
        $specs = imagecreatefromstring($renderer->render($product, 2));
        $photo = imagecreatefromstring($renderer->render($product, 3));
        // Right of the table rows (x 1050, row 1) a specification slide is plain dark background,
        // a photo slide is the bright product shot fitted into 4:5.
        $this->assertLessThan(60, imagecolorsforindex($specs, imagecolorat($specs, 1050, 480))['red']);
        $this->assertGreaterThan(200, imagecolorsforindex($photo, imagecolorat($photo, 1050, 480))['red']);
        // Inside the first row there is the translucent row card, brighter than the plain background.
        $this->assertGreaterThan(imagecolorsforindex($specs, imagecolorat($specs, 1050, 480))['red'], imagecolorsforindex($specs, imagecolorat($specs, 1000, 480))['red']);
    }

    public function test_slide_two_is_skipped_when_the_product_has_no_specification(): void
    {
        $product = $this->product(21, [[300, 200], [200, 300]]);
        $product->setRelation('specificationValues', collect([
            // text-less values never reach a slide: this one has only a number
            (new ProductSpecValue())->forceFill(['product_id' => 0, 'field_id' => 9, 'value_text' => null, 'value_number' => 5])
                ->setRelation('field', (new SpecificationField())->forceFill(['id' => 9, 'name' => 'Broj', 'slug' => 'broj', 'sort_order' => 9])),
        ]));
        $renderer = new IgSlideRenderer();

        $this->assertSame(3, $renderer->slideCount($product)); // title + 2 photos
        $second = imagecreatefromstring($renderer->render($product, 2));
        $this->assertGreaterThan(200, imagecolorsforindex($second, imagecolorat($second, 1050, 480))['red']); // a photo slide
        $this->expectException(IgSlideUnavailable::class);
        $renderer->render($product, 4);
    }

    public function test_specification_table_is_capped_and_poster_has_no_specification_slide(): void
    {
        $product = $this->product(22, [[100, 80]]);
        $many = [];
        for ($i = 1; $i <= 12; $i++) {
            $many[] = $this->spec($i, 'Polje '.$i, 'Vrijednost '.$i);
        }
        $product->setRelation('specificationValues', collect($many));
        $renderer = new IgSlideRenderer();
        $this->assertSame(3, $renderer->slideCount($product));
        $this->assertNotSame('', $renderer->render($product, 2)); // 12 specifications still draw (8 rows)

        config()->set('ig_slides.poster_skus', ['SKU-22']);
        $this->assertSame(1, $renderer->slideCount($product)); // a poster is its photos only
    }

    public function test_design_version_is_5_so_slides_cached_by_v2_are_rebuilt(): void
    {
        $this->assertSame('5', (string) config('ig_slides.design_version'));
        $product = $this->product(23, [[100, 80]]);
        $renderer = new IgSlideRenderer();
        $v3 = $renderer->fingerprint($product);
        config()->set('ig_slides.design_version', '2');
        $this->assertNotSame($v3, $renderer->fingerprint($product));
    }

    public function test_usable_photos_are_looked_up_once_per_product_instance(): void
    {
        $product = $this->product(17, [[100, 80]]);
        $renderer = new IgSlideRenderer();
        $this->assertCount(1, $renderer->usableImages($product));

        Storage::disk('public')->delete('products/17/photo-0.jpg');
        $this->assertCount(1, $renderer->usableImages($product)); // same instance, same answer
        $this->assertCount(0, (new IgSlideRenderer())->usableImages($product)); // a new renderer looks again
    }

    public function test_the_blur_veil_has_the_same_meaning_of_dim_on_both_drivers(): void
    {
        // A white photo under a black veil of opacity $dim: the centre pixel is about 255 * (1 - dim).
        Storage::disk('public')->put('products/19/white.jpg', $this->solidJpeg(400, 300, 255));
        $path = Storage::disk('public')->path('products/19/white.jpg');
        $fonts = ['regular' => resource_path('fonts/DejaVuSans.ttf'), 'bold' => resource_path('fonts/DejaVuSans-Bold.ttf')];
        $canvases = [new GdSlideCanvas(1080, 1350, $fonts)];
        if (extension_loaded('imagick')) {
            $canvases[] = new \App\Services\IgSlides\ImagickSlideCanvas(1080, 1350, $fonts);
        }
        foreach ($canvases as $canvas) {
            $canvas->blurBackground($canvas->loadImage($path, 1), 0.2);
            $slide = imagecreatefromstring($canvas->jpeg(100));
            $this->assertEqualsWithDelta(204, imagecolorsforindex($slide, imagecolorat($slide, 540, 675))['red'], 10, $canvas::class);
        }
    }

    public function test_a_translucent_round_rect_blends_the_same_on_both_drivers(): void
    {
        $fonts = ['regular' => resource_path('fonts/DejaVuSans.ttf'), 'bold' => resource_path('fonts/DejaVuSans-Bold.ttf')];
        $canvases = [new GdSlideCanvas(1080, 1350, $fonts)];
        if (extension_loaded('imagick')) {
            $canvases[] = new \App\Services\IgSlides\ImagickSlideCanvas(1080, 1350, $fonts);
        }
        foreach ($canvases as $canvas) {
            $canvas->gradient('ffffff', 'ffffff');
            $canvas->roundRect(100, 100, 300, 300, 20, '000000', 0.5);
            $slide = imagecreatefromstring($canvas->jpeg(100));
            $this->assertEqualsWithDelta(128, imagecolorsforindex($slide, imagecolorat($slide, 250, 250))['red'], 10, $canvas::class.' inside');
            $this->assertEqualsWithDelta(255, imagecolorsforindex($slide, imagecolorat($slide, 600, 250))['red'], 4, $canvas::class.' outside');
        }
    }

    public function test_product_without_stock_photo_or_active_status_is_refused(): void
    {
        $renderer = new IgSlideRenderer();
        $cases = [
            'no stock' => fn (Product $p) => $p->stock_quantity = 0,
            'draft' => fn (Product $p) => $p->status = 'draft',
            'no price' => fn (Product $p) => $p->price_amount = '0.00',
            'deleted' => fn (Product $p) => $p->deleted_at = now(),
            'no photos' => fn (Product $p) => $p->setRelation('images', collect()),
        ];
        foreach ($cases as $label => $mutate) {
            $product = $this->product(10, [[100, 80]]);
            $mutate($product);
            $this->assertFalse($renderer->isEligible($product), $label);
            try {
                $renderer->render($product, 1);
                $this->fail("$label should be refused");
            } catch (IgSlideUnavailable) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_photo_outside_the_product_directory_is_not_used(): void
    {
        // The file exists and is a valid jpeg, but it sits in another product's directory.
        $product = $this->product(11, [[100, 80]]);
        $this->assertTrue((new IgSlideRenderer())->isEligible($product)); // the fixture itself is usable
        Storage::disk('public')->put('products/12/photo-0.jpg', $this->solidJpeg(100, 80, 200));
        $this->assertFileExists(Storage::disk('public')->path('products/12/photo-0.jpg'));
        $product->images->first()->file_path = 'products/12/photo-0.jpg';

        $renderer = new IgSlideRenderer();
        $this->assertFalse($renderer->isEligible($product));
        $this->assertSame([], $renderer->usableImages($product));
    }

    public function test_exif_orientation_is_applied(): void
    {
        // 400x200 landscape, red left half, blue right half, EXIF orientation 6 (rotate 90 clockwise):
        // upright it is portrait with red on top and blue at the bottom.
        $product = $this->product(13, []);
        $bytes = $this->twoToneJpeg(400, 200);
        Storage::disk('public')->put('products/13/rot.jpg', $this->withOrientation($bytes, 6));
        $product->setRelation('images', collect([$this->image(13, 1, 'products/13/rot.jpg')]));

        $product->setRelation('specificationValues', collect()); // no specification slide: slide 2 is the photo
        $slide = imagecreatefromstring((new IgSlideRenderer())->render($product, 2));
        $top = imagecolorsforindex($slide, imagecolorat($slide, 540, 300));
        $bottom = imagecolorsforindex($slide, imagecolorat($slide, 540, 1050));
        $this->assertGreaterThan(200, $top['red']);
        $this->assertLessThan(80, $top['blue']);
        $this->assertGreaterThan(200, $bottom['blue']);
        $this->assertLessThan(80, $bottom['red']);
    }

    public function test_long_text_is_shortened_and_never_overflows_the_margin(): void
    {
        $product = $this->product(14, [[300, 200]]);
        $product->model_name = str_repeat('Wide', 60).' '.str_repeat('Overflowing words ', 12);
        $product->setRelation('specificationValues', collect([$this->spec(1, 'Procesor', str_repeat('M', 55))]));
        $renderer = new IgSlideRenderer();

        $canvas = new GdSlideCanvas(1080, 1350, ['regular' => resource_path('fonts/DejaVuSans.ttf'), 'bold' => resource_path('fonts/DejaVuSans-Bold.ttf')]);
        $fitted = $renderer->fit($canvas, str_repeat('Wide', 60), 400, 40, true);
        $this->assertLessThanOrEqual(400, $canvas->measure($fitted, 40, true));
        $this->assertStringEndsWith('…', $fitted);
        $this->assertSame('Short', $renderer->fit($canvas, 'Short', 400, 40, true));

        // The photo fills the whole cover, so compare with the same product carrying short text: right of
        // the text column nothing may differ.
        $slide = imagecreatefromstring($renderer->render($product, 1));
        $short = $this->product(14, [[300, 200]]);
        $short->setRelation('specificationValues', collect([$this->spec(1, 'Procesor', 'M')]));
        $reference = imagecreatefromstring($renderer->render($short, 1));
        for ($y = 0; $y < 1350; $y += 3) {
            for ($x = 1048; $x < 1080; $x++) {
                $this->assertSame(imagecolorat($reference, $x, $y), imagecolorat($slide, $x, $y), "row $y x $x");
            }
        }
    }

    public function test_square_cover_is_1080x1080_and_a_poster_has_none(): void
    {
        $product = $this->product(24, [[300, 200]]);
        $renderer = new IgSlideRenderer();
        $info = getimagesizefromstring($renderer->render($product, IgSlideRenderer::SQUARE));
        $this->assertSame([1080, 1080, IMAGETYPE_JPEG], [$info[0], $info[1], $info[2]]);

        config()->set('ig_slides.poster_skus', ['SKU-24']);
        $this->assertFalse($renderer->hasSlide($product, IgSlideRenderer::SQUARE));
    }

    public function test_device_type_comes_from_type_and_series_and_unknown_has_no_badge(): void
    {
        $label = function (?string $type, ?string $line, ?string $slug = null): ?string {
            $p = new Product();
            $p->setRelation('type', $type === null ? null : (new ProductType())->forceFill(['name' => $type, 'slug' => $slug ?? 'x']));
            $p->setRelation('line', $line === null ? null : (new ProductLine())->forceFill(['name' => $line]));

            return IgDeviceType::label($p);
        };
        $this->assertSame('PUNJAČ', $label('Punjači za laptopove', null, 'punjaci-za-laptopove'));
        $this->assertSame('KOMPONENTA', $label('RAM memorija', null));
        $this->assertSame('KOMPONENTA', $label('SSD diskovi', null));
        $this->assertSame('PERIFERIJA', $label('Monitori', null, 'monitori'));
        $this->assertSame('PERIFERIJA', $label('Tastature', null, 'tastature'));
        $this->assertSame('PERIFERIJA', $label('Miševi', null, 'misevi'));
        $this->assertSame('PERIFERIJA', $label('Gaming Mouse', null, 'mouse'));
        $this->assertSame('PERIFERIJA', $label('Periferije', null, 'periferije'));
        $this->assertSame('KOMPONENTA', $label('RAM memorija', null, 'ram'));
        $this->assertSame('KOMPONENTA', $label('Grafička kartica', null, 'graficka-kartica'));
        $this->assertSame('GAMING', $label('Laptop', 'Legion 5'));
        $this->assertSame('WORKSTATION', $label('Desktop računar', 'Precision 3660'));
        $this->assertSame('OFFICE', $label('Laptop', 'ThinkPad T14'));
        $this->assertNull($label('Laptop', 'Neka nepoznata serija'));
        $this->assertNull($label('Program', null));
        $this->assertNull($label(null, null));
        // No type at all: the product name decides; a typed product is never judged by its name.
        $typeless = (new Product())->forceFill(['name' => 'Dell P2422H monitor 24"']);
        $this->assertSame('PERIFERIJA', IgDeviceType::label($typeless));
        $typed = (new Product())->forceFill(['name' => 'Laptop sa mišem i monitorom']);
        $typed->setRelation('type', (new ProductType())->forceFill(['name' => 'Laptop', 'slug' => 'laptop']));
        $this->assertNull(IgDeviceType::label($typed));
    }

    // ---------------------------------------------------------------- helpers

    private function withDesignVersion(IgSlideRenderer $renderer, Product $product, string $version): string
    {
        config()->set('ig_slides.design_version', $version);

        return $renderer->fingerprint($product);
    }

    /** @param list<array{int, int}> $sizes photos to create under products/{id}/ */
    private function product(int $id, array $sizes, string $typeName = 'Laptop'): Product
    {
        $product = (new Product())->forceFill([
            'id' => $id, 'sku' => 'SKU-'.$id, 'name' => 'Dell Latitude 5440', 'model_name' => 'Latitude 5440', 'status' => 'active',
            'stock_quantity' => 3, 'price_amount' => '849.00', 'price_currency' => 'EUR', 'deleted_at' => null,
            'updated_at' => now()->subDay(),
        ]);
        $images = [];
        foreach ($sizes as $i => [$w, $h]) {
            $path = "products/$id/photo-$i.jpg";
            Storage::disk('public')->put($path, $this->photo($w, $h, $i));
            $images[] = $this->image($id, $i + 1, $path);
        }
        $product->setRelation('images', collect($images));
        $product->setRelation('brand', (new Brand())->forceFill(['name' => 'Dell']));
        $product->setRelation('line', (new ProductLine())->forceFill(['name' => 'Latitude']));
        $product->setRelation('type', (new ProductType())->forceFill(['name' => $typeName, 'slug' => 'laptop']));
        $product->setRelation('specificationValues', collect([$this->spec(1, 'RAM', '16 GB DDR4'), $this->spec(2, 'Disk', '512 GB SSD')]));

        return $product;
    }

    private function image(int $productId, int $imageId, string $path): ProductImage
    {
        return (new ProductImage())->forceFill([
            'id' => $productId * 100 + $imageId, 'product_id' => $productId, 'file_path' => $path, 'storage_disk' => 'public',
            'file_hash' => hash('sha256', $path), 'rotation_degrees' => 0, 'sort_order' => $imageId, 'is_primary' => $imageId === 1,
        ]);
    }

    private function spec(int $fieldId, string $name, string $text): ProductSpecValue
    {
        $value = (new ProductSpecValue())->forceFill(['product_id' => 0, 'field_id' => $fieldId, 'value_text' => $text]);
        $value->setRelation('field', (new SpecificationField())->forceFill(['id' => $fieldId, 'name' => $name, 'slug' => strtolower($name), 'sort_order' => $fieldId]));

        return $value;
    }

    /** A light "product shot": dark rounded body on a white background, so samples look like a photo card. */
    private function photo(int $w, int $h, int $seed): string
    {
        $im = imagecreatetruecolor($w, $h);
        imagefill($im, 0, 0, imagecolorallocate($im, 250, 250, 252));
        $body = imagecolorallocate($im, 40 + 30 * ($seed % 4), 52, 70);
        imagefilledrectangle($im, (int) ($w * .15), (int) ($h * .2), (int) ($w * .85), (int) ($h * .75), $body);
        imagefilledrectangle($im, (int) ($w * .08), (int) ($h * .75), (int) ($w * .92), (int) ($h * .82), imagecolorallocate($im, 150, 160, 175));
        ob_start();
        imagejpeg($im, null, 85);

        return (string) ob_get_clean();
    }

    private function solidJpeg(int $w, int $h, int $gray): string
    {
        $im = imagecreatetruecolor($w, $h);
        imagefill($im, 0, 0, imagecolorallocate($im, $gray, $gray, $gray));
        ob_start();
        imagejpeg($im, null, 95);

        return (string) ob_get_clean();
    }

    private function twoToneJpeg(int $w, int $h): string
    {
        $im = imagecreatetruecolor($w, $h);
        imagefilledrectangle($im, 0, 0, intdiv($w, 2) - 1, $h - 1, imagecolorallocate($im, 255, 0, 0));
        imagefilledrectangle($im, intdiv($w, 2), 0, $w - 1, $h - 1, imagecolorallocate($im, 0, 0, 255));
        ob_start();
        imagejpeg($im, null, 95);

        return (string) ob_get_clean();
    }

    /** Inserts a minimal big-endian EXIF APP1 segment carrying only the orientation tag. */
    private function withOrientation(string $jpeg, int $orientation): string
    {
        $tiff = 'MM'.pack('nN', 42, 8).pack('n', 1).pack('nnNnn', 0x0112, 3, 1, $orientation, 0).pack('N', 0);
        $app1 = "\xFF\xE1".pack('n', 2 + 6 + strlen($tiff))."Exif\0\0".$tiff;

        return substr($jpeg, 0, 2).$app1.substr($jpeg, 2);
    }
}
