<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Support\StatusTone;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * ADM-01: every dashboard number opens a list filtered by the condition it was counted with.
 * ADM-07: "Fokus danas" for the Administrator sits above the KPI cards and the chart.
 * Author: Ald1n <https://ald1n.com>
 */
final class DashboardLinksFocusD1Test extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
    }

    public function test_order_cards_count_exactly_what_their_filtered_list_shows(): void
    {
        $admin = $this->person('admin');
        $other = $this->person('admin', 'other');
        $this->order($admin, 'new');
        $this->order($admin, 'new');
        $this->order($admin, 'processing'); // legacy status: the list shows it as Nova
        $this->order($admin, 'confirmed');
        $this->order($admin, 'confirmed', ['completed_at' => now()]); // delivered, not "in progress"
        $this->order($admin, 'shipped');
        $this->order($admin, 'shipped', ['completed_at' => now()]);
        $this->order($admin, 'cancelled');
        $this->order($other, 'new'); // another administrator's order

        $response = $this->actingAs($admin)->get('/')->assertOk();
        $stats = $response->viewData('orderStats');
        self::assertSame(['new' => 3, 'confirmed' => 1, 'shipped' => 1], ['new' => $stats['new'], 'confirmed' => $stats['confirmed'], 'shipped' => $stats['shipped']]);

        foreach (['new', 'confirmed', 'shipped'] as $status) {
            $list = $this->actingAs($admin)->get(route('admin.orders.index', ['status' => $status]))->assertOk();
            self::assertSame($stats[$status], $this->adminListTotal($list), 'list for status '.$status);
        }
        $dash = $this->dashboard((string) $response->getContent());
        foreach (['new', 'confirmed'] as $status) {
            self::assertStringContainsString('href="'.e(route('admin.orders.index', ['status' => $status])).'"', $dash, 'card link for '.$status);
        }
    }

    public function test_payments_card_counts_the_rows_of_the_pending_payments_queue(): void
    {
        $admin = $this->person('admin');
        $other = $this->person('admin', 'other');
        $mine = $this->order($admin, 'new');
        $foreign = $this->order($other, 'new');
        $this->payment($mine, 'D1-P-1', 'submitted');
        $this->payment($mine, 'D1-P-2', 'submitted');
        $this->payment($mine, 'D1-P-3', 'rejected');
        $this->payment($foreign, 'D1-P-4', 'submitted');

        $response = $this->actingAs($admin)->get('/')->assertOk();
        $dash = $this->dashboard((string) $response->getContent());
        self::assertSame('2', $this->priorityCount($dash, 'Uplate čekaju potvrdu'));
        self::assertStringContainsString('href="'.e(route('admin.payments.pending')).'"', $dash);
        $queue = $this->actingAs($admin)->get(route('admin.payments.pending'))->assertOk();
        self::assertSame(2, $queue->viewData('payments')->total());
    }

    public function test_confirmed_unshipped_item_counts_the_rows_of_its_filtered_list(): void
    {
        $admin = $this->person('admin');
        $old = $this->order($admin, 'confirmed');
        DB::table('orders')->where('id', $old->id)->update(['updated_at' => now()->subDays(5)]);
        $accepted = $this->order($admin, 'confirmed'); // accepted long ago, touched today: accepted_at wins
        DB::table('orders')->where('id', $accepted->id)->update(['accepted_at' => now()->subDays(6)]);
        $delivered = $this->order($admin, 'confirmed', ['completed_at' => now()]);
        DB::table('orders')->where('id', $delivered->id)->update(['updated_at' => now()->subDays(5)]);
        $this->order($admin, 'confirmed'); // fresh

        $dash = $this->dashboard((string) $this->actingAs($admin)->get('/')->assertOk()->getContent());
        self::assertSame('2', $this->priorityCount($dash, 'Potvrđene, a neposlate'));
        self::assertStringContainsString('href="'.e(route('admin.orders.index', ['attention' => 'confirmed_late'])).'"', $dash);

        $list = $this->actingAs($admin)->get(route('admin.orders.index', ['attention' => 'confirmed_late']))->assertOk();
        self::assertSame(2, $this->adminListTotal($list));
        $list->assertSee('Operativni filter');
        $list->assertSee('Potvrđene, a neposlate');
    }

    public function test_low_stock_item_counts_the_active_products_its_catalog_filter_shows(): void
    {
        $admin = $this->person('superadmin');
        $this->product($admin, 'LowStockAlpha', 'active', 2, 5);
        $this->product($admin, 'LowStockOutBeta', 'active', 0, 5);
        $this->product($admin, 'LowStockDraftGamma', 'draft', 1, 5);
        $this->product($admin, 'LowStockPlentyDelta', 'active', 50, 5);

        $dash = $this->dashboard((string) $this->actingAs($admin)->get('/')->assertOk()->getContent());
        self::assertSame('1', $this->priorityCount($dash, 'Nisko stanje lagera'));
        $href = route('catalog.index', ['stock' => 'low', 'status' => 'active']);
        self::assertStringContainsString('href="'.e($href).'"', $dash);

        $this->actingAs($admin)->get($href)->assertOk()
            ->assertSee('LowStockAlpha')
            ->assertDontSee('LowStockOutBeta')
            ->assertDontSee('LowStockDraftGamma')
            ->assertDontSee('LowStockPlentyDelta');
    }

    public function test_focus_today_is_above_the_cards_and_the_chart_for_the_administrator(): void
    {
        $admin = $this->person('admin');
        $this->order($admin, 'new');

        $dash = $this->dashboard((string) $this->actingAs($admin)->get('/')->assertOk()->getContent());
        $focus = strpos($dash, 'id="d1-priority-heading"');
        $cards = strpos($dash, 'aria-label="Glavni pokazatelji"');
        $chart = strpos($dash, 'id="dash-trend-title"');
        self::assertNotFalse($focus);
        self::assertNotFalse($cards);
        self::assertNotFalse($chart);
        self::assertLessThan($cards, $focus);
        self::assertLessThan($chart, $focus);
        self::assertSame(1, substr_count($dash, 'id="d1-priority-heading"'));
        self::assertStringContainsString('class="a1-card a1-strip"', $dash);
        self::assertStringNotContainsString('a1-card a1-lg-4', $dash, 'the side column with the priorities is gone');
        // The chart now has the row to itself instead of 8 of 12 columns.
        self::assertStringNotContainsString('a1-card a1-lg-8', $dash);
    }

    public function test_own_orders_list_applies_the_card_status_and_ignores_unknown_values(): void
    {
        $buyer = $this->person('user');
        $this->order($buyer, 'new');
        $this->order($buyer, 'processing');
        $this->order($buyer, 'confirmed');

        $new = $this->actingAs($buyer)->get(route('orders.index', ['status' => 'new']))->assertOk();
        self::assertSame(2, $new->viewData('orders')->total());
        $new->assertSee('data-orders-status-filter="new"', false);
        $confirmed = $this->actingAs($buyer)->get(route('orders.index', ['status' => 'confirmed']))->assertOk();
        self::assertSame(1, $confirmed->viewData('orders')->total());

        $unknown = $this->actingAs($buyer)->get(route('orders.index', ['status' => 'bogus']))->assertOk();
        self::assertSame(3, $unknown->viewData('orders')->total());
        $unknown->assertDontSee('data-orders-status-filter', false);
    }

    public function test_dashboard_status_tones_follow_the_shared_map(): void
    {
        self::assertSame('warning', StatusTone::tone('expired'));
        self::assertSame('info', StatusTone::tone('shipped'));

        $view = (string) file_get_contents(resource_path('views/dashboard/index.blade.php'));
        self::assertStringContainsString('\App\Support\StatusTone::MAP', $view);
        self::assertStringNotContainsString("'cancelled','rejected','void','expired','overdue'", $view);
    }

    /** @param array<string,mixed> $extra */
    private function order(User $owner, string $status, array $extra = []): Order
    {
        $order = Order::query()->create([
            'source_system' => 'laravel', 'order_number' => 'D1-'.(++$this->sequence).'-'.$owner->id,
            'user_id' => $owner->id, 'supplier_user_id' => $owner->id, 'status' => 'new',
            'shipping_full_name' => 'Synthetic Customer', 'shipping_address' => 'Test street 1',
            'shipping_city' => 'Test', 'shipping_postal_code' => '11000', 'shipping_phone' => '0600000000',
            'subtotal_rsd' => 1000, 'paid_total_rsd' => 0,
        ]);
        DB::table('orders')->where('id', $order->id)->update(['status' => $status] + $extra);

        return $order;
    }

    private function payment(Order $order, string $number, string $status): OrderPayment
    {
        return OrderPayment::query()->create([
            'order_id' => $order->id, 'payment_number' => $number, 'entry_type' => 'payment',
            'status' => $status, 'amount_rsd' => 500, 'payment_method' => 'bank_transfer',
            'paid_at' => now(), 'submitted_by' => $order->user_id,
        ]);
    }

    private function product(User $actor, string $name, string $status, int $stock, int $threshold): Product
    {
        $id = ++$this->sequence;

        return Product::query()->create([
            'sku' => 'D1-'.$id, 'slug' => 'd1-'.$id, 'name' => $name, 'price_amount' => 149, 'price_currency' => 'EUR',
            'stock_quantity' => $stock, 'low_stock_threshold' => $threshold, 'description' => 'Synthetic product description.',
            'status' => $status, 'created_by' => $actor->id,
        ]);
    }

    /** The admin list answers with a rendered string, so its total is read from the "N porudžbina" counter. */
    private function adminListTotal(\Illuminate\Testing\TestResponse $response): int
    {
        self::assertSame(1, preg_match('/<span class="a1-ol-count">(\d+) porud/u', (string) $response->getContent(), $m));

        return (int) $m[1];
    }

    private function priorityCount(string $dash, string $title): ?string
    {
        return preg_match('/a1-item__title">'.preg_quote($title, '/').'<\/span>.*?a1-item__count">(\d+)</s', $dash, $m) === 1 ? $m[1] : null;
    }

    /** The dashboard root only, without the application shell. */
    private function dashboard(string $html): string
    {
        $start = strpos($html, 'class="a1-dash"');
        self::assertNotFalse($start, 'dashboard root missing');
        $end = strpos($html, '</main>', $start);

        return substr($html, $start, ($end === false ? strlen($html) : $end) - $start);
    }

    private function person(string $role, string $suffix = ''): User
    {
        return User::query()->create([
            'role_id' => Role::query()->where('slug', $role)->valueOrFail('id'),
            'user_group_id' => $role === 'user' ? 1 : null,
            'username' => 'd1-'.$role.$suffix, 'email' => 'd1-'.$role.$suffix.'@example.test',
            'password_hash' => Hash::make('TestOnlyD11214!'), 'status' => 'active',
        ]);
    }
}
