<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\{Product, ProductImage, ProductSpecValue, Role, SpecificationField, User};
use App\Services\IgSlides\{IgSlideCache, IgSlideRenderer};
use App\Services\SettingsService;
use App\Support\ProductCover;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Expression;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Cache, DB, File, Hash, Log, Storage};
use Tests\TestCase;

/**
 * GET /ig/{sku}/{n}.jpg, its disk cache, the ig:slides command and the
 * ig_slajdovi feed field (GD path; CI has no Imagick).
 *
 * @author Ald1n <https://ald1n.com>
 */
final class IgSlideRouteTest extends TestCase
{
    use RefreshDatabase;

    private string $cacheDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        Storage::fake('public');
        $this->cacheDir = storage_path('app/ig-slides-test-'.bin2hex(random_bytes(5)));
        config()->set('ig_slides.cache_dir', $this->cacheDir);
        config()->set('ig_slides.driver', 'gd');
        config()->set('app.url', 'https://cms.example.test');
        config()->set('public_storefront.enabled', true);
        app(SettingsService::class)->putMany(['public_storefront_open' => '1', 'eur_rsd_rate' => '117.78'], null);
    }

    protected function tearDown(): void
    {
        is_file($this->cacheDir) ? @unlink($this->cacheDir) : File::deleteDirectory($this->cacheDir);
        Product::clearBootedModels();
        parent::tearDown();
    }

    public function test_serves_a_1080x1350_jpeg_without_cookies_and_with_cache_headers(): void
    {
        $this->product('ok', 2);
        foreach ([1, 2, 3] as $n) {
            $response = $this->get("/ig/IG-OK/$n.jpg"); // 2 photos + the title slide = 3 slides
            $response->assertOk()->assertHeader('Content-Type', 'image/jpeg');
            $info = getimagesizefromstring((string) $response->getContent());
            $this->assertSame([1080, 1350, IMAGETYPE_JPEG], [$info[0], $info[1], $info[2]]);
            $this->assertSame('max-age=0, must-revalidate, public', (string) $response->headers->get('Cache-Control'));
            $this->assertNotEmpty($response->headers->get('ETag'));
            $this->assertFalse($response->headers->has('Set-Cookie'));
            $this->assertSame([], $response->headers->getCookies());
        }
        $this->get('/ig/IG-OK/4.jpg')->assertNotFound(); // more than the product has
    }

    public function test_unservable_requests_are_all_404(): void
    {
        $this->product('nostock', 1, ['stock_quantity' => 0]);
        $this->product('draft', 1, ['status' => 'draft']);
        $this->product('deleted', 1, ['deleted_at' => now()]);
        $this->product('nophoto', 0);
        $this->product('good', 1);
        foreach ([
            '/ig/IG-NOSTOCK/1.jpg', '/ig/IG-DRAFT/1.jpg', '/ig/IG-DELETED/1.jpg', '/ig/IG-NOPHOTO/1.jpg',
            '/ig/NO-SUCH-SKU/1.jpg',
            '/ig/ig-good/1.jpg',            // different case than the stored SKU
            '/ig/IG-GOOD/0.jpg', '/ig/IG-GOOD/11.jpg', '/ig/IG-GOOD/01.jpg', '/ig/IG-GOOD/x.jpg',
            '/ig/IG-GOOD/3.jpg',            // product has only 2 slides
            '/ig/IG-GOOD,IG-OK/1.jpg', '/ig/%2e%2e%2f%2e%2e%2fetc%2fpasswd/1.jpg', '/ig/../IG-GOOD/1.jpg',
            '/ig/..%5C..%5Cx/1.jpg', '/ig/'.str_repeat('A', 300).'/1.jpg',
        ] as $url) {
            $this->get($url)->assertNotFound();
        }
        foreach (['/ig/%FF%FE/1.jpg', '/ig/IG-GOOD%00/1.jpg'] as $url) { // malformed bytes: 400 from the framework or 404, never an image
            $this->assertContains($this->get($url)->getStatusCode(), [400, 404]);
        }
        $this->get('/ig/IG-GOOD/1.jpg')->assertOk(); // the fixture itself is servable
        $this->assertSame(['IG-GOOD'], array_map('basename', glob($this->cacheDir.'/*', GLOB_ONLYDIR)));
    }

    public function test_etag_gives_304_and_a_price_change_rebuilds_the_cache_and_removes_the_old_file(): void
    {
        $product = $this->product('etag', 1);
        $first = $this->get('/ig/IG-ETAG/1.jpg')->assertOk();
        $etag = (string) $first->headers->get('ETag');
        $this->assertSame(1, count(glob($this->cacheDir.'/IG-ETAG/1-*.jpg')));
        $oldFile = glob($this->cacheDir.'/IG-ETAG/1-*.jpg')[0];

        $this->get('/ig/IG-ETAG/1.jpg', ['If-None-Match' => $etag])->assertStatus(304);

        // The superseded file goes only once it is older than 10 minutes (a request on the old
        // fingerprint may still be in flight); a fresh one stays.
        touch($oldFile, time() - 700);
        $product->forceFill(['price_amount' => 249])->save();
        $second = $this->get('/ig/IG-ETAG/1.jpg', ['If-None-Match' => $etag])->assertOk();
        $this->assertNotSame($etag, $second->headers->get('ETag'));
        $files = glob($this->cacheDir.'/IG-ETAG/1-*.jpg');
        $this->assertCount(1, $files);
        $this->assertNotSame($oldFile, $files[0]);
        $this->assertSame([], glob($this->cacheDir.'/IG-ETAG/.*.tmp') ?: []);

        $newFile = $files[0];
        $product->forceFill(['price_amount' => 250])->save();
        $this->get('/ig/IG-ETAG/1.jpg')->assertOk();
        $this->assertFileExists($newFile); // written a moment ago: not "old", so it is kept
        $this->assertCount(2, glob($this->cacheDir.'/IG-ETAG/1-*.jpg'));
    }

    public function test_a_sku_that_differs_only_in_case_is_refused_even_when_the_database_matches_it(): void
    {
        // MariaDB compares sku case-insensitively (utf8mb4_unicode_ci), SQLite does not. SQLite is made
        // to behave like MariaDB here, so the exact-match check in the controller is what answers 404.
        $this->product('case', 1);
        if (DB::connection()->getDriverName() === 'sqlite') {
            Product::addGlobalScope('case-insensitive-sku', static function (Builder $query): void {
                foreach ($query->getQuery()->wheres as &$where) {
                    if (($where['column'] ?? null) === 'sku') {
                        $where['column'] = new Expression('"products"."sku" COLLATE NOCASE');
                    }
                }
            });
        }
        $this->assertTrue(Product::query()->where('sku', 'ig-case')->exists(), 'the database lookup must match the other case');

        $this->get('/ig/ig-case/1.jpg')->assertNotFound();
        $this->get('/ig/Ig-Case/2.jpg')->assertNotFound();
        $this->get('/ig/IG-CASE/1.jpg')->assertOk();
    }

    public function test_a_photo_that_cannot_be_decoded_gives_503_and_is_not_cached(): void
    {
        $product = $this->product('bad', 0);
        // A valid PNG header (so the size check passes) followed by garbage: it cannot be decoded.
        ob_start();
        imagepng(imagecreatetruecolor(300, 200));
        $png = (string) ob_get_clean();
        $path = 'products/'.$product->id.'/broken.png';
        Storage::disk('public')->put($path, substr($png, 0, 41).str_repeat("\x01", 64));
        ProductImage::query()->create([
            'product_id' => $product->id, 'storage_disk' => 'public', 'file_path' => $path, 'original_filename' => 'broken.png',
            'mime_type' => 'image/png', 'file_size' => 100, 'file_hash' => hash('sha256', $path), 'sort_order' => 1,
            'is_primary' => true, 'created_at' => now(),
        ]);
        Log::spy();

        $response = $this->get('/ig/IG-BAD/1.jpg');
        $response->assertStatus(503);
        $this->assertSame('30', $response->headers->get('Retry-After'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        Log::shouldHaveReceived('warning')->atLeast()->once();
        Log::shouldHaveReceived('error')->atLeast()->once();
        $this->assertSame([], glob($this->cacheDir.'/IG-BAD/*') ?: []);
    }

    public function test_an_unwritable_cache_still_serves_the_slide_and_logs_a_warning(): void
    {
        $this->product('nocache', 1);
        file_put_contents($this->cacheDir, 'a file where the cache directory should be');
        Log::spy();

        $this->get('/ig/IG-NOCACHE/1.jpg')->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        Log::shouldHaveReceived('warning')->atLeast()->once();
    }

    public function test_the_route_pattern_follows_the_slide_limit(): void
    {
        $pattern = app('router')->getRoutes()->getByName('ig-slides.show')->wheres['n'];
        for ($n = 1; $n <= IgSlideRenderer::MAX_SLIDES; $n++) {
            $this->assertSame(1, preg_match('/\A(?:'.$pattern.')\z/', (string) $n), "n=$n");
        }
        foreach (['0', (string) (IgSlideRenderer::MAX_SLIDES + 1), '01', '100', ''] as $n) {
            $this->assertSame(0, preg_match('/\A(?:'.$pattern.')\z/', $n), "n=$n");
        }
        $this->assertSame(10, IgSlideRenderer::MAX_SLIDES);
    }

    public function test_photos_above_the_pixel_limit_are_not_listed_in_the_feed_or_served(): void
    {
        $token = 'feed-test-token-0123456789abcdef0123456789abcdef';
        config()->set('services.ad_feed.trazimnudim_token_sha256', hash('sha256', $token));
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $this->product('big', 2); // photos are 330x240 and 340x240 pixels
        config()->set('ig_slides.max_source_pixels', 80_000); // 340x240 = 81 600 is over, 330x240 = 79 200 is not

        $urls = collect($this->withToken($token)->getJson('/feed/trazimnudim.json')->assertOk()->json('artikli'))->keyBy('sku')['IG-BIG']['ig_slajdovi'];
        $this->assertSame(['https://cms.example.test/ig/IG-BIG/1.jpg', 'https://cms.example.test/ig/IG-BIG/2.jpg'], $urls);
        $this->get('/ig/IG-BIG/2.jpg')->assertOk();
        $this->get('/ig/IG-BIG/3.jpg')->assertNotFound();
    }

    public function test_a_web_request_never_makes_a_display_copy_and_the_command_does(): void
    {
        config()->set('ig_slides.cover', true); // off in phpunit.xml for the older tests
        [$product, $copy] = $this->oversizedProduct('huge');

        $this->get('/ig/IG-HUGE/1.jpg')->assertNotFound();
        $this->assertNull(ProductCover::path($product->fresh()));
        Storage::disk('public')->assertMissing($copy);

        $this->artisan('ig:slides', ['--all' => true])->assertExitCode(0);
        Storage::disk('public')->assertExists($copy);

        $cover = (string) ProductCover::path($product->fresh());
        $response = $this->get($cover)->assertOk();
        // max-age=86400 only when ?v= equals the route's own fingerprint
        $this->assertSame('max-age=86400, public', (string) $response->headers->get('Cache-Control'));
    }

    public function test_a_display_copy_that_cannot_be_made_is_logged_and_the_run_goes_on(): void
    {
        [$product] = $this->oversizedProduct('stuck');
        $this->product('fine', 1);
        Storage::disk('public')->put('products/_optimized/'.$product->id, 'a file where the directory belongs');
        Log::spy();

        $this->artisan('ig:slides', ['--all' => true])->assertExitCode(0);

        Log::shouldHaveReceived('warning')->withArgs(static fn (string $m, array $c = []): bool => $m === 'IG slide: display copy not made.' && $c['sku'] === 'IG-STUCK')->once();
        $this->assertNotSame([], glob($this->cacheDir.'/IG-FINE/1-*.jpg') ?: []);
    }

    /** @return array{Product, string} a 2000x1000 photo over the limit, and where its display copy goes */
    private function oversizedProduct(string $suffix): array
    {
        config()->set('ig_slides.max_source_pixels', 1_500_000); // the 1600x800 copy is under it
        $product = $this->product($suffix, 1);
        $image = ProductImage::query()->where('product_id', $product->id)->firstOrFail();
        Storage::disk('public')->put($image->file_path, $this->jpeg(2000, 1000));

        return [$product, 'products/_optimized/'.$product->id.'/'.$image->id.'/display.webp'];
    }

    public function test_a_cached_file_is_served_without_drawing_again(): void
    {
        $this->product('hit', 1);
        $this->get('/ig/IG-HIT/1.jpg')->assertOk();
        $file = glob($this->cacheDir.'/IG-HIT/1-*.jpg')[0];
        file_put_contents($file, 'CACHED-MARKER');
        $this->assertSame('CACHED-MARKER', $this->get('/ig/IG-HIT/1.jpg')->getContent());
    }

    public function test_when_the_lock_is_not_obtained_the_slide_is_drawn_without_caching(): void
    {
        config()->set('ig_slides.lock_wait', 1);
        $product = $this->product('lock', 1);
        $fingerprint = app(IgSlideRenderer::class)->fingerprint($product->fresh());
        $held = Cache::lock(app(IgSlideCache::class)->lockKey($product, 1, $fingerprint), 30);
        $this->assertTrue($held->get());

        $response = $this->get('/ig/IG-LOCK/1.jpg')->assertOk();
        $this->assertSame(IMAGETYPE_JPEG, getimagesizefromstring((string) $response->getContent())[2]);
        $this->assertSame([], glob($this->cacheDir.'/IG-LOCK/*') ?: []);
        $held->release();
    }

    public function test_slides_do_not_depend_on_the_storefront_switch(): void
    {
        $this->product('off', 1);
        config()->set('public_storefront.enabled', false);
        app(SettingsService::class)->putMany(['public_storefront_open' => '0'], null);
        $this->get('/ig/IG-OFF/1.jpg')->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_the_ig_slides_throttle_answers_429_after_the_limit(): void
    {
        config()->set('ig_slides.rate_per_minute', 3);
        for ($i = 0; $i < 3; $i++) {
            $this->get('/ig/NO-SUCH-SKU/1.jpg')->assertNotFound();
        }
        $this->get('/ig/NO-SUCH-SKU/1.jpg')->assertStatus(429);
    }

    public function test_a_sku_that_is_not_a_plain_token_is_cached_under_a_hash_directory(): void
    {
        $this->product('x', 1, ['sku' => 'A B+C,1']);
        $this->get('/ig/'.rawurlencode('A B+C,1').'/1.jpg')->assertOk();
        $this->assertSame('h-'.sha1('A B+C,1'), basename(dirname(glob($this->cacheDir.'/*/1-*.jpg')[0])));
        $cache = app(IgSlideCache::class);
        $this->assertSame('IG-OK', $cache->dirName('IG-OK'));
        $this->assertSame('h-'.sha1('..'), $cache->dirName('..'));
        $this->assertSame('h-'.sha1('../x'), $cache->dirName('../x'));
    }

    public function test_feed_lists_exact_slide_urls_for_each_item(): void
    {
        $token = 'feed-test-token-0123456789abcdef0123456789abcdef';
        config()->set('services.ad_feed.trazimnudim_token_sha256', hash('sha256', $token));
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $this->product('feed', 2);
        $this->product('slash', 1, ['sku' => 'A/B']);

        $items = collect($this->withToken($token)->getJson('/feed/trazimnudim.json')->assertOk()->json('artikli'))->keyBy('sku');
        $this->assertSame([
            'https://cms.example.test/ig/IG-FEED/1.jpg',
            'https://cms.example.test/ig/IG-FEED/2.jpg',
            'https://cms.example.test/ig/IG-FEED/3.jpg',
        ], $items['IG-FEED']['ig_slajdovi']);
        $this->assertSame([], $items['A/B']['ig_slajdovi']); // the route cannot carry a slash
        $this->assertArrayHasKey('slike', $items['IG-FEED']); // existing fields stay

        // Every address the feed advertises must be servable.
        $advertised = 0;
        foreach ($items as $item) {
            foreach ($item['ig_slajdovi'] as $url) {
                $this->get((string) parse_url($url, PHP_URL_PATH))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
                $advertised++;
            }
        }
        $this->assertSame(3, $advertised);
    }

    public function test_feed_count_equals_the_route_count_with_and_without_specifications(): void
    {
        $token = 'feed-test-token-0123456789abcdef0123456789abcdef';
        config()->set('services.ad_feed.trazimnudim_token_sha256', hash('sha256', $token));
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $this->product('nospec', 2);
        $withSpec = $this->product('spec', 2);
        $this->specification($withSpec, 'Intel Core i5-1235U');

        $items = collect($this->withToken($token)->getJson('/feed/trazimnudim.json')->assertOk()->json('artikli'))->keyBy('sku');
        $this->assertCount(3, $items['IG-NOSPEC']['ig_slajdovi']); // title + 2 photos
        $this->assertCount(4, $items['IG-SPEC']['ig_slajdovi']);   // title + specifications + 2 photos
        foreach (['IG-NOSPEC' => 3, 'IG-SPEC' => 4] as $sku => $count) {
            for ($n = 1; $n <= $count; $n++) {
                $this->get("/ig/$sku/$n.jpg")->assertOk();
            }
            $this->get('/ig/'.$sku.'/'.($count + 1).'.jpg')->assertNotFound();
        }
        $this->artisan('ig:slides', ['sku' => 'IG-SPEC'])->expectsOutputToContain('IG_SLIDES_SLIDES=4')->assertExitCode(0);
    }

    public function test_slides_cached_with_design_version_2_are_drawn_again_under_a_new_file(): void
    {
        $this->assertSame('5', (string) config('ig_slides.design_version'));
        $this->product('ver', 1);
        config()->set('ig_slides.design_version', '2');
        $this->get('/ig/IG-VER/1.jpg')->assertOk();
        $old = glob($this->cacheDir.'/IG-VER/1-*.jpg');
        $this->assertCount(1, $old);

        config()->set('ig_slides.design_version', '5');
        $this->get('/ig/IG-VER/1.jpg')->assertOk();
        $files = glob($this->cacheDir.'/IG-VER/1-*.jpg');
        $this->assertCount(2, $files); // the v2 file is only removed once it is older than 10 minutes
        $this->assertCount(1, array_diff($files, $old));
    }

    public function test_command_warms_one_product_prints_timings_and_cleans_stale_files(): void
    {
        $this->product('cmd', 1);
        $this->artisan('ig:slides', ['sku' => 'IG-CMD'])->expectsOutputToContain('IG_SLIDES_SLIDES=2')->assertExitCode(0);
        $this->assertCount(2, glob($this->cacheDir.'/IG-CMD/*.jpg'));

        $this->artisan('ig:slides', ['sku' => 'IG-CMD'])->expectsOutputToContain('cached')->assertExitCode(0);
        $this->artisan('ig:slides', ['sku' => 'IG-CMD', '--force' => true])->expectsOutputToContain('AVG_MS=')->assertExitCode(0);

        file_put_contents($this->cacheDir.'/IG-CMD/1-0123456789abcdef0123.jpg', 'old');
        mkdir($this->cacheDir.'/IG-GONE', 0775, true);
        file_put_contents($this->cacheDir.'/IG-GONE/1-0123456789abcdef0123.jpg', 'old');
        $this->artisan('ig:slides', ['--all' => true, '--clean' => true])->assertExitCode(0);
        $this->assertFileDoesNotExist($this->cacheDir.'/IG-CMD/1-0123456789abcdef0123.jpg');
        $this->assertDirectoryDoesNotExist($this->cacheDir.'/IG-GONE');
        $this->assertCount(2, glob($this->cacheDir.'/IG-CMD/*.jpg'));

        $this->artisan('ig:slides', ['sku' => 'NO-SUCH'])->assertExitCode(1);
        $this->artisan('ig:slides')->assertExitCode(1);
    }

    public function test_command_fails_for_an_explicit_sku_that_is_not_eligible_and_names_cache_in_the_driver_column(): void
    {
        $this->product('empty', 1, ['stock_quantity' => 0]);
        $this->artisan('ig:slides', ['sku' => 'IG-EMPTY'])->expectsOutputToContain('not eligible')->assertExitCode(1);

        $this->product('warm', 1);
        $this->artisan('ig:slides', ['sku' => 'IG-WARM'])->expectsOutputToContain('driver gd')->assertExitCode(0);
        $this->artisan('ig:slides', ['sku' => 'IG-WARM'])->expectsOutputToContain('driver cache')->assertExitCode(0);
        // --all only reports products that cannot be drawn.
        $this->artisan('ig:slides', ['--all' => true])->assertExitCode(0);
    }

    public function test_clean_refuses_a_cache_directory_outside_storage_app_or_empty_and_deletes_nothing(): void
    {
        $this->product('keep', 1);
        $outside = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ig-clean-outside-'.bin2hex(random_bytes(4));
        mkdir($outside.'/some-dir', 0775, true);
        file_put_contents($outside.'/some-dir/precious.jpg', 'precious');
        try {
            foreach ([$outside, '', storage_path('app')] as $dir) {
                config()->set('ig_slides.cache_dir', $dir);
                $this->artisan('ig:slides', ['--all' => true, '--clean' => true])->assertExitCode(1);
                $this->artisan('ig:slides', ['sku' => 'IG-KEEP', '--clean' => true])->assertExitCode(1);
            }
            $this->assertFileExists($outside.'/some-dir/precious.jpg');
            $this->assertDirectoryExists(storage_path('app'));
        } finally {
            File::deleteDirectory($outside);
        }
    }

    public function test_clean_does_not_follow_symlinks_and_removes_only_stale_temp_files(): void
    {
        $this->product('tmp', 1);
        $this->artisan('ig:slides', ['sku' => 'IG-TMP'])->assertExitCode(0);
        $dir = $this->cacheDir.'/IG-TMP';
        file_put_contents($dir.'/.1-aaaaaaaaaaaa.tmp', 'stale');
        touch($dir.'/.1-aaaaaaaaaaaa.tmp', time() - 7200);
        file_put_contents($dir.'/.1-bbbbbbbbbbbb.tmp', 'fresh');

        $target = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ig-clean-link-'.bin2hex(random_bytes(4));
        mkdir($target, 0775, true);
        file_put_contents($target.'/precious.jpg', 'precious');
        $linked = @symlink($target, $this->cacheDir.'/IG-LINK');
        try {
            $this->artisan('ig:slides', ['--all' => true, '--clean' => true])->assertExitCode(0);
            $this->assertFileDoesNotExist($dir.'/.1-aaaaaaaaaaaa.tmp');
            $this->assertFileExists($dir.'/.1-bbbbbbbbbbbb.tmp');
            $this->assertCount(2, glob($dir.'/*.jpg'));
            $this->assertFileExists($target.'/precious.jpg'); // the link target is never entered
            if (!$linked) {
                $this->markTestIncomplete('Symbolic links cannot be created here; the temp-file part passed.');
            }
        } finally {
            File::deleteDirectory($target);
        }
    }

    // ---------------------------------------------------------------- helpers

    private function product(string $suffix, int $photos, array $overrides = []): Product
    {
        $owner = User::query()->firstOrCreate(['username' => 'ig-fixture-owner'], [
            'role_id' => Role::query()->where('slug', 'superadmin')->valueOrFail('id'),
            'email' => 'ig-owner@example.test',
            'password_hash' => Hash::make('Ig-Fake-Only-Not-Production!'),
            'status' => 'active',
        ]);
        $product = Product::query()->create(array_replace([
            'created_by' => $owner->id, 'sku' => 'IG-'.strtoupper($suffix), 'slug' => 'ig-'.$suffix,
            'name' => 'Dell Latitude '.$suffix, 'description' => 'Synthetic', 'price_amount' => 199, 'price_currency' => 'EUR',
            'stock_quantity' => 2, 'status' => 'active',
        ], $overrides));
        for ($i = 1; $i <= $photos; $i++) {
            $path = 'products/'.$product->id.'/p'.$i.'.jpg';
            Storage::disk('public')->put($path, $this->jpeg(320 + $i * 10, 240));
            ProductImage::query()->create([
                'product_id' => $product->id, 'storage_disk' => 'public', 'file_path' => $path, 'original_filename' => 'p'.$i.'.jpg',
                'mime_type' => 'image/jpeg', 'file_size' => 1000, 'file_hash' => hash('sha256', $path), 'sort_order' => $i,
                'is_primary' => $i === 1, 'created_at' => now(),
            ]);
        }

        return $product;
    }

    private function specification(Product $product, string $text): void
    {
        $field = SpecificationField::query()->firstOrCreate(['slug' => 'procesor'], [
            'name' => 'Procesor', 'data_type' => 'text', 'filter_type' => 'none', 'status' => 'active',
        ]);
        ProductSpecValue::query()->create(['product_id' => $product->id, 'field_id' => $field->id, 'value_text' => $text]);
    }

    private function jpeg(int $w, int $h): string
    {
        $im = imagecreatetruecolor($w, $h);
        imagefilledrectangle($im, 0, 0, $w, $h, imagecolorallocate($im, 200, 210, 230));
        ob_start();
        imagejpeg($im, null, 80);

        return (string) ob_get_clean();
    }
}
