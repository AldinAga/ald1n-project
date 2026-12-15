<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderAssignment;
use App\Models\OrderCommission;
use App\Models\OrderInternalNote;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class OperationalOrdersCommissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        app(\App\Services\SettingsService::class)->putMany(['eur_rsd_rate' => '117.000000'], null); // provizija bez definisanog iznosa/kursa se odbija (2026-12-10)
    }

    public function test_commission_can_be_approved_paid_audited_and_seen_by_owner(): void
    {
        $customer = $this->user('commission-owner', 'user');
        $admin = $this->user('commission-admin', 'admin');
        $product = $this->product($admin, 'COMM-ITEM', 10);
        $order = $this->createOrder($customer, $admin, $product, 'commission-flow-1');
        $commission = OrderCommission::query()->where('order_id', $order->id)->sole();

        $this->actingAs($customer)
            ->get('/commissions')
            ->assertOk()
            ->assertSee('Moje provizije')
            ->assertSee('Podrazumevana provizija je 10% vrednosti artikla po komadu.')
            ->assertDontSee('maksimum');

        // isporuka potvrđena -> provizija sama postaje "Za isplatu" (nema ručnog odobravanja)
        $order->forceFill(['completed_at' => now()])->save();
        app(\App\Services\OrderFinancialStateService::class)->project($order);
        self::assertSame('approved', $commission->fresh()->status);

        // isplatu radi samo SuperAdministrator (odluka vlasnika 16.11.2026)
        $this->actingAs($admin)->patch('/admin/commissions/'.$commission->id.'/status', ['status' => 'paid', 'payment_method' => 'cash'])->assertForbidden();
        $super = $this->user('commission-super', 'superadmin');
        $this->actingAs($super)->patch('/admin/commissions/'.$commission->id.'/status', [
            'status' => 'paid',
            'payment_method' => 'bank_transfer',
            'payment_reference' => 'NALOG-2026-001',
            'note' => 'Isplaćeno korisniku.',
        ])->assertRedirect();

        $commission->refresh();
        self::assertSame('paid', $commission->status);
        self::assertSame('bank_transfer', $commission->payment_method);
        self::assertSame('NALOG-2026-001', $commission->payment_reference);
        self::assertNotNull($commission->approved_at);
        self::assertNotNull($commission->paid_at);
        self::assertSame(2, DB::table('commission_status_history')->where('commission_id', $commission->id)->count());
        self::assertGreaterThanOrEqual(3, $customer->notifications()->count());

        $this->actingAs($customer)
            ->get('/commissions?status=paid')
            ->assertOk()
            ->assertSee('Isplaćena')
            ->assertSee('NALOG-2026-001');
    }

    public function test_internal_notes_are_private_and_superadmin_can_reassign_order(): void
    {
        $customer = $this->user('operations-owner', 'user');
        $firstAdmin = $this->user('operations-admin-a', 'admin');
        $secondAdmin = $this->user('operations-admin-b', 'admin');
        $superAdmin = $this->user('operations-super', 'superadmin');
        $product = $this->product($firstAdmin, 'OPS-ITEM', 10);
        $order = $this->createOrder($customer, $firstAdmin, $product, 'operations-flow-1');

        $this->actingAs($firstAdmin)
            ->post('/admin/orders/'.$order->id.'/internal-notes', ['note' => 'Interna nabavna napomena.'])
            ->assertRedirect();
        self::assertSame(1, OrderInternalNote::query()->where('order_id', $order->id)->count());

        // Potvrda ujedno preuzima porudžbinu na ime potvrđivača (nema više odvojenog koraka "Preuzmi").
        $this->actingAs($firstAdmin)
            ->post('/admin/orders/'.$order->id.'/confirm', ['order_version_token' => app(\App\Services\OrderVersionService::class)->token($order->fresh())])
            ->assertRedirect();
        $order->refresh();
        self::assertSame('confirmed', $order->status);
        self::assertSame($firstAdmin->id, $order->accepted_by);
        self::assertNotNull($order->accepted_at);

        $this->actingAs($customer)
            ->get('/orders/'.$order->id)
            ->assertOk()
            ->assertDontSee('Interna nabavna napomena.');

        $this->actingAs($firstAdmin)
            ->patch('/admin/orders/'.$order->id.'/reassign', [
                'supplier_user_id' => $secondAdmin->id,
                'reason' => 'Administrator je odsutan.',
            ])->assertForbidden();

        $this->actingAs($superAdmin)
            ->patch('/admin/orders/'.$order->id.'/reassign', [
                'supplier_user_id' => $secondAdmin->id,
                'reason' => 'Administrator je odsutan.',
            ])->assertRedirect();

        $order->refresh();
        self::assertSame($secondAdmin->id, $order->supplier_user_id);
        self::assertNull($order->accepted_by);
        self::assertNull($order->accepted_at);
        self::assertSame(1, OrderAssignment::query()->where('order_id', $order->id)->count());

        $this->actingAs($firstAdmin)->get('/admin/orders/'.$order->id)->assertNotFound();
        $this->actingAs($secondAdmin)->get('/admin/orders/'.$order->id)->assertOk();
        self::assertGreaterThan(0, $secondAdmin->notifications()->count());
    }

    public function test_bulk_payment_creates_single_audited_batch(): void
    {
        $admin = $this->user('batch-admin', 'admin');
        $first = $this->user('batch-owner-a', 'user');
        $second = $this->user('batch-owner-b', 'user');
        $product = $this->product($admin, 'BATCH-ITEM', 10);
        $firstOrder = $this->createOrder($first, $admin, $product, 'batch-flow-a');
        $secondOrder = $this->createOrder($second, $admin, $product, 'batch-flow-b');
        $commissions = OrderCommission::query()->whereIn('order_id', [$firstOrder->id, $secondOrder->id])->orderBy('id')->get();
        foreach ([$firstOrder, $secondOrder] as $delivered) {
            $delivered->forceFill(['completed_at' => now()])->save();
            app(\App\Services\OrderFinancialStateService::class)->project($delivered);
        }

        $super = $this->user('batch-super', 'superadmin');
        $this->actingAs($super)->post('/admin/commissions/bulk-pay', [
            'commission_ids' => $commissions->pluck('id')->all(),
            'payment_method' => 'cash',
            'payment_reference' => 'BLAGAJNA-44',
            'note' => 'Grupna isplata.',
        ])->assertRedirect();

        self::assertSame(1, DB::table('commission_payment_batches')->count());
        self::assertSame(2, OrderCommission::query()->where('status', 'paid')->count());
        self::assertSame(2, OrderCommission::query()->whereNotNull('payment_batch_id')->count());
    }

    public function test_commission_action_uses_native_dialog_without_table_scroll(): void
    {
        $admin = $this->user('modal-admin', 'admin');
        $customer = $this->user('modal-owner', 'user');
        $product = $this->product($admin, 'MODAL-ITEM', 10);
        $this->createOrder($customer, $admin, $product, 'commission-modal-flow');

        $this->actingAs($admin)
            ->get('/admin/commissions')
            ->assertOk()
            ->assertSee('a1-tablewrap', false)
            ->assertSee('class="a1-dialog" id="process-', false)
            ->assertSee('data-process-open', false)
            ->assertSee('data-dialog-close', false);
    }

    public function test_commission_process_dialog_can_be_opened_and_closed_and_returns_focus(): void
    {
        $admin = $this->user('dialog-admin', 'admin');
        $customer = $this->user('dialog-owner', 'user');
        $product = $this->product($admin, 'DIALOG-ITEM', 10);
        $this->createOrder($customer, $admin, $product, 'commission-dialog-flow');

        $html = $this->actingAs($admin)->get('/admin/commissions')->assertOk()->getContent();

        // Svako dugme "Obradi" ima dijalog sa istim id-jem i dugmetom za zatvaranje.
        self::assertSame(1, preg_match_all('/data-process-open="(process-\d+)"/', $html, $opens));
        foreach ($opens[1] as $id) {
            self::assertStringContainsString('<dialog class="a1-dialog" id="'.$id.'"', $html);
        }
        self::assertStringContainsString('data-dialog-close', $html);
        // Skripta otvara (showModal), zatvara (close), vraća fokus i ne briše upisano bez potvrde.
        self::assertStringContainsString('dialog.showModal()', $html);
        self::assertStringContainsString("button.closest('dialog')?.close()", $html);
        self::assertStringContainsString('dialog._opener?.focus?.()', $html);
        self::assertStringContainsString("window.a1Confirm('Odbaciti uneto u formu?')", $html);
        self::assertStringNotContainsString('window.confirm(', $html);
        // Izaberi sve je vidljiva kontrola van zaglavlja tabele (zaglavlje je skriveno na uskim ekranima).
        self::assertStringNotContainsString('<thead><tr><th scope="col" class="a1-table__select"><label', $html);
    }

    // ALD1N_ORDER_WORKSPACE_V2_BUYER_FIRST_WEB
    public function test_admin_order_contact_card_is_first_and_uses_shipping_recipient_snapshot(): void
    {
        $customer = $this->user('buyer-first-creator', 'user');
        $admin = $this->user('buyer-first-admin', 'admin');
        $product = $this->product($admin, 'BUYER-FIRST-ITEM', 10);
        $order = $this->createOrder($customer, $admin, $product, 'buyer-first-web-order');

        $order->forceFill([
            'shipping_full_name' => 'Krajnji Primalac',
            'shipping_phone' => '+381 60 123 4567',
            'shipping_address' => 'Ulica provere 12',
            'shipping_postal_code' => '11000',
            'shipping_city' => 'Beograd',
            'customer_note' => 'Pozvati pre isporuke.',
        ])->save();

        $html = $this->actingAs($admin)
            ->get('/admin/orders/'.$order->id)
            ->assertOk()
            ->getContent();

        self::assertSame(1, substr_count($html, 'id="order-workspace-customer"'));
        self::assertStringContainsString('data-buyer-first-layout="1"', $html);
        $buyerPos = strpos($html, 'id="order-workspace-customer"');
        $commandPos = strpos($html, 'id="order-workspace-command"');
        $itemsPos = strpos($html, 'id="order-workspace-items"');
        self::assertNotFalse($buyerPos);
        self::assertNotFalse($commandPos);
        self::assertNotFalse($itemsPos);
        self::assertLessThan($commandPos, $buyerPos);
        self::assertLessThan($itemsPos, $buyerPos);

        $buyerEnd = strpos($html, '</section>', $buyerPos);
        self::assertNotFalse($buyerEnd);
        $buyerCard = substr($html, $buyerPos, $buyerEnd - $buyerPos);
        self::assertStringContainsString('Krajnji kupac', $buyerCard);
        self::assertStringContainsString('Krajnji Primalac', $buyerCard);
        self::assertStringContainsString('Ulica provere 12', $buyerCard);
        self::assertStringContainsString('11000', $buyerCard);
        self::assertStringContainsString('Beograd', $buyerCard);
        self::assertStringContainsString('Pozvati pre isporuke.', $buyerCard);
        self::assertStringContainsString('href="tel:+381601234567"', $buyerCard);
        self::assertStringNotContainsString('buyer-first-creator@example.test', $buyerCard);
        self::assertStringNotContainsString('Odgovorno lice', $buyerCard);
    }

    public function test_admin_order_missing_buyer_phone_keeps_readable_value_without_dial_link(): void
    {
        $customer = $this->user('buyer-no-phone-creator', 'user');
        $admin = $this->user('buyer-no-phone-admin', 'admin');
        $product = $this->product($admin, 'BUYER-NO-PHONE', 10);
        $order = $this->createOrder($customer, $admin, $product, 'buyer-no-phone-web');
        $order->forceFill(['shipping_phone' => '—'])->save();

        $html = $this->actingAs($admin)
            ->get('/admin/orders/'.$order->id)
            ->assertOk()
            ->getContent();
        $buyerPos = strpos($html, 'id="order-workspace-customer"');
        self::assertNotFalse($buyerPos);
        $buyerEnd = strpos($html, '</section>', $buyerPos);
        self::assertNotFalse($buyerEnd);
        $buyerCard = substr($html, $buyerPos, $buyerEnd - $buyerPos);
        self::assertStringContainsString('Telefon', $buyerCard);
        self::assertStringNotContainsString('href="tel:', $buyerCard);
    }

    public function test_admin_order_buyer_panel_stacks_first_on_small_web_screens(): void
    {
        // G7: the order page is a1-od-* now; the old ui-v2 grid-template-areas / .order-buyer-call rules are gone with that file.
        $css = file_get_contents(public_path('assets/css/ald1n-admin.css'));
        self::assertNotFalse($css);
        $html = (string) file_get_contents(resource_path('views/admin/orders/show.blade.php'));
        self::assertStringContainsString('class="a1-card a1-od-anchor" id="order-workspace-customer"', $html);
        self::assertStringContainsString('href="tel:{{ $buyerPhoneDial }}" aria-label="Pozovi primaoca porudžbine', $html);
        // Buyer first on a small screen: the single-column flow follows source order, so the buyer card precedes the command card.
        self::assertLessThan(
            strpos($html, 'id="order-workspace-command"'),
            strpos($html, 'id="order-workspace-customer"'),
        );
        // The phone link is a 44px target with a visible keyboard focus ring.
        self::assertMatchesRegularExpression('/\.a1-link\{[^}]*min-height:var\(--a1-size-touch-target\)/', $css);
        self::assertStringContainsString('.a1-app :focus-visible{outline:var(--a1-focus-width) solid var(--a1-focus-ring)', $css);
        self::assertMatchesRegularExpression('/--a1-size-touch-target:\s*44px/', (string) file_get_contents(public_path('assets/css/ald1n-tokens.css')));
        self::assertStringContainsString('.a1-od-anchor{scroll-margin-top', $css);
    }

    private function createOrder(User $customer, User $supplier, Product $product, string $key): Order
    {
        $this->actingAs($customer)->post('/orders', [
            'idempotency_key' => $key,
            'supplier_user_id' => $supplier->id,
            'shipping_full_name' => 'Test Kupac',
            'shipping_address' => 'Test adresa 1',
            'shipping_city' => 'Beograd',
            'shipping_postal_code' => '11000',
            'shipping_phone' => '060123456',
            'payment_method' => 'cash_on_delivery',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertRedirect();

        return Order::query()->latest('id')->firstOrFail();
    }

    private function user(string $username, string $role): User
    {
        return User::query()->create([
            'role_id' => Role::query()->where('slug', $role)->valueOrFail('id'),
            'user_group_id' => $role === 'user' ? 1 : null,
            'username' => $username,
            'email' => $username.'@example.test',
            'first_name' => ucfirst(str_replace('-', ' ', $username)),
            'password_hash' => Hash::make('Secret123!'),
            'status' => 'active',
        ]);
    }

    private function product(User $creator, string $sku, int $stock): Product
    {
        return Product::query()->create([
            'sku' => $sku,
            'name' => $sku.' proizvod',
            'slug' => strtolower($sku),
            'price_amount' => 12000,
            'price_currency' => 'RSD',
            'description' => 'Test proizvod za operativni workflow.',
            'stock_quantity' => $stock,
            'status' => 'active',
            'created_by' => $creator->id,
        ]);
    }
}
