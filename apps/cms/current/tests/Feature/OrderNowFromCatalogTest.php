<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Models\UserGroup;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * "Naruči odmah": link sa artikla na potvrdu porudžbine, bez korpe. Author: Ald1n <https://ald1n.com>
 */
final class OrderNowFromCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        app(\App\Services\SettingsService::class)->putMany(['eur_rsd_rate' => '117.000000'], null);
    }

    public function test_card_and_detail_link_straight_to_the_confirmation_and_one_step_order_succeeds(): void
    {
        $buyer = $this->person('buyer', 1);
        $supplier = $this->person('supplier', null, 'admin');
        $product = $this->product('now-item', 5, $buyer->id);
        $link = route('orders.create', ['product' => $product->id]);

        foreach (['/catalog', '/catalog/'.$product->slug] as $url) {
            $html = (string) $this->actingAs($buyer)->get($url)->assertOk()->getContent();
            self::assertStringContainsString('href="'.e($link).'"', $html);
            self::assertStringContainsString('aria-label="Naruči odmah: NOW-ITEM proizvod"', $html);
        }

        $form = (string) $this->actingAs($buyer)->get($link)->assertOk()->getContent();
        self::assertMatchesRegularExpression('/<option\s+value="'.$product->id.'"\s+selected\s*>/', $form);
        self::assertStringContainsString('value="Ulica 1"', $form);
        self::assertStringContainsString('value="Beograd"', $form);

        $this->actingAs($buyer)->post('/orders', $this->payload($product->id, 2, 'now-key-1', $supplier->id))->assertRedirect();

        $order = Order::query()->firstOrFail();
        self::assertSame($buyer->id, (int) $order->user_id);
        self::assertSame('new', $order->status);
        self::assertSame(3, (int) $product->fresh()->stock_quantity);
    }

    public function test_product_without_stock_has_no_link_and_is_rejected(): void
    {
        $buyer = $this->person('buyer', 1);
        $supplier = $this->person('supplier', null, 'admin');
        $product = $this->product('empty-item', 0, $buyer->id);

        $this->actingAs($buyer)->get('/catalog')->assertOk()->assertDontSee('data-order-now', false);
        $this->actingAs($buyer)->post('/orders', $this->payload($product->id, 1, 'now-key-2', $supplier->id))->assertSessionHasErrors();

        self::assertSame(0, Order::query()->count());
        self::assertSame(0, (int) $product->fresh()->stock_quantity);
    }

    public function test_user_without_orders_create_gets_403_and_no_link(): void
    {
        DB::table('user_groups')->insert([
            'id' => 2, 'name' => 'Bez dozvola', 'slug' => 'bez-dozvola', 'status' => 'active',
            'category_access_mode' => 'all', 'include_uncategorized' => true, 'sort_order' => 20,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('user_group_permissions')->insert([
            'group_id' => 2, 'permission_id' => DB::table('permissions')->where('slug', 'catalog.view')->value('id'), 'created_at' => now(),
        ]);
        $viewer = $this->person('viewer', 2);
        $supplier = $this->person('supplier', null, 'admin');
        $product = $this->product('no-perm-item', 5, $viewer->id);

        $this->actingAs($viewer)->get('/catalog')->assertOk()->assertDontSee('data-order-now', false);
        $this->actingAs($viewer)->get(route('orders.create', ['product' => $product->id]))->assertForbidden();
        $this->actingAs($viewer)->post('/orders', $this->payload($product->id, 1, 'now-key-3', $supplier->id))->assertForbidden();

        self::assertSame(0, Order::query()->count());
    }

    public function test_user_cannot_order_a_product_outside_the_group_scope(): void
    {
        $allowed = Category::query()->create(['name' => 'Dozvoljena', 'slug' => 'dozvoljena', 'status' => 'active']);
        $other = Category::query()->create(['name' => 'Tudja', 'slug' => 'tudja', 'status' => 'active']);
        $group = UserGroup::query()->create([
            'name' => 'Uska grupa', 'slug' => 'uska-grupa', 'status' => 'active',
            'category_access_mode' => 'selected', 'include_uncategorized' => false,
        ]);
        foreach (['catalog.view', 'orders.create'] as $slug) {
            DB::table('user_group_permissions')->insert([
                'group_id' => $group->id, 'permission_id' => DB::table('permissions')->where('slug', $slug)->value('id'), 'created_at' => now(),
            ]);
        }
        DB::table('user_group_categories')->insert(['group_id' => $group->id, 'category_id' => $allowed->id, 'created_at' => now()]);

        $buyer = $this->person('scoped', $group->id);
        $supplier = $this->person('supplier', null, 'admin');
        $foreign = $this->product('foreign-item', 5, $supplier->id);
        $foreign->categories()->attach($other->id);

        $this->actingAs($buyer)->get('/catalog')->assertOk()->assertDontSee($foreign->name);
        $form = (string) $this->actingAs($buyer)->get(route('orders.create', ['product' => $foreign->id]))->assertOk()->getContent();
        self::assertDoesNotMatchRegularExpression('/<option\s+value="'.$foreign->id.'"/', $form);
        $this->actingAs($buyer)->post('/orders', $this->payload($foreign->id, 1, 'now-key-4', $supplier->id))->assertSessionHasErrors('items');

        self::assertSame(0, Order::query()->count());
        self::assertSame(5, (int) $foreign->fresh()->stock_quantity);
    }

    public function test_existing_cart_flow_is_unchanged_by_ordering_now(): void
    {
        $buyer = $this->person('buyer', 1);
        $supplier = $this->person('supplier', null, 'admin');
        $inCart = $this->product('cart-item', 5, $buyer->id);
        $direct = $this->product('direct-item', 5, $buyer->id);

        $this->actingAs($buyer)->post(route('cart.items.store', $inCart), ['quantity' => 2])->assertRedirect();
        $this->actingAs($buyer)->post('/orders', $this->payload($direct->id, 1, 'now-key-5', $supplier->id))->assertRedirect();

        // Narudžba bez cart_checkout ne dira korpu, a korpa i dalje vodi na formu sa svojim stavkama.
        $this->actingAs($buyer)->get('/cart')->assertOk()->assertSee('CART-ITEM proizvod');
        $form = (string) $this->actingAs($buyer)->get('/order/new?from_cart=1')->assertOk()->getContent();
        self::assertStringContainsString('name="cart_checkout" value="1"', $form);
        self::assertMatchesRegularExpression('/<option\s+value="'.$inCart->id.'"\s+selected\s*>/', $form);
        self::assertSame(1, Order::query()->count());
    }

    /** @return array<string,mixed> */
    private function payload(int $productId, int $quantity, string $key, int $supplierId): array
    {
        return [
            'idempotency_key' => $key, 'supplier_user_id' => $supplierId,
            'shipping_full_name' => 'Test Kupac', 'shipping_address' => 'Ulica 1', 'shipping_city' => 'Beograd',
            'shipping_postal_code' => '11000', 'shipping_phone' => '060123456', 'payment_method' => 'cash_on_delivery',
            'items' => [['product_id' => $productId, 'quantity' => $quantity]],
        ];
    }

    private function person(string $name, ?int $groupId, string $role = 'user'): User
    {
        $user = User::query()->create([
            'role_id' => Role::query()->where('slug', $role)->valueOrFail('id'),
            'user_group_id' => $groupId,
            'username' => 'now-'.$name, 'email' => 'now-'.$name.'@example.test',
            'first_name' => ucfirst($name),
            'password_hash' => Hash::make('TestOnlyNow!'), 'status' => 'active',
        ]);
        $user->forceFill(['address' => 'Ulica 1', 'city' => 'Beograd', 'postal_code' => '11000', 'phone' => '060123456'])->save();

        return $user;
    }

    private function product(string $slug, int $stock, int $createdBy): Product
    {
        return Product::query()->create([
            'sku' => strtoupper($slug), 'name' => strtoupper($slug).' proizvod', 'slug' => $slug,
            'price_amount' => 12000, 'price_currency' => 'RSD', 'description' => 'Test proizvod.',
            'stock_quantity' => $stock, 'status' => 'active', 'created_by' => $createdBy,
        ]);
    }
}
