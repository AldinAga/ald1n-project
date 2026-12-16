<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Models\{Product,ProductImage,Role,User};
use App\Services\AdSync\AdSyncService;
use App\Services\SettingsService;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Hash,Log,Storage};
use Tests\TestCase;

/**
 * ads:sync scaffold: dry-run by default, fake driver only logs, no outbound call.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class AdSyncCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        config()->set('public_storefront.enabled', true);
        config()->set('app.url', 'https://cms.example.test');
        app(SettingsService::class)->putMany(['public_storefront_open' => '1', 'eur_rsd_rate' => '117.78'], null);
        Storage::fake('public');
        $this->image($this->product('ADS-ONE'));
    }

    public function test_disabled_by_default_prints_the_plan_and_sends_nothing(): void
    {
        self::assertFalse((bool) config('ad_sync.enabled'));
        self::assertSame('fake', config('ad_sync.driver'));
        Log::spy();

        $this->artisan('ads:sync', ['--sku' => 'ADS-ONE'])->expectsOutputToContain('upsert ADS-ONE')->assertSuccessful();

        Log::shouldNotHaveReceived('info', ['ad_sync.fake', \Mockery::any()]);
    }

    public function test_enabled_with_dry_run_still_sends_nothing(): void
    {
        config()->set('ad_sync.enabled', true);
        Log::spy();

        $this->artisan('ads:sync', ['--all' => true, '--dry-run' => true])->expectsOutputToContain('upsert ADS-ONE')->assertSuccessful();

        Log::shouldNotHaveReceived('info', ['ad_sync.fake', \Mockery::any()]);
    }

    public function test_enabled_run_goes_through_the_fake_driver_log_only(): void
    {
        config()->set('ad_sync.enabled', true);
        Log::spy();

        $this->artisan('ads:sync', ['--all' => true])->assertSuccessful();

        Log::shouldHaveReceived('info')->once()->with('ad_sync.fake', \Mockery::on(
            static fn (array $ctx): bool => $ctx['action'] === 'update' && $ctx['externalId'] === 'ADS-ONE'
                && $ctx['payload']['title'] === 'Feed ADS-ONE',
        ));
    }

    public function test_sku_missing_from_feed_is_planned_as_remove(): void
    {
        config()->set('ad_sync.enabled', true);
        Log::spy();

        $this->artisan('ads:sync', ['--sku' => 'GONE-1'])->expectsOutputToContain('remove GONE-1')->assertSuccessful();

        Log::shouldHaveReceived('info')->once()->with('ad_sync.fake', \Mockery::on(
            static fn (array $ctx): bool => $ctx['action'] === 'remove' && $ctx['externalId'] === 'GONE-1',
        ));
    }

    public function test_requires_exactly_one_of_sku_or_all(): void
    {
        $this->artisan('ads:sync')->assertExitCode(2);
        $this->artisan('ads:sync', ['--sku' => 'ADS-ONE', '--all' => true])->assertExitCode(2);
    }

    public function test_unknown_driver_fails_instead_of_silently_skipping(): void
    {
        config()->set('ad_sync.driver', 'nope');
        $this->expectException(\RuntimeException::class);
        app(AdSyncService::class)->publisher();
    }

    public function test_payload_follows_the_feed_fields(): void
    {
        $plan = app(AdSyncService::class)->plan('ADS-ONE');
        $payload = $plan[0]['payload'];

        self::assertSame('upsert', $plan[0]['action']);
        self::assertSame('ADS-ONE', $payload['externalId']);
        self::assertSame(199.0, $payload['price']);
        self::assertSame('EUR', $payload['currency']);
        self::assertSame(3, $payload['quantity']);
        self::assertStringStartsWith('https://cms.example.test/', $payload['images'][0]);
        self::assertStringStartsWith('https://cms.example.test/', $payload['sourceUrl']);
        self::assertInstanceOf(\stdClass::class, $payload['attributes']);
    }

    private function product(string $sku): Product
    {
        $owner = User::query()->firstOrCreate(['username' => 'ads-fixture-owner'], [
            'role_id' => Role::query()->where('slug', 'superadmin')->valueOrFail('id'),
            'email' => 'ads-owner@example.test',
            'password_hash' => Hash::make('Ads-Fake-Only-Not-Production!'),
            'status' => 'active',
        ]);

        return Product::query()->create([
            'created_by' => $owner->id, 'sku' => $sku, 'slug' => strtolower($sku),
            'name' => 'Feed '.$sku, 'description' => 'Synthetic product',
            'price_amount' => 199, 'price_currency' => 'EUR',
            'stock_quantity' => 3, 'status' => 'active',
        ]);
    }

    private function image(Product $product): void
    {
        $path = 'products/'.$product->id.'/valid.png';
        Storage::disk('public')->put($path, (string) base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/ak8AAAAASUVORK5CYII='
        ));
        ProductImage::query()->create([
            'product_id' => $product->id, 'storage_disk' => 'public',
            'file_path' => $path, 'original_filename' => 'synthetic.png',
            'mime_type' => 'image/png', 'file_size' => 67,
            'file_hash' => str_repeat('a', 64), 'sort_order' => 1,
            'is_primary' => true, 'created_at' => now(),
        ]);
    }
}
