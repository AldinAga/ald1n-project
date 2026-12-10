<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Product;
use App\Models\Role;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\OrderService;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Odluka vlasnika 10.12.2026: rezervacija javne porudĹľbine istiÄŤe posle 24 h bez uplate i potvrde. */
final class PublicReservationExpiryTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;
    private Product $product;
    private User $buyer;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->seed(CoreAccessSeeder::class);
        app(\App\Services\SettingsService::class)->putMany(['eur_rsd_rate' => '117.000000'], null); // provizija bez definisanog iznosa/kursa se odbija (2026-12-10)
        $this->operator = $this->user('operator', 'superadmin');
        $this->buyer = $this->user('buyer', 'user');
        $this->product = Product::query()->create([
            'sku' => 'EXP-STOCK', 'name' => 'Expiry stock', 'slug' => 'exp-stock',
            'price_amount' => 1000, 'price_currency' => 'RSD', 'description' => 'Expiry fixture',
            'stock_quantity' => 50, 'status' => 'active', 'created_by' => $this->operator->id,
        ]);
    }

    public function test_unpaid_public_order_past_24_hours_is_cancelled_and_stock_returns_exactly_once(): void
    {
        $order = $this->reserved('public_retail', 25);
        self::assertSame(48, $this->product->fresh()->stock_quantity);

        $this->artisan('app:expire-public-reservations')->assertSuccessful();

        $fresh = $order->fresh();
        self::assertSame('cancelled', $fresh->status);
        self::assertSame('returned', $fresh->inventory_state);
        self::assertSame(50, $this->product->fresh()->stock_quantity);
        self::assertSame(1, StockMovement::query()->where('order_id', $order->id)->where('movement_type', 'cancelled_order')->count());
        $history = DB::table('order_status_history')->where('order_id', $order->id)->where('new_status', 'cancelled')->first();
        self::assertNotNull($history);
        self::assertStringContainsString('24 h', (string) $history->note);
        self::assertNotNull($fresh->cancelled_at);

        // Ponovni prolaz ne vraÄ‡a lager ni drugi put.
        $this->artisan('app:expire-public-reservations')->assertSuccessful();
        self::assertSame(50, $this->product->fresh()->stock_quantity);
        self::assertSame(1, StockMovement::query()->where('order_id', $order->id)->where('movement_type', 'cancelled_order')->count());
        self::assertSame(1, DB::table('order_status_history')->where('order_id', $order->id)->where('new_status', 'cancelled')->count());
    }

    public function test_order_younger_than_24_hours_keeps_its_reservation(): void
    {
        $order = $this->reserved('public_retail', 23);

        $this->artisan('app:expire-public-reservations')->assertSuccessful();

        self::assertSame('new', $order->fresh()->status);
        self::assertSame('reserved', $order->fresh()->inventory_state);
        self::assertSame(48, $this->product->fresh()->stock_quantity);
    }

    public function test_ttl_comes_from_config(): void
    {
        config()->set('public_storefront.reservation_ttl_hours', 48);
        $order = $this->reserved('public_retail', 30);

        $this->artisan('app:expire-public-reservations')->assertSuccessful();
        self::assertSame('new', $order->fresh()->status);

        config()->set('public_storefront.reservation_ttl_hours', 12);
        $this->artisan('app:expire-public-reservations')->assertSuccessful();
        self::assertSame('cancelled', $order->fresh()->status);
        self::assertSame(50, $this->product->fresh()->stock_quantity);
    }

    public function test_internal_order_is_never_expired(): void
    {
        $order = $this->reserved('order', 72);

        $this->artisan('app:expire-public-reservations')->assertSuccessful();

        self::assertSame('new', $order->fresh()->status);
        self::assertSame('reserved', $order->fresh()->inventory_state);
        self::assertSame(48, $this->product->fresh()->stock_quantity);
    }

    public function test_paid_confirmed_delivered_or_payment_bearing_orders_are_not_touched(): void
    {
        $paid = $this->reserved('public_retail', 30);
        $paid->forceFill(['payment_state' => 'paid', 'paid_total_rsd' => 2000])->save();

        $confirmed = $this->reserved('public_retail', 30);
        $confirmed->forceFill(['status' => 'confirmed'])->save();

        $delivered = $this->reserved('public_retail', 30);
        $delivered->forceFill(['completed_at' => now()])->save();

        $submitted = $this->reserved('public_retail', 30);
        OrderPayment::query()->create([
            'order_id' => $submitted->id, 'payment_number' => 'EXP-PAY-1', 'entry_type' => 'payment',
            'status' => 'pending', 'amount_rsd' => 500, 'payment_method' => 'bank_transfer',
            'paid_at' => now(), 'reference' => 'EXP', 'submitted_by' => $this->operator->id,
        ]);

        $stockBefore = $this->product->fresh()->stock_quantity;
        $this->artisan('app:expire-public-reservations')->assertSuccessful();

        foreach ([$paid, $confirmed, $delivered, $submitted] as $order) {
            self::assertNotSame('cancelled', $order->fresh()->status);
            self::assertSame('reserved', $order->fresh()->inventory_state);
        }
        self::assertSame($stockBefore, $this->product->fresh()->stock_quantity);
        self::assertSame(0, StockMovement::query()->where('movement_type', 'cancelled_order')->count());
    }

    public function test_command_is_scheduled_hourly(): void
    {
        Artisan::call('schedule:list');

        self::assertMatchesRegularExpression('/25\s+\*\s+\*\s+\*\s+\*\s+php artisan app:expire-public-reservations/', Artisan::output());
    }

    private function reserved(string $channel, int $hoursOld): Order
    {
        $order = app(OrderService::class)->create($this->buyer, [
            'supplier_user_id' => $this->operator->id,
            'shipping_full_name' => 'Expiry Buyer', 'shipping_address' => 'Address 1',
            'shipping_city' => 'Beograd', 'shipping_postal_code' => '11000', 'shipping_phone' => '060123456',
            'payment_method' => 'cash_on_delivery', 'items' => [['product_id' => $this->product->id, 'quantity' => 2]],
        ], 'exp-'.bin2hex(random_bytes(6)));
        self::assertSame('reserved', $order->inventory_state);
        $order->forceFill([
            'sales_channel' => $channel,
            'inventory_reserved_at' => now()->subHours($hoursOld),
        ])->save();

        return $order->fresh();
    }

    private function user(string $name, string $role): User
    {
        return User::query()->create([
            'role_id' => Role::query()->where('slug', $role)->valueOrFail('id'),
            'user_group_id' => $role === 'user' ? 1 : null,
            'username' => 'exp-'.$name, 'email' => 'exp-'.$name.'@example.test',
            'password_hash' => Hash::make('Secret123!'), 'status' => 'active',
        ]);
    }
}
