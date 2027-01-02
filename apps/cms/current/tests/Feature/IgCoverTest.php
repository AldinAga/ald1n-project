<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\{Product, ProductImage, Role, User, UserGroup};
use App\Services\IgSlides\{IgCoverData, IgSlideCache, IgSlideRenderer};
use App\Services\SettingsService;
use App\Support\ProductCover;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Cache, DB, File, Hash, Storage};
use Tests\TestCase;

/**
 * The slide-1 cover as the product picture: its address, the fallback to the original photo, the
 * TrazimNudim exception and the square variant.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class IgCoverTest extends TestCase
{
    use RefreshDatabase;

    private string $cacheDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        Storage::fake('public');
        $this->cacheDir = storage_path('app/ig-cover-'.bin2hex(random_bytes(5)));
        config()->set('ig_slides.cache_dir', $this->cacheDir);
        config()->set('ig_slides.driver', 'gd');
        config()->set('ig_slides.cover', true); // off in phpunit.xml for the older tests
        config()->set('app.url', 'https://cms.example.test');
        config()->set('public_storefront.enabled', true);
        app(SettingsService::class)->putMany(['public_storefront_open' => '1', 'eur_rsd_rate' => '117.78'], null);
        Cache::forget('meta-catalog.csv');
        File::deleteDirectory(storage_path('app/meta-feed'));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->cacheDir);
        File::deleteDirectory(storage_path('app/meta-feed'));
        parent::tearDown();
    }

    public function test_an_eligible_product_has_a_versioned_cover_that_is_cached_for_a_day(): void
    {
        $this->product('ok');
        $this->warm();
        $path = (string) ProductCover::path($this->bySku('IG-OK'));
        $this->assertMatchesRegularExpression('#\A/ig/IG-OK/1\.jpg\?v=[0-9a-f]{20}\z#', $path);

        $response = $this->get($path)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->assertStringContainsString('max-age=86400', (string) $response->headers->get('Cache-Control'));
    }

    public function test_a_listed_sku_keeps_its_original_photo(): void
    {
        $this->product('poster');
        $this->warm();
        config(['ig_slides.cover_skip_skus' => ['IG-POSTER']]);

        $this->assertNull(ProductCover::path($this->bySku('IG-POSTER')));
    }

    public function test_a_finished_poster_is_slide_1_and_the_square_with_nothing_drawn_over_it(): void
    {
        $product = $this->product('poster');
        $red = imagecreatetruecolor(320, 240);
        imagefill($red, 0, 0, imagecolorallocate($red, 255, 0, 0));
        ob_start();
        imagejpeg($red, null, 95);
        Storage::disk('public')->put($product->images()->firstOrFail()->file_path, (string) ob_get_clean());
        $renderer = app(IgSlideRenderer::class);

        // No specifications, so slide 2 is the photo slide of the same picture.
        $this->assertNotSame($renderer->render($product, 2), $renderer->render($product, 1)); // title card

        config()->set('ig_slides.cover_skip_skus', ['IG-POSTER']);
        $this->assertSame(2, $renderer->slideCount($product));
        $this->assertSame($renderer->render($product, 2), $renderer->render($product, 1));

        // 320x240 fitted into 1080x1080 covers rows 135..944; the title card would darken or write over these.
        $square = imagecreatefromstring($renderer->render($product, IgSlideRenderer::SQUARE));
        $this->assertSame(1080, imagesy($square));
        foreach ([[100, 170], [540, 540], [100, 910]] as [$x, $y]) {
            $rgb = imagecolorsforindex($square, imagecolorat($square, $x, $y));
            $this->assertGreaterThan(230, $rgb['red'], "$x,$y");
            $this->assertLessThan(30, $rgb['green'], "$x,$y");
        }
    }

    public function test_without_slides_the_original_photo_stays(): void
    {
        $this->assertNull(ProductCover::path($this->product('empty', ['stock_quantity' => 0])));
        $this->assertNull(ProductCover::photo($this->product('draft', ['status' => 'draft'])));

        $this->get('/katalog/ig-empty')->assertDontSee('/ig/IG-EMPTY/', false);
    }

    public function test_without_a_cached_slide_the_original_stays_and_nothing_is_drawn(): void
    {
        $product = $this->product('cold');

        $this->assertNull(ProductCover::path($product));
        $this->get('/katalog/ig-cold')->assertOk()->assertDontSee('/ig/IG-COLD/', false);
        $this->assertSame([], glob($this->cacheDir.'/*/*.jpg') ?: []);

        // A changed price makes the cached slide stale.
        $this->warm();
        $this->assertNotNull(ProductCover::path($this->bySku('IG-COLD')));
        $product->forceFill(['price_amount' => 249])->save();
        $this->assertNull(ProductCover::path($this->bySku('IG-COLD')));
    }

    public function test_the_api_shows_the_cover_only_with_the_price_permission(): void
    {
        $this->product('api');
        $this->warm();

        $with = $this->actingAs($this->subagent(['catalog.view', 'catalog.view_prices']), 'sanctum')
            ->getJson('/api/v1/products')->assertOk()->json('data.0');
        $this->assertStringContainsString('/ig/IG-API/1.jpg?v=', (string) $with['primary_image_url']);

        $without = $this->actingAs($this->subagent(['catalog.view']), 'sanctum')
            ->getJson('/api/v1/products')->assertOk()->json('data.0');
        $this->assertNotEmpty($without['primary_image_url']);
        $this->assertStringNotContainsString('/ig/', (string) json_encode($without, JSON_UNESCAPED_SLASHES));
    }

    public function test_the_meta_feed_lists_a_drawn_cover_as_the_main_image(): void
    {
        $this->product('meta');
        $this->warm();

        $this->assertStringContainsString('https://cms.example.test/ig/IG-META/1.jpg?v=', (string) $this->get('/feed/meta-catalog.csv')->assertOk()->getContent());
    }

    public function test_a_broken_product_does_not_stop_the_scheduled_run(): void
    {
        $path = $this->product('broken')->images()->firstOrFail()->file_path;
        // A valid PNG header (so the size check passes) followed by garbage: drawing it fails.
        ob_start();
        imagepng(imagecreatetruecolor(300, 200));
        Storage::disk('public')->put($path, substr((string) ob_get_clean(), 0, 41).str_repeat("\x01", 64));
        $this->product('fine');

        $this->artisan('ig:slides', ['--all' => true]);

        $this->assertNotNull(ProductCover::path($this->bySku('IG-FINE')));
        $this->assertNull(ProductCover::path($this->bySku('IG-BROKEN')));
    }

    public function test_public_detail_shows_the_cover_first_and_the_original_after_it(): void
    {
        $product = $this->product('shop');
        $image = $product->images()->firstOrFail();
        $this->warm();
        $html = (string) $this->get('/katalog/ig-shop')->assertOk()->getContent();

        $this->assertStringContainsString('/ig/IG-SHOP/1.jpg?v=', $html);
        $this->assertStringContainsString(route('public-shop.media', ['image' => $image->id], false), $html); // the original photo
    }

    public function test_the_trazimnudim_feed_keeps_the_original_photo(): void
    {
        $token = 'cover-test-token-0123456789abcdef0123456789abcdef';
        config()->set('services.ad_feed.trazimnudim_token_sha256', hash('sha256', $token));
        $this->product('feed');
        $this->warm();

        $item = collect($this->withToken($token)->getJson('/feed/trazimnudim.json')->assertOk()->json('artikli'))->keyBy('sku')['IG-FEED'];

        $this->assertNotEmpty($item['slike']);
        foreach ($item['slike'] as $url) {
            $this->assertStringNotContainsString('/ig/', (string) json_encode($url, JSON_UNESCAPED_SLASHES));
        }
    }

    public function test_the_square_cover_is_served_cached_and_survives_clean(): void
    {
        $product = $this->product('sq');
        $response = $this->get('/ig/IG-SQ/kvadrat.jpg')->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $info = getimagesizefromstring((string) $response->getContent());
        $this->assertSame([1080, 1080], [$info[0], $info[1]]);

        $files = glob($this->cacheDir.'/IG-SQ/0-*.jpg');
        $this->assertCount(1, $files);
        $renderer = app(IgSlideRenderer::class);
        app(IgSlideCache::class)->prune($product->fresh(), $renderer->slideCount($product), $renderer->fingerprint($product->fresh()));
        $this->assertFileExists($files[0]);

        $this->product('sq-out', ['stock_quantity' => 0]);
        $this->get('/ig/IG-SQ-OUT/kvadrat.jpg')->assertNotFound();
    }

    public function test_cover_data_is_read_from_name_and_specifications(): void
    {
        $data = IgCoverData::from('Lenovo ThinkPad T480s Intel Core i5-8350U 16GB', 'Lenovo', '', ['Operativni sistem' => 'Windows 11 Pro']);

        $this->assertSame(['intel', 'CORE', 'i5', 'intel-core-i5-gen8-9'], array_values($data['cpu']));
        $this->assertSame('Lenovo ThinkPad T480s', $data['title']);
        $this->assertSame('Windows 11 Pro', $data['os']);
        $this->assertNull(IgCoverData::from('Kingston 8GB DDR4', 'Kingston', '', [])['cpu']);
    }

    public function test_the_badge_is_picked_by_family_and_generation(): void
    {
        foreach ([
            'Intel Core i5 6500' => 'intel-core-i5-gen6-7',
            'Intel Core i5-8350U' => 'intel-core-i5-gen8-9',
            'Intel Core i5-10210U' => 'intel-core-i5-gen10',
            'Intel Core i5-1145G7' => 'intel-core-i5-gen11-13',
            'Dell Latitude 3520 i5-11Gen' => 'intel-core-i5-gen11-13',
            'Intel Core i5 1335U' => 'intel-core-i5-gen11-13',
            'Intel Core i7-1185G7' => 'intel-core-i7-gen11-13',
            'AMD Ryzen 7 5700' => 'amd-ryzen-7-gen5',
            'AMD Ryzen 5 PRO 3500U' => 'amd-ryzen-pro-5-gen3',
            'Intel Core i5' => null, // no generation written, no sticker
        ] as $name => $badge) {
            $this->assertSame($badge, IgCoverData::from($name, '', '', [])['cpu']['badge'], $name);
        }

        // Only the 11th-13th generation design exists; no other generation may borrow it.
        $dir = (string) config('ig_slides.cpu_badge_dir');
        $this->assertFileExists($dir.'/intel-core-i5-gen11-13.png');
        $this->assertFileExists($dir.'/intel-core-i7-gen11-13.png');
        $this->assertFileDoesNotExist($dir.'/intel-core-i5.png');
        $this->assertFileExists((string) config('ig_slides.tiktok'));
    }

    public function test_only_a_dedicated_gpu_has_a_badge_key(): void
    {
        foreach ([
            ['AMD', 'Radeon RX 580', 'amd-rx-500'],
            ['NVIDIA', 'GeForce RTX 3060 Ti', 'nvidia-rtx-3000'],
            ['NVIDIA', 'GeForce MX330', 'nvidia-mx-300'],
            ['AMD', 'Radeon Vega 8', null],
            ['Intel', 'UHD 620', null],
        ] as [$maker, $model, $key]) {
            $data = IgCoverData::from('Dell Latitude i5-8350U', 'Dell', '', ['Proizvođač grafike' => $maker, 'Tačan model grafike' => $model]);

            $this->assertSame($key, $data['gpu_badge'], $model);
        }

        $this->assertFileExists(config('ig_slides.gpu_badge_dir').'/amd-rx-500.png');
        foreach (['dell', 'lenovo', 'hp', 'acer', 'samsung'] as $brand) {
            $this->assertFileExists(config('ig_slides.brand_logo_dir').'/'.$brand.'.png');
        }
    }

    // ---------------------------------------------------------------- helpers

    private function warm(): void
    {
        $this->artisan('ig:slides', ['--all' => true]);
    }

    private function bySku(string $sku): Product
    {
        return Product::query()->where('sku', $sku)->firstOrFail();
    }

    /** @param list<string> $permissions */
    private function subagent(array $permissions): User
    {
        $group = UserGroup::query()->create([
            'name' => 'G '.uniqid(), 'slug' => 'g-'.uniqid(), 'status' => 'active',
            'category_access_mode' => 'all', 'include_uncategorized' => true,
        ]);
        foreach ($permissions as $slug) {
            DB::table('user_group_permissions')->insert([
                'group_id' => $group->id, 'permission_id' => DB::table('permissions')->where('slug', $slug)->value('id'), 'created_at' => now(),
            ]);
        }

        return User::query()->create([
            'role_id' => Role::query()->where('slug', 'user')->valueOrFail('id'), 'user_group_id' => $group->id,
            'username' => 'u-'.uniqid(), 'email' => uniqid().'@example.test',
            'password_hash' => Hash::make('Ig-Fake-Only-Not-Production!'), 'status' => 'active',
        ]);
    }

    private function product(string $suffix, array $overrides = []): Product
    {
        $owner = User::query()->firstOrCreate(['username' => 'ig-cover-owner'], [
            'role_id' => Role::query()->where('slug', 'superadmin')->valueOrFail('id'),
            'email' => 'ig-cover@example.test',
            'password_hash' => Hash::make('Ig-Fake-Only-Not-Production!'),
            'status' => 'active',
        ]);
        $product = Product::query()->create(array_replace([
            'created_by' => $owner->id, 'sku' => 'IG-'.strtoupper($suffix), 'slug' => 'ig-'.$suffix,
            'name' => 'Dell Latitude '.$suffix, 'description' => 'Synthetic', 'price_amount' => 199, 'price_currency' => 'EUR',
            'stock_quantity' => 2, 'status' => 'active',
        ], $overrides));
        $path = 'products/'.$product->id.'/p1.jpg';
        $im = imagecreatetruecolor(320, 240);
        ob_start();
        imagejpeg($im, null, 80);
        Storage::disk('public')->put($path, (string) ob_get_clean());
        ProductImage::query()->create([
            'product_id' => $product->id, 'storage_disk' => 'public', 'file_path' => $path, 'original_filename' => 'p1.jpg',
            'mime_type' => 'image/jpeg', 'file_size' => 1000, 'file_hash' => hash('sha256', $path), 'sort_order' => 1,
            'is_primary' => true, 'created_at' => now(),
        ]);

        return $product;
    }
}
