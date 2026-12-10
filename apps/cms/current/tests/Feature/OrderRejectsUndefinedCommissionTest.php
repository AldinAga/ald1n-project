<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\OrderService;
use App\Services\SettingsService;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Owner decision 2026-12-10: no defined commission (no manual amount, no rate to convert 10%) is rejected, never stored as 0.00. */
final class OrderRejectsUndefinedCommissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
    }

    private function user(string $username, string $role): User
    {
        return User::query()->create([
            'role_id' => Role::query()->where('slug', $role)->valueOrFail('id'),
            'user_group_id' => $role === 'user' ? 1 : null,
            'username' => $username, 'email' => $username.'@example.test', 'first_name' => ucfirst($username),
            'password_hash' => Hash::make('Secret123!'), 'status' => 'active',
        ]);
    }

    private function product(string $currency, ?float $manual, int $adminId): Product
    {
        return Product::query()->create([
            'sku' => 'UC-'.$currency.($manual ?? 'a'), 'name' => 'UC', 'slug' => 'uc-'.strtolower($currency).($manual ?? 'a'),
            'price_amount' => 12000, 'price_currency' => $currency, 'manual_commission_eur' => $manual,
            'description' => 'Test artikal.', 'stock_quantity' => 20, 'status' => 'active', 'created_by' => $adminId,
        ]);
    }

    public function test_rsd_product_without_manual_amount_and_without_rate_is_rejected_in_serbian(): void
    {
        $admin = $this->user('adm-uc', 'admin');
        $product = $this->product('RSD', null, $admin->id);

        try {
            app(OrderService::class)->itemSnapshot($product, 1, null);
            self::fail('Provizija bez definisane stope/iznosa mora biti odbijena.');
        } catch (ValidationException $e) {
            self::assertStringContainsString('provizij', mb_strtolower((string) $e->errors()['items'][0]));
        }
    }

    public function test_order_is_not_created_when_commission_is_undefined(): void
    {
        $sub = $this->user('sub-uc', 'user');
        $admin = $this->user('adm-uc2', 'admin');
        self::assertNull(app(SettingsService::class)->eurRsdRate());
        $product = $this->product('RSD', null, $admin->id);

        $this->actingAs($sub)->post('/orders', [
            'idempotency_key' => 'uc-1', 'supplier_user_id' => $admin->id,
            'shipping_full_name' => 'Test Kupac', 'shipping_address' => 'Test adresa 1', 'shipping_city' => 'Beograd',
            'shipping_postal_code' => '11000', 'shipping_phone' => '060123456', 'payment_method' => 'cash_on_delivery',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertSessionHasErrors('items');

        self::assertSame(0, Order::query()->count());
        self::assertSame(20, (int) $product->fresh()->stock_quantity);
    }

    public function test_api_returns_422_with_items_error_when_commission_is_undefined(): void
    {
        $sub = $this->user('sub-uc-api', 'user');
        $admin = $this->user('adm-uc-api', 'admin');
        $product = $this->product('RSD', null, $admin->id);

        $this->actingAs($sub, 'sanctum')->postJson('/api/v1/orders', [
            'idempotency_key' => 'uc-api-1', 'supplier_user_id' => $admin->id,
            'shipping_full_name' => 'Test Kupac', 'shipping_address' => 'Test adresa 1', 'shipping_city' => 'Beograd',
            'shipping_postal_code' => '11000', 'shipping_phone' => '060123456', 'payment_method' => 'cash_on_delivery',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors('items');

        self::assertSame(0, Order::query()->count());
    }

    public function test_valid_definitions_still_work(): void
    {
        $admin = $this->user('adm-uc3', 'admin');
        $service = app(OrderService::class);

        $auto = $service->itemSnapshot($this->product('EUR', null, $admin->id), 1, 120.0);
        self::assertSame(1200.0, (float) $auto['commission_unit_eur_snapshot']);
        self::assertSame('automatic', $auto['commission_source_snapshot']);

        $manualNoRate = $service->itemSnapshot($this->product('RSD', 20.0, $admin->id), 1, null);
        self::assertSame(20.0, (float) $manualNoRate['commission_unit_eur_snapshot']);
        self::assertSame('manual', $manualNoRate['commission_source_snapshot']);

        $autoRate = $service->itemSnapshot($this->product('RSD', null, $admin->id), 1, 120.0);
        self::assertSame(10.0, (float) $autoRate['commission_unit_eur_snapshot']);
    }
}
