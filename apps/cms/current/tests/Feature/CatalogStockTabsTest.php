<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\{Brand, OperationalAlert, Product, Role, User, UserGroup};
use App\Notifications\OperationalNotification;
use App\Services\{CatalogQueryService, OperationalAutomationService, PublicRetailCatalogService, SettingsService};
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Hash, Notification};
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

    public function test_management_views_do_not_highlight_the_in_stock_tab(): void
    {
        $this->actingAs($this->admin);
        self::assertMatchesRegularExpression('~aria-current="page"\s*>Na lageru<~', (string) $this->get('/catalog')->getContent());
        foreach (['ownership=mine', 'status=draft', 'quality=missing_image', 'view=all'] as $query) {
            self::assertDoesNotMatchRegularExpression('~aria-current="page"\s*>Na lageru<~', (string) $this->get('/catalog?'.$query)->assertOk()->getContent(), $query);
        }
    }

    public function test_sold_out_tab_is_not_an_applied_filter_and_drops_brand_and_category(): void
    {
        $this->openShop();
        $html = (string) $this->get('/katalog?stock=out')->assertOk()->getContent();
        self::assertStringNotContainsString('Poništi filtere', $html);
        self::assertStringNotContainsString('aria-label="Aktivni filteri"', $html);

        $brand = Brand::query()->create(['name' => 'Samo-na-lageru', 'slug' => 'samo-na-lageru', 'status' => 'active']);
        Product::query()->where('sku', 'TAB-in')->update(['brand_id' => $brand->id]);
        $html = (string) $this->get('/katalog?brand_id='.$brand->id.'&category_id=999&sort=name')->assertOk()->getContent();
        self::assertStringContainsString('<a href="/katalog?sort=name&amp;stock=out">Nema na lageru</a>', $html);

        Product::query()->where('sku', 'TAB-out')->update(['stock_quantity' => 1]);
        $html = (string) $this->get('/katalog?stock=out')->assertOk()->getContent();
        self::assertStringContainsString('Trenutno nema artikala bez lagera.', $html);
        self::assertStringNotContainsString('Nema artikala koji odgovaraju filterima.', $html);
    }

    public function test_query_parameters_never_reveal_drafts_without_management_rights(): void
    {
        $this->openShop();
        // In stock too, so the stock default alone cannot be what hides it.
        Product::query()->where('sku', 'TAB-draft')->update(['stock_quantity' => 5]);
        $queries = ['view=all', 'status=draft', 'status=inactive', 'ownership=mine', 'ownership=unassigned',
            'quality=missing_image', 'quality=unassigned', 'view=all&status=draft&stock=out'];

        // Guest: only the public shop, which ignores management parameters.
        foreach ($queries as $query) {
            $this->get('/katalog?'.$query)->assertOk()->assertDontSee('Stavka-draft')->assertDontSee('Stavka-off');
        }
        $this->getJson('/api/v1/products?view=all')->assertUnauthorized();

        // Administrator on the public shop sees what a guest sees; the internal list is theirs to manage.
        $this->actingAs($this->user('admin', 'tabs-administrator'));
        foreach ($queries as $query) {
            $this->get('/katalog?'.$query)->assertOk()->assertDontSee('Stavka-draft')->assertDontSee('Stavka-off');
        }

        $group = UserGroup::query()->create([
            'name' => 'Subagenti tabs', 'slug' => 'subagenti-tabs', 'status' => 'active',
            'category_access_mode' => 'all', 'include_uncategorized' => true,
        ]);
        DB::table('user_group_permissions')->insert(['group_id' => $group->id,
            'permission_id' => DB::table('permissions')->where('slug', 'catalog.view')->value('id'), 'created_at' => now()]);
        $subagent = $this->user('user', 'tabs-subagent', $group->id);
        $this->actingAs($subagent);
        foreach ($queries as $query) {
            $this->get('/catalog?'.$query)->assertOk()->assertDontSee('Stavka-draft')->assertDontSee('Stavka-off');
        }
        foreach ($queries as $query) {
            $this->actingAs($subagent, 'sanctum')->getJson('/api/v1/products?'.$query)->assertOk()
                ->assertJsonMissing(['sku' => 'TAB-draft'])->assertJsonMissing(['sku' => 'TAB-off']);
        }
    }

    public function test_sold_out_active_product_alerts_even_with_threshold_zero(): void
    {
        Notification::fake();
        Product::query()->where('sku', 'TAB-off')->update(['stock_quantity' => 0]);
        $ids = Product::query()->pluck('id', 'sku');

        app(OperationalAutomationService::class)->run(force: false);
        app(OperationalAutomationService::class)->run(force: false);

        // Only the sold-out active article: not the draft, the inactive or the stocked one.
        self::assertSame(['low_stock:'.$ids['TAB-out']], OperationalAlert::query()->where('type', 'low_stock')->pluck('alert_key')->all());
        self::assertSame('Artikal je bez lagera', OperationalAlert::query()->where('type', 'low_stock')->value('title'));
        // Within the reminder window the second run stays quiet.
        Notification::assertSentToTimes($this->admin, OperationalNotification::class, 1);
    }

    private function openShop(): void
    {
        config()->set('public_storefront.enabled', true);
        app(SettingsService::class)->putMany(['public_storefront_open' => '1', 'eur_rsd_rate' => '117.2'], null);
    }

    private function user(string $role, string $username, ?int $groupId = null): User
    {
        return User::query()->create([
            'role_id' => Role::query()->where('slug', $role)->valueOrFail('id'), 'user_group_id' => $groupId,
            'username' => $username, 'email' => $username.'@example.test', 'first_name' => 'Synthetic',
            'password_hash' => Hash::make('StockTabs-OnlySyntheticSecret!'), 'status' => 'active',
        ]);
    }

    public function test_new_product_without_a_threshold_gets_zero(): void
    {
        self::assertSame(0, (int) Product::query()->where('sku', 'TAB-in')->value('low_stock_threshold'));
    }
}
