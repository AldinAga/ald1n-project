<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CommissionAdjustment;
use App\Models\Order;
use App\Models\OrderCommission;
use App\Models\OrderPayment;
use App\Models\Product;
use App\Models\ReceivableCase;
use App\Models\Role;
use App\Models\User;
use App\Services\CommissionReversalService;
use App\Services\CommissionWorkflowService;
use App\Services\ManagementReportService;
use App\Services\OrderPaymentService;
use App\Services\OrderWorkflowService;
use App\Services\ReceivablesService;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Odluka vlasnika 01.12.2026: poništena uplata ili ponovo otvorena isporuka posle isplate provizije daje PREDLOG zaduženja
 * (SuperAdmin potvrđuje ili odbija), a otkazana porudžbina sa uplatama prima refundaciju (i samo refundaciju).
 * Porudžbina: 12.000 RSD, provizija 20,00 EUR. Sve ide kroz prave servise (record, void, complete, reopen, cancel).
 */
final class CommissionVoidReopenLedgerTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
    }

    public function test_void_of_the_only_payment_after_payout_proposes_one_exact_debit(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $payment = $this->pay($order, $admin, 12000);
        $batch = $this->payOut($commission, $super);
        $superBefore = $super->notifications()->count();

        $payments = app(OrderPaymentService::class);
        $payments->void($payment, $admin);
        $payments->void($payment->fresh(), $admin);
        // Ponovljen isti događaj mora da prođe kroz obračun i da ne doda ništa (void() se na storniranoj stavci vraća ranije).
        self::assertNull(app(CommissionReversalService::class)->proposeDebitForLostCover(
            Order::query()->findOrFail($order->id), $admin, 'PONOVO', CommissionReversalService::EVENT_PAYMENT_VOID));

        $fresh = $commission->fresh();
        self::assertSame(['paid', '20.00', (int) $batch->id], [$fresh->status, $fresh->total_eur, (int) $fresh->payment_batch_id], 'isplata se ne menja');
        $debit = CommissionAdjustment::query()->sole();
        self::assertSame(['debit', 'proposed', '20.00', 'payment_void'], [$debit->kind, $debit->status, $debit->amount_eur, $debit->source]);
        self::assertStringContainsString((string) $payment->payment_number, $debit->reason);
        self::assertSame('0.00', $fresh->openDebitEur(), 'predlog ne važi dok ga SuperAdmin ne potvrdi');
        self::assertSame(1, AuditLog::query()->where('action', 'commission.debit_proposed')->count());
        self::assertSame($superBefore + 1, $super->notifications()->count());

        app(CommissionReversalService::class)->confirmDebit($debit, $super);
        self::assertSame('20.00', $commission->fresh()->openDebitEur());
    }

    public function test_partial_void_proposes_the_pro_rata_share_and_the_second_void_completes_it_exactly(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $first = $this->pay($order, $admin, 4000);
        $second = $this->pay($order, $admin, 8000);
        $this->payOut($commission, $super);

        app(OrderPaymentService::class)->void($first, $admin); // 4.000 od 12.000 = 1/3 od 20,00 = 6,67

        self::assertSame(['6.67'], CommissionAdjustment::query()->orderBy('id')->pluck('amount_eur')->all());

        app(OrderPaymentService::class)->void($second, $admin); // ukupno 100 %: ostatak do 20,00, bez zaokruživanja preko iznosa

        $rows = CommissionAdjustment::query()->orderBy('id')->get();
        self::assertSame(['6.67', '13.33'], $rows->pluck('amount_eur')->all());
        self::assertSame(['proposed', 'proposed'], $rows->pluck('status')->all());
        self::assertSame(['paid', '20.00'], [$commission->fresh()->status, $commission->fresh()->total_eur]);
    }

    public function test_void_of_an_overpayment_proposes_nothing(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $this->pay($order, $admin, 12000);
        $extra = $this->pay($order, $admin, 3000);
        $this->payOut($commission, $super);

        app(OrderPaymentService::class)->void($extra, $admin);

        self::assertSame('voided', $extra->fresh()->status);
        self::assertSame('12000.00', $order->fresh()->paid_total_rsd);
        self::assertSame(0, CommissionAdjustment::query()->count());
    }

    public function test_void_on_a_delivered_order_still_proposes_the_debit_for_superadmin_to_decide(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $payment = $this->pay($order, $admin, 12000);
        $this->completeOrder($order, $admin);
        $this->payOut($commission, $super);

        app(OrderPaymentService::class)->void($payment, $admin);

        $debit = CommissionAdjustment::query()->sole();
        self::assertSame(['debit', 'proposed', '20.00', 'payment_void'], [$debit->kind, $debit->status, $debit->amount_eur, $debit->source]);
    }

    public function test_re_entered_payment_withdraws_the_open_void_proposal(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $payment = $this->pay($order, $admin, 12000);
        $this->payOut($commission, $super);
        app(OrderPaymentService::class)->void($payment, $admin);
        self::assertSame('proposed', CommissionAdjustment::query()->sole()->status);

        $this->pay($order, $admin, 12000);

        $row = CommissionAdjustment::query()->sole();
        self::assertSame(['rejected', '20.00', 'payment_void'], [$row->status, $row->amount_eur, $row->source]);
        self::assertNotSame('', trim((string) $row->decision_note));
        self::assertSame(['paid', '20.00'], [$commission->fresh()->status, $commission->fresh()->total_eur]);
    }

    public function test_payment_entered_and_voided_after_payout_was_never_its_reason_and_proposes_nothing(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $this->completeOrder($order, $admin); // provizija dospela isporukom, bez uplate
        $this->payOut($commission, $super);
        $this->travel(2)->minutes();

        $mistake = $this->pay($order, $admin, 4000);
        app(OrderPaymentService::class)->void($mistake, $admin);
        $this->pay($order, $admin, 3000);

        self::assertSame('voided', $mistake->fresh()->status);
        self::assertSame('3000.00', $order->fresh()->paid_total_rsd);
        self::assertSame(0, CommissionAdjustment::query()->count());
    }

    public function test_open_void_proposal_never_eats_the_confirmed_refund_debit_when_the_payment_is_re_entered(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $first = $this->pay($order, $admin, 6000);
        $this->pay($order, $admin, 6000);
        $this->payOut($commission, $super);
        $this->refund($order, $admin, 3000);
        self::assertSame('5.00', $commission->fresh()->openDebitEur());

        app(OrderPaymentService::class)->void($first, $admin);

        $proposal = CommissionAdjustment::query()->where('source', 'payment_void')->sole();
        self::assertSame(['proposed', '5.00'], [$proposal->status, $proposal->amount_eur]);
        self::assertSame('10.00', $commission->fresh()->openDebitEur(), 'refundacija 3.000 od preostalih 6.000');

        $this->pay($order, $admin, 6000);

        self::assertSame('5.00', $commission->fresh()->openDebitEur(), 'zaduženje refundacije 3.000 od 12.000 ostaje');
        self::assertSame('rejected', $proposal->fresh()->status);
        self::assertSame(['paid', '20.00'], [$commission->fresh()->status, $commission->fresh()->total_eur]);
    }

    public function test_later_payment_leaves_a_return_proposal_alone(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $this->pay($order, $admin, 12000);
        $this->payOut($commission, $super);
        $return = CommissionAdjustment::query()->create(['commission_id' => $commission->id, 'order_id' => $order->id, 'kind' => 'debit',
            'status' => 'proposed', 'amount_eur' => '5.00', 'reason' => 'Povrat', 'source' => 'after_sales_return']);

        $this->pay($order, $admin, 100);

        self::assertSame('12100.00', $order->fresh()->paid_total_rsd);
        self::assertSame('proposed', $return->fresh()->status);
    }

    public function test_reopen_after_payout_proposes_the_unpaid_share_once_and_redelivery_withdraws_it(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $this->completeOrder($order, $admin); // isporučeno bez uplate: provizija je dospela isporukom
        self::assertSame('approved', $commission->fresh()->status);
        $this->payOut($commission, $super);
        $superBefore = $super->notifications()->count();

        app(OrderWorkflowService::class)->reopen($order->fresh(), $super, 'Pogrešno potvrđena isporuka.');
        self::assertNull(app(CommissionReversalService::class)->proposeDebitForLostCover(
            Order::query()->findOrFail($order->id), $super, 'PONOVO', CommissionReversalService::EVENT_REOPEN));

        $debit = CommissionAdjustment::query()->sole();
        self::assertSame(['debit', 'proposed', '20.00', 'order_reopen'], [$debit->kind, $debit->status, $debit->amount_eur, $debit->source]);
        self::assertSame(['paid', '20.00'], [$commission->fresh()->status, $commission->fresh()->total_eur]);
        self::assertGreaterThan($superBefore, $super->notifications()->count());

        $this->completeOrder($order, $admin);
        self::assertSame('rejected', $debit->fresh()->status, 'isporuka je ponovo potvrđena: predlog se povlači');

        app(OrderWorkflowService::class)->reopen($order->fresh(), $super, 'Drugo otvaranje.');
        self::assertSame(['rejected', 'proposed'], CommissionAdjustment::query()->orderBy('id')->pluck('status')->all());
        self::assertSame(['20.00', '20.00'], CommissionAdjustment::query()->orderBy('id')->pluck('amount_eur')->all());
    }

    public function test_reopen_of_a_partly_paid_order_proposes_only_the_unpaid_share(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $this->pay($order, $admin, 3000);
        $this->completeOrder($order, $admin);
        $this->payOut($commission, $super);

        app(OrderWorkflowService::class)->reopen($order->fresh(), $super, 'Korekcija.');

        self::assertSame(['proposed', '15.00'], [CommissionAdjustment::query()->sole()->status, CommissionAdjustment::query()->sole()->amount_eur]);
    }

    public function test_reopen_of_a_fully_paid_order_proposes_nothing(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $this->pay($order, $admin, 12000);
        $this->completeOrder($order, $admin);
        $this->payOut($commission, $super);

        app(OrderWorkflowService::class)->reopen($order->fresh(), $super, 'Korekcija.');

        self::assertNull($order->fresh()->completed_at);
        self::assertNotNull($order->fresh()->reopened_at);
        self::assertSame(0, CommissionAdjustment::query()->count());
    }

    public function test_void_and_reopen_change_nothing_in_the_ledger_while_the_commission_is_not_paid_out(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $payment = $this->pay($order, $admin, 12000);
        self::assertSame('approved', $commission->fresh()->status);

        app(OrderPaymentService::class)->void($payment, $admin);

        // Pozitivna kontrola: događaj se zaista desio (provizija se vratila na čekanje), a knjiga korekcija je prazna.
        self::assertSame(['pending', '20.00'], [$commission->fresh()->status, $commission->fresh()->total_eur]);
        self::assertSame(0, CommissionAdjustment::query()->count());

        $this->completeOrder($order, $admin);
        self::assertSame('approved', $commission->fresh()->status);
        app(OrderWorkflowService::class)->reopen($order->fresh(), $super, 'Korekcija.');

        self::assertSame(['pending', '20.00'], [$commission->fresh()->status, $commission->fresh()->total_eur]);
        self::assertSame(0, CommissionAdjustment::query()->count());
    }

    public function test_cancelled_order_accepts_a_refund_and_still_rejects_a_payment(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $this->pay($order, $admin, 12000);
        app(OrderWorkflowService::class)->cancel($order->fresh(), $super, 'Kupac je odustao.');
        self::assertSame('cancelled', $commission->fresh()->status);

        try {
            $this->pay($order, $admin, 500);
            self::fail('Uplata na otkazanu porudžbinu mora biti odbijena.');
        } catch (ValidationException $e) {
            self::assertSame(['amount_rsd' => ['Uplata se ne može evidentirati za otkazanu porudžbinu.']], $e->errors());
        }
        try {
            $this->refund($order, $admin, 12000.01);
            self::fail('Refundacija veća od neto uplaćenog mora biti odbijena i na otkazanoj porudžbini.');
        } catch (ValidationException $e) {
            self::assertStringContainsString('Refundacija ne može biti veća od trenutno neto uplaćenog iznosa', $e->errors()['amount_rsd'][0]);
        }
        self::assertSame(1, OrderPayment::query()->where('order_id', $order->id)->count());

        $refund = $this->refund($order, $admin, 5000);

        self::assertSame(['refund', 'verified', 5000.0], [$refund->entry_type, $refund->status, (float) $refund->amount_rsd]);
        $fresh = $order->fresh();
        self::assertSame(['cancelled', 'cancelled', '7000.00'], [$fresh->status, $fresh->payment_state, $fresh->paid_total_rsd]);
        self::assertSame(['cancelled', '20.00'], [$commission->fresh()->status, $commission->fresh()->total_eur]);
        self::assertSame(0, CommissionAdjustment::query()->count());
    }

    public function test_admin_form_records_a_refund_on_a_cancelled_order_without_a_collection_hint(): void
    {
        [, $admin, $order, , $super] = $this->scenario();
        $this->pay($order, $admin, 12000);
        app(OrderWorkflowService::class)->cancel($order->fresh(), $super, 'Kupac je odustao.');

        $response = $this->actingAs($admin)->post(route('admin.orders.payments.store', ['order' => $order->id]), [
            'idempotency_key' => 'cvr-refund-1', 'entry_type' => 'refund', 'amount_rsd' => '12000', 'payment_method' => 'bank_transfer',
            'paid_at' => now()->format('Y-m-d\TH:i'),
        ]);

        $response->assertRedirect()->assertSessionHasNoErrors();
        self::assertSame(1, OrderPayment::query()->where('order_id', $order->id)->where('entry_type', 'refund')->where('status', 'verified')->count());
        self::assertSame('0.00', $order->fresh()->paid_total_rsd);
        $response->assertSessionHas('status', static fn (mixed $status): bool => is_string($status)
            && str_contains($status, 'je evidentirana') && !str_contains($status, 'Preostalo za naplatu') && !str_contains($status, 'naplaćena'));

        $this->actingAs($admin)->post(route('admin.orders.payments.store', ['order' => $order->id]), [
            'idempotency_key' => 'cvr-payment-1', 'entry_type' => 'payment', 'amount_rsd' => '100', 'payment_method' => 'bank_transfer',
            'paid_at' => now()->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors(['amount_rsd' => 'Uplata se ne može evidentirati za otkazanu porudžbinu.']);
        self::assertSame(2, OrderPayment::query()->where('order_id', $order->id)->count());
    }

    public function test_refund_on_a_cancelled_order_after_payout_keeps_the_single_cancellation_debit(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $this->pay($order, $admin, 12000);
        $this->payOut($commission, $super);
        app(OrderWorkflowService::class)->cancel($order->fresh(), $super, 'Otkazivanje posle isplate.');
        $debit = CommissionAdjustment::query()->sole();
        self::assertSame(['debit', 'confirmed', '20.00', 'order_cancellation'], [$debit->kind, $debit->status, $debit->amount_eur, $debit->source]);

        $refund = $this->refund($order, $admin, 12000);

        self::assertSame('verified', $refund->status);
        self::assertSame('0.00', $order->fresh()->paid_total_rsd);
        // Otkazivanje je već zadužilo celu isplaćenu proviziju: refundacija ne sme da zaduži drugi put.
        self::assertSame((int) $debit->id, (int) CommissionAdjustment::query()->sole()->id);
        self::assertSame(['paid', '20.00', '20.00'], [$commission->fresh()->status, $commission->fresh()->total_eur, $commission->fresh()->openDebitEur()]);
    }

    public function test_refund_on_a_cancelled_order_does_not_reopen_its_closed_receivable_case(): void
    {
        [$sub, $admin, $order, , $super] = $this->scenario();
        $this->placeOrder($sub, $admin); // kontrola: druga, aktivna i nenaplaćena porudžbina jeste dug
        $order->forceFill(['payment_method' => 'bank_transfer', 'payment_due_at' => now()->addDays(7)])->save();
        $case = app(ReceivablesService::class)->ensureForOrder($order->fresh(), $admin);
        self::assertInstanceOf(ReceivableCase::class, $case);
        $this->pay($order, $admin, 12000);
        self::assertSame('closed', $case->fresh()->status);
        app(OrderWorkflowService::class)->cancel($order->fresh(), $super, 'Kupac je odustao.');

        $this->refund($order, $admin, 12000);

        self::assertSame('0.00', $order->fresh()->paid_total_rsd);
        self::assertSame('closed', $case->fresh()->status, 'otkazana porudžbina nema šta da se naplati');
        // Izveštaji: refundirana otkazana porudžbina nije dug; jedini dug je druga porudžbina od 12.000 RSD.
        $reports = app(ManagementReportService::class);
        $filters = $reports->normalizeFilters(['scope' => 'all']);
        self::assertSame(12000.0, (float) $reports->receivables($super, $filters)['outstanding_rsd']);
        self::assertSame(12000.0, (float) $reports->summary($super, $filters)['outstanding_rsd']);
    }

    /** @return array{0:User,1:User,2:Order,3:OrderCommission,4:User} */
    private function scenario(): array
    {
        $sub = $this->user('sub-'.++$this->seq, 'user');
        $admin = $this->user('adm-'.++$this->seq, 'admin');
        $super = $this->user('super-'.++$this->seq, 'superadmin');
        $order = $this->placeOrder($sub, $admin);

        return [$sub, $admin, $order, OrderCommission::query()->where('order_id', $order->id)->firstOrFail(), $super];
    }

    private function pay(Order $order, User $actor, float $amount): OrderPayment
    {
        return app(OrderPaymentService::class)->record($order->fresh(), ['amount_rsd' => $amount, 'payment_method' => 'bank_transfer', 'paid_at' => now()], $actor);
    }

    private function refund(Order $order, User $actor, float $amount): OrderPayment
    {
        return app(OrderPaymentService::class)->record($order->fresh(), ['entry_type' => 'refund', 'amount_rsd' => $amount, 'payment_method' => 'bank_transfer', 'paid_at' => now()], $actor);
    }

    private function payOut(OrderCommission $commission, User $super): \App\Models\CommissionPaymentBatch
    {
        $batch = app(CommissionWorkflowService::class)->markPaidBulk([(int) $commission->id], $super, ['payment_method' => 'bank_transfer']);
        self::assertSame('paid', $commission->fresh()->status);

        return $batch;
    }

    /** Prava potvrda isporuke; uplata na račun, da isporuka ne evidentira naplatu pouzeća. */
    private function completeOrder(Order $order, User $actor): void
    {
        $order->fresh()->forceFill(['status' => 'confirmed', 'payment_method' => 'bank_transfer'])->save();
        app(OrderWorkflowService::class)->complete($order->fresh(), $actor, ['delivery_method' => 'own_transport']);
        self::assertNotNull($order->fresh()->completed_at);
    }

    private function placeOrder(User $sub, User $admin): Order
    {
        $n = ++$this->seq;
        $product = Product::query()->create([
            'sku' => 'CVR-'.$n, 'name' => 'CVR '.$n, 'slug' => 'cvr-'.$n, 'price_amount' => 12000, 'price_currency' => 'RSD',
            'description' => 'Test artikal.', 'stock_quantity' => 20, 'status' => 'active', 'created_by' => $admin->id,
        ]);
        $this->actingAs($sub)->post('/orders', [
            'idempotency_key' => 'cvr-'.$n, 'supplier_user_id' => $admin->id,
            'shipping_full_name' => 'Test Kupac', 'shipping_address' => 'Test adresa 1', 'shipping_city' => 'Beograd',
            'shipping_postal_code' => '11000', 'shipping_phone' => '060123456', 'payment_method' => 'cash_on_delivery',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertRedirect();
        $order = Order::query()->latest('id')->firstOrFail();
        DB::table('order_items')->where('order_id', $order->id)->update([
            'quantity' => 2, 'commission_unit_eur_snapshot' => '10.00', 'commission_total_eur_snapshot' => '20.00',
        ]);
        OrderCommission::query()->where('order_id', $order->id)->update(['total_eur' => '20.00']);
        self::assertSame(12000.0, (float) $order->fresh()->subtotal_rsd);

        return $order->fresh();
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
}
