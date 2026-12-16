<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Models\{Brand,Product,ProductImage,ProductLine,ProductType,Role,User};
use App\Services\SettingsService;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\{DB,Hash,Storage};
use Tests\TestCase;

/**
 * Token-protected partner feed for trazimnudim.com: fail-closed auth,
 * storefront gate, allowlisted fields only, absolute URLs from APP_URL.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class AdFeedTrazimnudimTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'feed-test-token-0123456789abcdef0123456789abcdef';
    private const URL = '/feed/trazimnudim.json';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        $this->withoutMiddleware(ThrottleRequests::class);
        config()->set('public_storefront.enabled', true);
        config()->set('app.url', 'https://cms.example.test');
        config()->set('services.ad_feed.trazimnudim_token_sha256', hash('sha256', self::TOKEN));
        app(SettingsService::class)->putMany(['public_storefront_open' => '1', 'eur_rsd_rate' => '117.78'], null);
        Storage::fake('public');
    }

    public function test_feed_is_off_when_no_token_hash_is_configured(): void
    {
        config()->set('services.ad_feed.trazimnudim_token_sha256', '');
        $this->withToken(self::TOKEN)->getJson(self::URL)->assertNotFound();
    }

    public function test_feed_is_off_when_configured_value_is_not_a_sha256_hex(): void
    {
        config()->set('services.ad_feed.trazimnudim_token_sha256', self::TOKEN); // plain token by mistake
        $this->withToken(self::TOKEN)->getJson(self::URL)->assertNotFound();
    }

    public function test_missing_wrong_and_oversized_tokens_are_rejected(): void
    {
        // Before any withToken(): that header would persist on this test instance.
        $this->getJson(self::URL)->assertUnauthorized()->assertHeader('WWW-Authenticate', 'Bearer');
        $this->getJson(self::URL.'?token='.self::TOKEN)->assertUnauthorized(); // never accepted in the URL
        $this->withToken('wrong')->getJson(self::URL)->assertUnauthorized();
        $this->withToken(str_repeat('a', 5000))->getJson(self::URL)->assertUnauthorized();
    }

    public function test_feed_over_the_item_cap_fails_instead_of_returning_a_short_list(): void
    {
        config()->set('services.ad_feed.max_items', 1);
        $this->image($this->product('a'));
        $this->image($this->product('b'));
        $this->withToken(self::TOKEN)->getJson(self::URL)->assertStatus(503)->assertJson(['error' => 'feed_too_large']);
    }

    public function test_item_without_specifications_has_an_object_not_a_list(): void
    {
        $this->image($this->product('spec'));
        $raw = $this->withToken(self::TOKEN)->get(self::URL)->assertOk()->getContent();
        self::assertStringContainsString('"specifikacije":{}', (string) $raw);
    }

    public function test_feed_is_hidden_while_storefront_is_off(): void
    {
        app(SettingsService::class)->putMany(['public_storefront_open' => '0'], null);
        $this->withToken(self::TOKEN)->getJson(self::URL)->assertNotFound();
    }

    public function test_valid_token_returns_only_in_stock_items_with_photo_and_allowlisted_fields(): void
    {
        $in = $this->product('in', ['stock_quantity' => 3, 'description' => '<b>Dell</b> <script>alert(1)</script>Latitude']);
        $image = $this->image($in);
        $none = $this->product('out', ['stock_quantity' => 0]);
        $this->image($none);
        $this->product('nophoto', ['stock_quantity' => 2]);

        $response = $this->withToken(self::TOKEN)->getJson(self::URL)->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $json = $response->json();
        self::assertSame(1, $json['verzija']);
        self::assertSame(1, $json['ukupno']);
        $item = $json['artikli'][0];
        self::assertSame('ADF-IN', $item['sku']);
        self::assertSame(3, $item['kolicina']);
        self::assertTrue($item['na_lageru']);
        self::assertSame(['https://cms.example.test/katalog/slika/'.$image->id], $item['slike']);
        self::assertSame(['https://cms.example.test/katalog/slika/'.$image->id.'?r=display'], $item['slike_webp']);
        self::assertSame('https://cms.example.test/katalog/adf-in', $item['url']);
        self::assertStringNotContainsString('<', $item['opis']);
        self::assertStringNotContainsString('<script', $item['opis']);

        // Only the documented keys leave the CMS: no ids, costs, commissions or creator.
        self::assertSame(
            ['azurirano','brend','cena','cena_rsd','ig_slajdovi','kategorija','kolicina','model','na_lageru','naziv','opis','serija','sku','slike','slike_webp','specifikacije','stanje','tip_artikla','url','valuta'],
            collect(array_keys($item))->sort()->values()->all()
        );
    }

    public function test_series_model_and_type_are_exposed_and_null_when_missing(): void
    {
        $brand = Brand::query()->create(['name' => 'Dell', 'slug' => 'adf-dell']);
        $line = ProductLine::query()->create(['brand_id' => $brand->id, 'name' => 'Latitude', 'slug' => 'adf-latitude']);
        $type = ProductType::query()->create(['name' => 'Laptop', 'slug' => 'adf-laptop']);
        $full = $this->product('full', [
            'brand_id' => $brand->id, 'product_line_id' => $line->id,
            'product_type_id' => $type->id, 'model_name' => '5490',
        ]);
        $this->image($full);
        $this->image($this->product('bare', ['model_name' => '  ']));

        $items = collect($this->withToken(self::TOKEN)->getJson(self::URL)->assertOk()->json('artikli'))->keyBy('sku');
        self::assertSame('Latitude', $items['ADF-FULL']['serija']);
        self::assertSame('5490', $items['ADF-FULL']['model']);
        self::assertSame('Laptop', $items['ADF-FULL']['tip_artikla']);
        self::assertNull($items['ADF-BARE']['serija']);
        self::assertNull($items['ADF-BARE']['model']);
        self::assertNull($items['ADF-BARE']['tip_artikla']);
    }

    public function test_query_count_does_not_grow_with_the_number_of_items(): void
    {
        $brand = Brand::query()->create(['name' => 'HP', 'slug' => 'adf-hp']);
        $line = ProductLine::query()->create(['brand_id' => $brand->id, 'name' => 'EliteBook', 'slug' => 'adf-elitebook']);
        $type = ProductType::query()->create(['name' => 'Laptop', 'slug' => 'adf-laptop2']);
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->withToken(self::TOKEN)->getJson(self::URL)->assertOk();
            // Only the series/type lookups: other per-item queries are outside this change.
            $n = collect(DB::getQueryLog())->filter(fn (array $q): bool => preg_match('/from `?(product_lines|product_types)`?/i', $q['query']) === 1)->count();
            DB::disableQueryLog();

            return $n;
        };
        foreach (['a', 'b'] as $s) {
            $this->image($this->product($s, ['brand_id' => $brand->id, 'product_line_id' => $line->id, 'product_type_id' => $type->id]));
        }
        $two = $count();
        foreach (['c', 'd', 'e', 'f'] as $s) {
            $this->image($this->product($s, ['brand_id' => $brand->id, 'product_line_id' => $line->id, 'product_type_id' => $type->id]));
        }
        self::assertSame(2, $two); // one eager query each, however many items
        self::assertSame(2, $count());
    }

    public function test_urls_ignore_a_forged_host_header(): void
    {
        $this->image($this->product('host'));
        $json = $this->withToken(self::TOKEN)->withHeaders(['Host' => 'evil.example', 'X-Forwarded-Host' => 'evil.example'])
            ->getJson(self::URL)->assertOk()->json();
        self::assertStringStartsWith('https://cms.example.test/', $json['artikli'][0]['slike'][0]);
    }

    private function product(string $suffix, array $overrides = []): Product
    {
        $owner = User::query()->firstOrCreate(['username' => 'adf-fixture-owner'], [
            'role_id' => Role::query()->where('slug', 'superadmin')->valueOrFail('id'),
            'email' => 'adf-owner@example.test',
            'password_hash' => Hash::make('Adf-Fake-Only-Not-Production!'),
            'status' => 'active',
        ]);

        return Product::query()->create(array_replace([
            'created_by' => $owner->id, 'sku' => 'ADF-'.strtoupper($suffix),
            'slug' => 'adf-'.$suffix, 'name' => 'Feed '.$suffix,
            'description' => 'Synthetic feed product',
            'price_amount' => 199, 'price_currency' => 'EUR',
            'stock_quantity' => 1, 'status' => 'active',
        ], $overrides));
    }

    private function image(Product $product): ProductImage
    {
        $path = 'products/'.$product->id.'/valid.png';
        Storage::disk('public')->put($path, (string) base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/ak8AAAAASUVORK5CYII='
        ));

        return ProductImage::query()->create([
            'product_id' => $product->id, 'storage_disk' => 'public',
            'file_path' => $path, 'original_filename' => 'synthetic.png',
            'mime_type' => 'image/png', 'file_size' => 67,
            'file_hash' => str_repeat('a', 64), 'sort_order' => 1,
            'is_primary' => true, 'created_at' => now(),
        ]);
    }
}
