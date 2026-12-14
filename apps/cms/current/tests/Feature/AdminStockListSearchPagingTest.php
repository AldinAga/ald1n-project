<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class AdminStockListSearchPagingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
    }

    public function test_stock_list_paginates_beyond_thirty_and_keeps_filters_in_page_links(): void
    {
        $admin = $this->user('admin', 'admin');
        for ($i = 1; $i <= 35; $i++) {
            $this->product($admin, sprintf('PAGE-%02d', $i), 'Artikal paginacija '.$i, 100 + $i);
        }
        $this->product($admin, 'OTHER-1', 'Drugo', 5);

        $first = $this->actingAs($admin)->get('/admin/stock-movements?q=PAGE-&sort=sku')->assertOk();
        self::assertSame(35, $first->viewData('products')->total());
        self::assertCount(30, $first->viewData('products')->items());
        $first->assertDontSee('OTHER-1');
        $first->assertSee('stanje_page=2', false);
        $first->assertSee('q=PAGE-', false);

        $second = $this->actingAs($admin)->get('/admin/stock-movements?q=PAGE-&sort=sku&stanje_page=2')->assertOk();
        self::assertCount(5, $second->viewData('products')->items());
        $second->assertSee('PAGE-35');
    }

    public function test_search_by_name_and_sku_low_stock_filter_and_sorting(): void
    {
        $admin = $this->user('admin', 'admin');
        $this->product($admin, 'AAA-1', 'Zeta kabl', 50);
        $this->product($admin, 'BBB-2', 'Alfa adapter', 1);
        $this->product($admin, 'CCC-3', 'Mid punjac', 20);

        $byName = $this->actingAs($admin)->get('/admin/stock-movements?q=adapter')->assertOk();
        self::assertSame(['BBB-2'], $byName->viewData('products')->pluck('sku')->all());

        $bySku = $this->actingAs($admin)->get('/admin/stock-movements?q=CCC')->assertOk();
        self::assertSame(['CCC-3'], $bySku->viewData('products')->pluck('sku')->all());

        $low = $this->actingAs($admin)->get('/admin/stock-movements?level=low')->assertOk();
        self::assertSame(['BBB-2'], $low->viewData('products')->pluck('sku')->all());

        $default = $this->actingAs($admin)->get('/admin/stock-movements')->assertOk();
        self::assertSame(['BBB-2', 'CCC-3', 'AAA-1'], $default->viewData('products')->pluck('sku')->all());

        $nameDesc = $this->actingAs($admin)->get('/admin/stock-movements?sort=name&dir=desc')->assertOk();
        self::assertSame(['AAA-1', 'CCC-3', 'BBB-2'], $nameDesc->viewData('products')->pluck('sku')->all());

        // Nepoznato polje sortiranja se ignorise, bez SQL greske.
        $this->actingAs($admin)->get('/admin/stock-movements?sort=password_hash;drop')->assertOk();
    }

    public function test_stock_list_requires_stock_view_permission(): void
    {
        $standard = $this->user('standard', 'user', 1);

        $this->actingAs($standard)->get('/admin/stock-movements')->assertForbidden();
    }

    private function user(string $name, string $roleSlug, ?int $groupId = null): User
    {
        return User::query()->create([
            'role_id' => Role::query()->where('slug', $roleSlug)->valueOrFail('id'),
            'user_group_id' => $groupId,
            'username' => $name,
            'email' => $name.'@example.test',
            'password_hash' => Hash::make('Secret123!'),
            'status' => 'active',
        ]);
    }

    private function product(User $creator, string $sku, string $name, int $stock): Product
    {
        $product = Product::query()->create([
            'sku' => $sku,
            'name' => $name,
            'slug' => strtolower($sku),
            'price_amount' => 100,
            'price_currency' => 'RSD',
            'description' => 'Opis',
            'stock_quantity' => $stock,
            'status' => 'active',
            'created_by' => $creator->id,
        ]);
        DB::table('products')->where('id', $product->id)->update(['low_stock_threshold' => 5]);

        return $product;
    }
}
