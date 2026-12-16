<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\{Product, ProductImage, Role, User};
use App\Services\IgSlides\IgSlideRenderer;
use App\Services\SettingsService;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{File, Hash, Log, Storage};
use Tests\TestCase;

/**
 * Every slide address the ad feed lists answers 200 image/jpeg, the next index answers 404, and the
 * renderer names the reason a product has no slides (GD path; CI has no Imagick).
 *
 * @author Ald1n <https://ald1n.com>
 */
final class IgFeedConsistencyTest extends TestCase
{
    use RefreshDatabase;

    private string $cacheDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        Storage::fake('public');
        $this->cacheDir = storage_path('app/ig-feed-consistency-'.bin2hex(random_bytes(5)));
        config()->set('ig_slides.cache_dir', $this->cacheDir);
        config()->set('ig_slides.driver', 'gd');
        config()->set('app.url', 'https://cms.example.test');
        config()->set('public_storefront.enabled', true);
        app(SettingsService::class)->putMany(['public_storefront_open' => '1', 'eur_rsd_rate' => '117.78'], null);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->cacheDir);
        parent::tearDown();
    }

    public function test_every_address_in_the_feed_is_served_and_the_next_index_is_404(): void
    {
        $token = 'feed-test-token-0123456789abcdef0123456789abcdef';
        config()->set('services.ad_feed.trazimnudim_token_sha256', hash('sha256', $token));
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $this->product('one', 1);
        $this->product('three', 3);

        $items = collect($this->withToken($token)->getJson('/feed/trazimnudim.json')->assertOk()->json('artikli'))
            ->filter(static fn (array $item): bool => $item['ig_slajdovi'] !== []);
        $this->assertCount(2, $items); // not vacuous: both fixtures are listed with slides

        foreach ($items as $item) {
            $urls = $item['ig_slajdovi'];
            foreach ($urls as $i => $url) {
                $this->assertSame("/ig/{$item['sku']}/".($i + 1).'.jpg', parse_url($url, PHP_URL_PATH));
                $this->get((string) parse_url($url, PHP_URL_PATH))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
            }
            $this->get("/ig/{$item['sku']}/".(count($urls) + 1).'.jpg')->assertNotFound();
        }
    }

    public function test_ineligible_reason_names_the_first_failing_rule(): void
    {
        $renderer = app(IgSlideRenderer::class);
        $this->assertNull($renderer->ineligibleReason($this->product('ok', 1)));
        $this->assertTrue($renderer->isEligible($this->product('ok2', 1)));

        $cases = [
            'status' => $this->product('draft', 1, ['status' => 'draft']),
            'deleted' => $this->product('gone', 1, ['deleted_at' => now()]),
            'stock' => $this->product('empty', 1, ['stock_quantity' => 0]),
            'price' => $this->product('free', 1, ['price_amount' => 0]),
            'no_usable_photo' => $this->product('bare', 0),
        ];
        foreach ($cases as $reason => $product) {
            $this->assertSame($reason, $renderer->ineligibleReason($product), $reason);
            $this->assertFalse($renderer->isEligible($product), $reason);
        }
    }

    public function test_a_photo_without_a_file_is_reported_and_logged_with_the_404(): void
    {
        $product = $this->product('lost', 1);
        $image = $product->images()->firstOrFail();
        Storage::disk('public')->delete($image->file_path);
        $renderer = app(IgSlideRenderer::class);
        $product = $product->fresh();

        $this->assertSame('no_usable_photo', $renderer->ineligibleReason($product));
        $this->assertSame([(int) $image->id => 'no_file'], $renderer->photoRejections($product));

        Log::spy();
        $this->get('/ig/IG-LOST/1.jpg')->assertNotFound()->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        Log::shouldHaveReceived('info')->withArgs(static fn (string $message, array $context = []): bool => $message === 'IG slide 404'
            && $context['sku'] === 'IG-LOST' && $context['reason'] === 'no_usable_photo' && $context['photos'] === [(int) $image->id => 'no_file'])->once();
    }

    public function test_an_unsupported_photo_type_is_reported(): void
    {
        $product = $this->product('gif', 1);
        $image = $product->images()->firstOrFail();
        $im = imagecreatetruecolor(20, 20);
        ob_start();
        imagegif($im);
        Storage::disk('public')->put($image->file_path, (string) ob_get_clean());

        $this->assertSame([(int) $image->id => 'type'], app(IgSlideRenderer::class)->photoRejections($product->fresh()));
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
            $im = imagecreatetruecolor(320 + $i * 10, 240);
            ob_start();
            imagejpeg($im, null, 80);
            Storage::disk('public')->put($path, (string) ob_get_clean());
            ProductImage::query()->create([
                'product_id' => $product->id, 'storage_disk' => 'public', 'file_path' => $path, 'original_filename' => 'p'.$i.'.jpg',
                'mime_type' => 'image/jpeg', 'file_size' => 1000, 'file_hash' => hash('sha256', $path), 'sort_order' => $i,
                'is_primary' => $i === 1, 'created_at' => now(),
            ]);
        }

        return $product;
    }
}
