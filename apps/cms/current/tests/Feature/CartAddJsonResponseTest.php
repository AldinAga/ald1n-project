<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Cart add keeps the same server rules for fetch (JSON) and for a plain form POST (redirect).
 * Author: Ald1n <https://ald1n.com>
 */
final class CartAddJsonResponseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
    }

    public function test_json_success_returns_message_quantity_and_cart_count(): void
    {
        $buyer = $this->buyer();
        $first = $this->product($buyer, 'F2-JSON-1', 5);
        $second = $this->product($buyer, 'F2-JSON-2', 5);

        $this->actingAs($buyer)->postJson('/cart/items/'.$first->id, ['quantity' => 2])
            ->assertOk()
            ->assertJson(['ok' => true, 'added' => true, 'quantity' => 2, 'cart_count' => 2, 'message' => 'Artikal je dodat u korpu.']);

        // Repeating the same click keeps set/max semantics and the counter stays correct.
        $this->actingAs($buyer)->postJson('/cart/items/'.$first->id, ['quantity' => 2])
            ->assertOk()
            ->assertJson(['ok' => true, 'added' => false, 'quantity' => 2, 'cart_count' => 2]);

        $this->actingAs($buyer)->postJson('/cart/items/'.$second->id, ['quantity' => 1])
            ->assertOk()
            ->assertJson(['cart_count' => 3]);
    }

    public function test_json_stock_errors_are_422_and_do_not_change_the_cart(): void
    {
        $buyer = $this->buyer();
        $product = $this->product($buyer, 'F2-JSON-3', 3);
        $empty = $this->product($buyer, 'F2-JSON-4', 0);

        $this->actingAs($buyer)->postJson('/cart/items/'.$product->id, ['quantity' => 4])
            ->assertStatus(422)
            ->assertJsonPath('errors.quantity.0', 'Tražena količina nije dostupna. Na lageru: 3.');

        $this->actingAs($buyer)->postJson('/cart/items/'.$empty->id, ['quantity' => 1])
            ->assertStatus(422)
            ->assertJsonPath('errors.quantity.0', 'Artikal trenutno nije na lageru.');

        // Nothing was added by the rejected requests.
        $this->actingAs($buyer)->postJson('/cart/items/'.$product->id, ['quantity' => 3])
            ->assertOk()
            ->assertJson(['added' => true, 'cart_count' => 3]);
    }

    public function test_json_request_without_the_orders_create_permission_is_forbidden(): void
    {
        $product = $this->product($this->buyer(), 'F2-JSON-5', 3);

        $this->actingAs($this->person('superadmin'))
            ->postJson('/cart/items/'.$product->id, ['quantity' => 1])
            ->assertForbidden();
    }

    public function test_plain_form_post_still_redirects_with_the_status_flash(): void
    {
        $buyer = $this->buyer();
        $product = $this->product($buyer, 'F2-PLAIN-1', 3);

        $this->actingAs($buyer)->from('/products')->post('/cart/items/'.$product->id, ['quantity' => 1])
            ->assertRedirect('/products')
            ->assertSessionHas('status', 'Artikal je dodat u korpu.');

        $this->actingAs($buyer)->from('/products')->post('/cart/items/'.$product->id, ['quantity' => 9])
            ->assertRedirect('/products')
            ->assertSessionHasErrors('quantity');
    }

    public function test_header_has_the_hook_for_the_cart_counter(): void
    {
        $buyer = $this->buyer();

        $html = (string) $this->actingAs($buyer)->get('/cart')->assertOk()->getContent();
        self::assertStringContainsString('data-cart-header-link', $html);
        self::assertStringContainsString('assets/js/cart-ui.js', $html);
    }

    private function buyer(): User
    {
        return $this->person('user');
    }

    private function person(string $role): User
    {
        static $n = 0;
        $n++;

        return User::query()->create([
            'role_id' => Role::query()->where('slug', $role)->valueOrFail('id'),
            'user_group_id' => $role === 'user' ? 1 : null,
            'username' => 'f2-'.$role.'-'.$n, 'email' => 'f2-'.$role.'-'.$n.'@example.test',
            'password_hash' => Hash::make('TestOnlyF2!'), 'status' => 'active',
        ]);
    }

    private function product(User $creator, string $sku, int $stock): Product
    {
        return Product::query()->create([
            'sku' => $sku, 'slug' => strtolower($sku), 'name' => $sku.' name',
            'price_amount' => 149, 'price_currency' => 'EUR', 'stock_quantity' => $stock,
            'description' => 'Synthetic product description.', 'status' => 'active', 'created_by' => $creator->id,
        ]);
    }
}
