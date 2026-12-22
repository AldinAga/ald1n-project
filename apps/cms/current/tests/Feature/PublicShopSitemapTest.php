<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\SettingsService;
use App\Support\PublicLegalTemplates;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Public shop sitemap. Synthetic data only.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class PublicShopSitemapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        app(SettingsService::class)->putMany(['public_storefront_open' => '1'], null);
        config()->set('public_storefront.enabled', true);
        config()->set('app.url', 'https://shop.example.test');
    }

    public function test_sitemap_lists_only_what_a_guest_can_open(): void
    {
        $this->product('listed');
        $this->product('draft', ['status' => 'draft']);
        $this->product('archived', ['deleted_at' => now()]);
        $this->product('no-price', ['price_amount' => 0]);
        DB::table('products')->where('slug', 'listed')->update(['updated_at' => '2026-03-04 05:06:07']);

        $response = $this->get('/sitemap.xml', ['Host' => 'evil.example'])->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        self::assertSame([], $response->headers->getCookies());

        $xml = simplexml_load_string((string) $response->getContent());
        self::assertNotFalse($xml);
        $urls = [];
        foreach ($xml->url as $url) {
            $urls[(string) $url->loc] = substr((string) $url->lastmod, 0, 19);
        }

        $expected = ['https://shop.example.test/katalog' => '2026-03-04T05:06:07',
            'https://shop.example.test/pravne-informacije' => ''];
        foreach (PublicLegalTemplates::PAGES as $page) {
            $expected['https://shop.example.test/'.$page['slug']] = '';
        }
        $expected['https://shop.example.test/katalog/listed'] = '2026-03-04T05:06:07';
        self::assertSame($expected, $urls);
    }

    public function test_sitemap_is_not_found_while_the_shop_is_closed(): void
    {
        $this->product('listed');
        config()->set('public_storefront.enabled', false);
        $this->get('/sitemap.xml')->assertNotFound();

        config()->set('public_storefront.enabled', true);
        app(SettingsService::class)->putMany(['public_storefront_open' => '0'], null);
        $this->get('/sitemap.xml')->assertNotFound();
    }

    /** @param array<string,mixed> $overrides */
    private function product(string $slug, array $overrides = []): void
    {
        $creator = User::query()->firstOrCreate(['username' => 'sitemap-owner'], [
            'role_id' => Role::query()->where('slug', 'superadmin')->valueOrFail('id'),
            'email' => 'sitemap-owner@example.test',
            'password_hash' => Hash::make('PrivateSynthetic-Only123!'),
            'status' => 'active',
        ]);
        Product::query()->create(array_replace([
            'created_by' => $creator->id, 'sku' => strtoupper($slug), 'slug' => $slug, 'name' => $slug,
            'price_amount' => 1000, 'price_currency' => 'RSD', 'stock_quantity' => 3, 'status' => 'active',
            'description' => 'Javni opis',
        ], $overrides));
    }
}
