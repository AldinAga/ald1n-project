<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\{Brand, Product, ProductImage, ProductSpecValue, Role, SpecificationField, User};
use App\Services\SettingsService;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\{Cache, File, Hash, Storage};
use Tests\TestCase;

/**
 * Public Meta catalog feed: eligibility, allowlisted columns, CSV safety,
 * price conversion, JPEG images and the storefront switch.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class MetaCatalogFeedTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/feed/meta-catalog.csv';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        $this->withoutMiddleware(ThrottleRequests::class);
        config()->set('public_storefront.enabled', true);
        config()->set('app.url', 'https://cms.example.test');
        app(SettingsService::class)->putMany(['public_storefront_open' => '1', 'eur_rsd_rate' => '100'], null);
        Storage::fake('public');
        Cache::forget('meta-catalog.csv');
        File::deleteDirectory(storage_path('app/meta-feed'));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('app/meta-feed'));
        parent::tearDown();
    }

    public function test_only_eligible_items_and_exactly_ten_columns(): void
    {
        $this->image($this->product('ok', ['price_amount' => 219, 'purchase_price_rsd' => 7777, 'notes' => 'INTERNA-NAPOMENA']));
        $this->image($this->product('nostock', ['stock_quantity' => 0]));
        $this->image($this->product('draft', ['status' => 'draft']));
        $this->image($this->product('deleted', ['deleted_at' => now()]));
        $this->product('nophoto');
        $broken = $this->product('defect');
        $this->image($broken);
        $this->condition($broken, 'Neispravno');

        $response = $this->get(self::URL)->assertOk();
        self::assertStringStartsWith('text/csv', (string) $response->headers->get('Content-Type'));
        self::assertStringContainsString('max-age=300', (string) $response->headers->get('Cache-Control'));
        self::assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
        self::assertSame([], $response->headers->getCookies());

        $csv = (string) $response->getContent();
        self::assertStringStartsWith('id,title,', $csv); // no BOM
        self::assertStringNotContainsString('7777', $csv);
        self::assertStringNotContainsString('INTERNA-NAPOMENA', $csv);

        $rows = $this->parse($csv);
        self::assertSame(['id', 'title', 'description', 'availability', 'condition', 'price', 'link', 'image_link', 'additional_image_link', 'brand'], $rows[0]);
        self::assertCount(2, $rows);
        $row = array_combine($rows[0], $rows[1]);
        self::assertSame('MTA-OK', $row['id']);
        self::assertSame('in stock', $row['availability']);
        self::assertSame('used', $row['condition']);
        self::assertSame('219.00 EUR', $row['price']);
        self::assertSame('https://cms.example.test/katalog/mta-ok', $row['link']);
        self::assertStringStartsWith('https://cms.example.test/feed/slika/', $row['image_link']);
        self::assertSame('', $row['additional_image_link']);
        self::assertNotSame('', $row['brand']);
    }

    public function test_conditions_brand_extra_images_and_text_cleanup(): void
    {
        $brand = Brand::query()->create(['name' => '@Dell', 'slug' => 'mta-dell']);
        $new = $this->product('new', [
            'brand_id' => $brand->id, 'name' => '=HYPERLINK("x")',
            'description' => "+**Ekran**, \"14\" <b>IPS</b>\r\nDrugi red \u{1F600}",
        ]);
        $this->image($new);
        $this->image($new, 'second.png', str_repeat('b', 64), false);
        $this->condition($new, 'Novo');
        $ref = $this->product('ref', ['description' => '']);
        $this->image($ref);
        $this->condition($ref, 'Refurbished');

        $rows = $this->parse((string) $this->get(self::URL)->assertOk()->getContent());
        $items = [];
        foreach (array_slice($rows, 1) as $row) {
            $items[$row[0]] = array_combine($rows[0], $row);
        }
        self::assertSame('new', $items['MTA-NEW']['condition']);
        self::assertSame('refurbished', $items['MTA-REF']['condition']);
        self::assertSame('HYPERLINK("x")', $items['MTA-NEW']['title']);
        self::assertSame("Ekran, \"14\" IPS\nDrugi red \u{1F600}", $items['MTA-NEW']['description']);
        self::assertSame('Dell', $items['MTA-NEW']['brand']);
        self::assertCount(1, explode(',', $items['MTA-NEW']['additional_image_link']));
        self::assertNotSame($items['MTA-NEW']['image_link'], $items['MTA-NEW']['additional_image_link']);
        self::assertSame('Artikal ref', $items['MTA-REF']['description']);
    }

    public function test_only_markdown_emphasis_and_real_tags_are_removed(): void
    {
        $this->image($this->product('txt', [
            'name' => 'Monitor **Pro** <1ms 2*8GB',
            'description' => "Odziv <1ms, HDMI\n<p>RAM 2*8GB i 4*4GB</p> *brzo* **jako** <span title=\"a>b\">kraj</span><!-- x --> &lt;b&gt;DP&lt;/b&gt; a < b",
        ]));

        $rows = $this->parse((string) $this->get(self::URL)->assertOk()->getContent());

        self::assertSame('Monitor Pro <1ms 2*8GB', $rows[1][1]);
        self::assertSame("Odziv <1ms, HDMI\nRAM 2*8GB i 4*4GB\n brzo jako kraj DP a < b", $rows[1][2]);
    }

    public function test_rsd_is_converted_and_missing_rate_fails_the_whole_feed(): void
    {
        $this->image($this->product('rsd', ['price_amount' => 21900, 'price_currency' => 'RSD']));
        self::assertSame('219.00 EUR', $this->parse((string) $this->get(self::URL)->assertOk()->getContent())[1][5]);

        Cache::forget('meta-catalog.csv');
        app(SettingsService::class)->putMany(['eur_rsd_rate' => '0'], null);
        $this->get(self::URL)->assertStatus(503);
    }

    public function test_over_the_cap_fails_instead_of_truncating(): void
    {
        config()->set('services.meta_feed.max_items', 1);
        $this->image($this->product('a'));
        $this->image($this->product('b'));
        $this->get(self::URL)->assertStatus(503);
    }

    public function test_image_is_an_oriented_jpeg_of_at_least_500_px_with_revalidation(): void
    {
        $product = $this->product('img');
        $image = $this->image($product, 'turned.jpg', str_repeat('c', 64), true, $this->rotatedJpeg());
        $url = '/feed/slika/'.$image->id.'-'.str_repeat('c', 12).'.jpg';

        $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        self::assertSame([], $response->headers->getCookies());
        self::assertStringContainsString('no-cache', (string) $response->headers->get('Cache-Control'));
        $bytes = (string) $response->getContent();
        self::assertStringNotContainsString("Exif\0\0", $bytes);
        // 800x600 stored, orientation 6: shown as 600x800.
        $size = getimagesizefromstring($bytes);
        self::assertSame([600, 800], [$size[0], $size[1]]);
        self::assertFileExists(storage_path('app/meta-feed/'.$image->id.'-'.str_repeat('c', 12).'.jpg'));
        $this->get($url, ['If-None-Match' => (string) $response->headers->get('ETag')])->assertStatus(304);

        $small = $this->image($this->product('tiny'));
        $size = getimagesizefromstring((string) $this->get('/feed/slika/'.$small->id.'-'.str_repeat('a', 12).'.jpg')->assertOk()->getContent());
        self::assertSame([500, 500], [$size[0], $size[1]]);

        $this->get('/feed/slika/'.$image->id.'-'.str_repeat('d', 12).'.jpg')->assertNotFound();
        $product->update(['stock_quantity' => 0]);
        $this->get($url)->assertNotFound(); // cached file must not bypass the gate
    }

    public function test_switched_off_storefront_hides_feed_and_images_even_when_cached(): void
    {
        $image = $this->image($this->product('off'));
        $url = '/feed/slika/'.$image->id.'-'.str_repeat('a', 12).'.jpg';
        $this->get(self::URL)->assertOk();
        $this->get($url)->assertOk();

        app(SettingsService::class)->putMany(['public_storefront_open' => '0'], null);
        $this->get(self::URL)->assertNotFound();
        $this->get($url)->assertNotFound();
    }

    public function test_robots_txt_opens_the_feed_only_to_meta(): void
    {
        $robots = str_replace("\r\n", "\n", (string) file_get_contents(public_path('robots.txt')));
        self::assertSame(
            "User-agent: facebookexternalhit\nUser-agent: facebookcatalog\nAllow: /feed/\nAllow: /katalog\nDisallow: /\n\nUser-agent: *\nDisallow: /\n",
            $robots
        );
    }

    /** @return list<list<string>> */
    private function parse(string $csv): array
    {
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $csv);
        rewind($stream);
        $rows = [];
        while (($row = fgetcsv($stream, null, ',', '"', '')) !== false) {
            $rows[] = $row;
        }
        fclose($stream);

        return $rows;
    }

    /** @param array<string,mixed> $overrides */
    private function product(string $key, array $overrides = []): Product
    {
        $owner = User::query()->firstOrCreate(['username' => 'mta-fixture-owner'], [
            'role_id' => Role::query()->where('slug', 'superadmin')->valueOrFail('id'),
            'email' => 'mta-owner@example.test',
            'password_hash' => Hash::make('Mta-Fake-Only-Not-Production!'),
            'status' => 'active',
        ]);

        return Product::query()->create(array_merge([
            'created_by' => $owner->id, 'sku' => 'MTA-'.strtoupper($key), 'slug' => 'mta-'.$key, 'name' => 'Artikal '.$key,
            'description' => 'Synthetic product', 'price_amount' => 199, 'price_currency' => 'EUR',
            'stock_quantity' => 1, 'status' => 'active',
        ], $overrides));
    }

    private function condition(Product $product, string $value): void
    {
        $field = SpecificationField::query()->firstOrCreate(['name' => 'Stanje uredjaja'], [
            'slug' => 'stanje-uredjaja', 'data_type' => 'text', 'status' => 'active',
        ]);
        ProductSpecValue::query()->create(['product_id' => $product->id, 'field_id' => $field->id, 'value_text' => $value]);
    }

    private function image(Product $product, string $name = 'valid.png', ?string $hash = null, bool $primary = true, ?string $bytes = null): ProductImage
    {
        $path = 'products/'.$product->id.'/'.$name;
        Storage::disk('public')->put($path, $bytes ?? $this->tinyPng());

        return ProductImage::query()->create([
            'product_id' => $product->id, 'storage_disk' => 'public', 'file_path' => $path,
            'original_filename' => $name, 'mime_type' => 'image/png', 'file_size' => 67,
            'file_hash' => $hash ?? str_repeat('a', 64), 'sort_order' => $primary ? 1 : 2,
            'is_primary' => $primary, 'created_at' => now(),
        ]);
    }

    /** A real 1x1 PNG that GD can decode. */
    private function tinyPng(): string
    {
        $gd = imagecreatetruecolor(1, 1);
        ob_start();
        imagepng($gd);
        $png = (string) ob_get_clean();
        imagedestroy($gd);

        return $png;
    }

    /** 800x600 JPEG carrying only EXIF orientation 6. */
    private function rotatedJpeg(): string
    {
        $gd = imagecreatetruecolor(800, 600);
        ob_start();
        imagejpeg($gd);
        $jpeg = (string) ob_get_clean();
        imagedestroy($gd);
        $tiff = 'II'.pack('vVvvvVVV', 42, 8, 1, 0x0112, 3, 1, 6, 0);
        $app1 = "Exif\0\0".$tiff;

        return substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($app1) + 2).$app1.substr($jpeg, 2);
    }
}
