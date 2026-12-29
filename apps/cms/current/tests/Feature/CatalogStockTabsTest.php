<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\{Product, Role, User};
use App\Services\{CatalogQueryService, PublicRetailCatalogService};
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * "Katalog" lists active articles in stock; out-of-stock ones live in "Nema na lageru".
 *
 * @author Ald1n <https://ald1n.com>
 */
final class CatalogStockTabsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        $this->admin = User::query()->create([
            'role_id' => Role::query()->where('slug', 'superadmin')->valueOrFail('id'),
            'username' => 'stock-tabs-admin', 'email' => 'stock-tabs@example.test', 'first_name' => 'Synthetic',
            'password_hash' => Hash::make('StockTabs-OnlySyntheticSecret!'), 'status' => 'active',
        ]);
        foreach (['in' => [3, 'active'], 'out' => [0, 'active'], 'draft' => [0, 'draft'], 'off' => [2, 'inactive']] as $key => [$stock, $status]) {
            Product::query()->create([
                'sku' => 'TAB-'.$key, 'slug' => 'tab-'.$key, 'name' => 'Stavka-'.$key, 'description' => 'o',
                'price_amount' => 10, 'price_currency' => 'EUR', 'stock_quantity' => $stock, 'status' => $status,
                'created_by' => $this->admin->id,
            ]);
        }
    }

    /** @param array<string,string> $filters @return list<string> */
    private function skus(array $filters): array
    {
        $page = app(CatalogQueryService::class)->paginate($this->admin, $filters);
        self::assertSame($page->count(), $page->total());

        return $page->getCollection()->pluck('sku')->sort()->values()->all();
    }

    public function test_default_out_of_stock_and_management_views(): void
    {
        self::assertSame(['TAB-in'], $this->skus([]));
        // The filter form submits every control, empty ones included.
        self::assertSame(['TAB-in'], $this->skus(['status' => '', 'stock' => '', 'ownership' => '', 'quality' => '']));
        self::assertSame(['TAB-out'], $this->skus(['stock' => 'out']));
        self::assertSame([], $this->skus(['q' => 'Stavka-out']));
        self::assertSame(['TAB-out'], $this->skus(['q' => 'Stavka-out', 'stock' => 'out']));
        self::assertSame(['TAB-draft', 'TAB-in', 'TAB-off', 'TAB-out'], $this->skus(['view' => 'all']));
        self::assertSame(['TAB-draft', 'TAB-in', 'TAB-off', 'TAB-out'], $this->skus(['ownership' => 'mine']));
        self::assertSame(['TAB-draft'], $this->skus(['status' => 'draft']));
    }

    public function test_web_and_api_lists_follow_the_same_default(): void
    {
        $this->actingAs($this->admin)->get('/catalog')->assertOk()
            ->assertSee('Nema na lageru')->assertSee('Stavka-in')->assertDontSee('Stavka-out')->assertDontSee('Stavka-draft');
        $this->get('/catalog?stock=out')->assertOk()->assertSee('Stavka-out')->assertDontSee('Stavka-in')->assertDontSee('Stavka-draft');

        $this->actingAs($this->admin, 'sanctum')->getJson('/api/v1/products')->assertOk()
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.sku', 'TAB-in');
    }

    public function test_public_shop_separates_out_of_stock(): void
    {
        $shop = app(PublicRetailCatalogService::class);
        self::assertSame(['TAB-in'], collect($shop->search([])->items())->pluck('sku')->all());
        self::assertSame(['TAB-out'], collect($shop->search(['stock' => 'out'])->items())->pluck('sku')->all());
        // The product page of a sold-out article stays reachable.
        self::assertSame('TAB-out', $shop->bySlug('tab-out')->sku);
    }

    public function test_new_product_without_a_threshold_gets_zero(): void
    {
        self::assertSame(0, (int) Product::query()->where('sku', 'TAB-in')->value('low_stock_threshold'));
    }
}
