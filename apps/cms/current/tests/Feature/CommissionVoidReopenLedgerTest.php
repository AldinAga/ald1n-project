<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AfterSalesAction;
use App\Models\AfterSalesCase;
use App\Models\AfterSalesCaseItem;
use App\Models\AuditLog;
use App\Models\CommissionAdjustment;
use App\Models\Order;
use App\Models\OrderCommission;
use App\Models\OrderPayment;
use App\Models\Product;
use App\Models\ReceivableCase;
use App\Models\Role;
use App\Models\User;
use App\Services\AfterSalesActionService;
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
        app(\App\Services\SettingsService::class)->putMany(['eur_rsd_rate' => '117.000000'], null); // provizija bez definisanog iznosa/kursa se odbija (2026-12-10)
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
        self::assertNull(app(CommissionReversalService::class)->syncLostCover(
            Order::query()->findOrFail($order->id), $admin, 'PONOVO', CommissionReversalService::EVENT_PAYMENT_VOID, -1200000));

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

    /** Odluka vlasnika 02.12.2026: i na isporučenoj porudžbini se predlaže, ali srazmerno delu računa koji je ostao bez pokrića. */
    public function test_void_of_a_small_payment_on_a_delivered_order_proposes_only_its_share_of_the_invoice(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $payment = $this->pay($order, $admin, 100);
        $this->completeOrder($order, $admin);
        $this->payOut($commission, $super);

        app(OrderPaymentService::class)->void($payment, $admin);

        $debit = CommissionAdjustment::query()->sole();
        self::assertSame(['proposed', '0.17', 'payment_void'], [$debit->status, $debit->amount_eur, $debit->source], '100 od 12.000 RSD = 0,17 od 20,00 EUR');
        self::assertStringContainsString((string) $payment->payment_number, $debit->reason);
        self::assertStringContainsString('100,00 od 12.000,00 RSD', $debit->reason);
    }

    public function test_voids_on_a_delivered_order_never_propose_more_than_the_commission(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $payments = [$this->pay($order, $admin, 4000), $this->pay($order, $admin, 4000), $this->pay($order, $admin, 4000)];
        $this->completeOrder($order, $admin);
        $this->payOut($commission, $super);

        foreach ($payments as $payment) {
            app(OrderPaymentService::class)->void($payment, $admin);
        }

        // Svaki korak je razlika kumulativnih ciljeva (6,67 / 13,33 / 20,00), pa zbir nema ostatak zaokruživanja.
        self::assertSame(['6.67', '6.66', '6.67'], CommissionAdjustment::query()->where('status', 'proposed')->orderBy('id')->pluck('amount_eur')->all());
        self::assertSame('20.00', $this->exposure($commission));
    }

    public function test_refund_on_a_cancelled_order_never_returns_a_confirmed_void_debit(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $first = $this->pay($order, $admin, 6000);
        $this->pay($order, $admin, 6000);
        $this->payOut($commission, $super);
        app(OrderPaymentService::class)->void($first, $admin);
        app(CommissionReversalService::class)->confirmDebit(CommissionAdjustment::query()->sole(), $super);
        app(OrderWorkflowService::class)->cancel($order->fresh(), $super, 'Otkazivanje posle isplate.');
        self::assertSame('20.00', $commission->fresh()->openDebitEur(), 'potvrđeno 10,00 + otkazivanje 10,00');

        $this->refund($order, $admin, 1000);

        self::assertSame('5000.00', $order->fresh()->paid_total_rsd);
        self::assertSame('20.00', $commission->fresh()->openDebitEur());
        self::assertSame(['confirmed', 'confirmed'], CommissionAdjustment::query()->where('kind', 'debit')->orderBy('id')->pluck('status')->all());
        self::assertSame(0, CommissionAdjustment::query()->where('kind', 'credit')->count());
    }

    public function test_confirmed_delivery_withdraws_an_open_void_proposal(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $payment = $this->pay($order, $admin, 12000);
        $this->payOut($commission, $super);
        app(OrderPaymentService::class)->void($payment, $admin);
        $proposal = CommissionAdjustment::query()->sole();
        self::assertSame(['proposed', '20.00'], [$proposal->status, $proposal->amount_eur]);

        $this->completeOrder($order, $admin);

        self::assertSame('rejected', $proposal->fresh()->status, 'provizija je dospela isporukom');
        self::assertSame(['paid', '20.00', '0.00'], [$commission->fresh()->status, $commission->fresh()->total_eur, $commission->fresh()->openDebitEur()]);
    }

    public function test_cash_on_delivery_completion_withdraws_an_open_void_proposal(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario(); // porudžbina je pouzećem
        $payment = $this->pay($order, $admin, 12000);
        $this->payOut($commission, $super);
        app(OrderPaymentService::class)->void($payment, $admin);
        $proposal = CommissionAdjustment::query()->sole();
        self::assertSame('proposed', $proposal->status);

        $order->fresh()->forceFill(['status' => 'confirmed'])->save();
        app(OrderWorkflowService::class)->complete($order->fresh(), $admin, ['delivery_method' => 'own_transport']);

        self::assertSame(1, OrderPayment::query()->where('order_id', $order->id)->where('payment_method', 'cash_on_delivery')->where('status', 'verified')->count());
        self::assertSame('12000.00', $order->fresh()->paid_total_rsd);
        self::assertSame('rejected', $proposal->fresh()->status);
        self::assertSame(1, CommissionAdjustment::query()->count());
    }

    /** Sat je pomeren: uplata uneta posle isplate provizije je pokriće kao i svaka druga. */
    public function test_payment_entered_after_payout_and_voided_proposes_its_share_and_a_smaller_re_entry_reduces_it(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $this->completeOrder($order, $admin); // provizija dospela isporukom, bez uplate
        $this->payOut($commission, $super);
        $this->travel(2)->minutes();

        $mistake = $this->pay($order, $admin, 4000);
        self::assertSame(0, CommissionAdjustment::query()->count(), 'uplata nikad ne pravi predlog');
        app(OrderPaymentService::class)->void($mistake, $admin);
        $proposal = CommissionAdjustment::query()->sole();
        self::assertSame(['proposed', '6.67'], [$proposal->status, $proposal->amount_eur]);

        $this->travel(2)->minutes();
        $this->pay($order, $admin, 3000);

        $proposal->refresh();
        self::assertSame(['proposed', '1.67'], [$proposal->status, $proposal->amount_eur], '4.000 poništeno, 3.000 uneto: bez pokrića 1.000');
        self::assertStringContainsString('Umanjeno', $proposal->reason);
    }

    public function test_void_of_a_payment_entered_after_reopen_proposes_the_reopen_share_again(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $this->completeOrder($order, $admin);
        $this->payOut($commission, $super);
        app(OrderWorkflowService::class)->reopen($order->fresh(), $super, 'Korekcija.');
        $this->travel(5)->minutes();
        $payment = $this->pay($order, $admin, 12000);
        self::assertSame('rejected', CommissionAdjustment::query()->sole()->status, 'naplaćeno u celosti: predlog je povučen');

        app(OrderPaymentService::class)->void($payment, $admin);

        $rows = CommissionAdjustment::query()->orderBy('id')->get();
        self::assertSame([['rejected', 'order_reopen'], ['proposed', 'payment_void']], $rows->map(static fn ($r): array => [$r->status, $r->source])->all());
        self::assertSame('20.00', $rows->last()->amount_eur);
        self::assertStringContainsString((string) $payment->payment_number, $rows->last()->reason);
    }

    public function test_partial_re_entry_reduces_the_proposal_and_the_reduced_amount_can_be_confirmed(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $payment = $this->pay($order, $admin, 12000);
        $this->payOut($commission, $super);
        app(OrderPaymentService::class)->void($payment, $admin);

        $this->pay($order, $admin, 6000);

        $proposal = CommissionAdjustment::query()->sole();
        self::assertSame(['proposed', '10.00'], [$proposal->status, $proposal->amount_eur]);
        self::assertStringContainsString('Umanjeno', $proposal->reason);
        app(CommissionReversalService::class)->confirmDebit($proposal, $super);
        self::assertSame('10.00', $commission->fresh()->openDebitEur());
    }

    public function test_confirmed_void_debit_is_returned_only_when_the_payment_is_re_entered_and_delivery_keeps_it(): void
    {
        foreach (['payment', 'cod', 'delivery'] as $way) {
            [, $admin, $order, $commission, $super] = $this->scenario();
            $payment = $this->pay($order, $admin, 12000);
            $this->payOut($commission, $super);
            app(OrderPaymentService::class)->void($payment, $admin);
            $debit = CommissionAdjustment::query()->where('commission_id', $commission->id)->sole();
            app(CommissionReversalService::class)->confirmDebit($debit, $super);
            self::assertSame('20.00', $commission->fresh()->openDebitEur());

            if ($way === 'payment') {
                $this->pay($order, $admin, 12000);
            } elseif ($way === 'cod') { // isporuka pouzećem sama evidentira naplatu celog iznosa
                $order->fresh()->forceFill(['status' => 'confirmed'])->save();
                app(OrderWorkflowService::class)->complete($order->fresh(), $admin, ['delivery_method' => 'own_transport']);
                self::assertSame('12000.00', $order->fresh()->paid_total_rsd);
            } else {
                $this->completeOrder($order, $admin);
            }

            if ($way !== 'delivery') {
                self::assertSame('0.00', $commission->fresh()->openDebitEur(), $way.': pokriće je vraćeno');
                self::assertSame(['rejected', '0.00'], [$debit->fresh()->status, $debit->fresh()->amount_eur], $way);
            } else {
                self::assertSame('20.00', $commission->fresh()->openDebitEur(), 'isporuka povlači samo otvoren predlog');
                self::assertSame(['confirmed', '20.00'], [$debit->fresh()->status, $debit->fresh()->amount_eur]);
            }
            self::assertSame(0, CommissionAdjustment::query()->where('commission_id', $commission->id)->where('kind', 'credit')->count(), $way);
            self::assertSame(['paid', '20.00'], [$commission->fresh()->status, $commission->fresh()->total_eur], $way);
        }
    }

    /** Princip: konačni zbir zavisi od činjenica, ne od toga da li je predlog potvrđen pre ili posle refundacije. */
    public function test_void_debit_confirmed_before_a_refund_is_not_lost_at_delivery(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $first = $this->pay($order, $admin, 6000);
        $this->pay($order, $admin, 6000);
        $this->payOut($commission, $super);
        app(OrderPaymentService::class)->void($first, $admin);
        app(CommissionReversalService::class)->confirmDebit(CommissionAdjustment::query()->sole(), $super);

        $this->refund($order, $admin, 3000);
        self::assertSame('15.00', $this->exposure($commission), 'nije isporučeno: bez pokrića je 9.000 od 12.000');
        $this->completeOrder($order, $admin);

        self::assertSame('10.00', $commission->fresh()->openDebitEur(), 'isporučeno: ostaje pravilo refundacije, 3.000 od plaćenih 6.000');
        self::assertSame('10.00', $this->exposure($commission));
        self::assertSame(0, CommissionAdjustment::query()->where('kind', 'credit')->count());
    }

    public function test_reopen_debit_confirmed_before_a_refund_keeps_the_refund_rule_total_after_redelivery(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $this->pay($order, $admin, 3000);
        $this->completeOrder($order, $admin);
        $this->payOut($commission, $super);
        app(OrderWorkflowService::class)->reopen($order->fresh(), $super, 'Korekcija.');
        app(CommissionReversalService::class)->confirmDebit(CommissionAdjustment::query()->sole(), $super);
        self::assertSame('15.00', $commission->fresh()->openDebitEur());

        $this->refund($order, $admin, 3000);
        $this->completeOrder($order, $admin);

        self::assertSame('20.00', $commission->fresh()->openDebitEur());
        self::assertSame('20.00', $this->exposure($commission));
        self::assertSame(0, CommissionAdjustment::query()->where('kind', 'credit')->count());
    }

    public function test_confirming_before_or_after_the_refund_gives_the_same_total(): void
    {
        $totals = [];
        foreach (['confirm_first', 'refund_first'] as $order_of_events) {
            [, $admin, $order, $commission, $super] = $this->scenario();
            $first = $this->pay($order, $admin, 6000);
            $this->pay($order, $admin, 6000);
            $this->payOut($commission, $super);
            app(OrderPaymentService::class)->void($first, $admin);
            $confirm = function () use ($commission, $super): void {
                foreach (CommissionAdjustment::query()->where('commission_id', $commission->id)->where('status', 'proposed')->get() as $proposal) {
                    app(CommissionReversalService::class)->confirmDebit($proposal, $super);
                }
            };
            if ($order_of_events === 'confirm_first') {
                $confirm();
                $this->refund($order, $admin, 3000);
            } else {
                $this->refund($order, $admin, 3000);
                $confirm();
            }
            $totals[$order_of_events] = $this->exposure($commission);
        }

        self::assertSame(['confirm_first' => '15.00', 'refund_first' => '15.00'], $totals);
    }

    /** Poništena refundacija vraća pokriće kao i nova uplata: zaduženje potvrđeno zbog te refundacije se vraća. */
    public function test_voided_refund_returns_the_debit_that_was_confirmed_because_of_it(): void
    {
        foreach (['open', 'netted'] as $state) {
            [$sub, $admin, $order, $commission, $super] = $this->scenario();
            $first = $this->pay($order, $admin, 6000);
            $this->pay($order, $admin, 6000);
            $this->payOut($commission, $super);
            app(OrderPaymentService::class)->void($first, $admin);
            app(CommissionReversalService::class)->confirmDebit(CommissionAdjustment::query()->where('commission_id', $commission->id)->sole(), $super);
            $refund = $this->refund($order, $admin, 3000);
            app(CommissionReversalService::class)->confirmDebit(CommissionAdjustment::query()->where('commission_id', $commission->id)->where('status', 'proposed')->sole(), $super);
            self::assertSame('15.00', $commission->fresh()->openDebitEur(), $state);
            if ($state === 'netted') {
                $this->netOpenDebits($sub, $admin, $super);
            }

            app(OrderPaymentService::class)->void($refund, $admin);

            self::assertSame('10.00', $this->exposure($commission), $state.': isto kao pre refundacije, bez pokrića je 6.000 od 12.000');
            $credits = CommissionAdjustment::query()->where('commission_id', $commission->id)->where('kind', 'credit')->pluck('amount_eur', 'source')->all();
            self::assertSame($state === 'netted' ? ['lost_cover_restore' => '5.00'] : [], $credits, $state);
            if ($state === 'open') {
                self::assertSame('10.00', $commission->fresh()->openDebitEur());
            }
        }
    }

    public function test_credits_are_kept_per_source_so_a_restored_void_debit_is_not_swallowed_by_a_refund_credit(): void
    {
        [$sub, $admin, $order, $commission, $super] = $this->scenario();
        $first = $this->pay($order, $admin, 6000);
        $this->pay($order, $admin, 6000);
        $this->payOut($commission, $super);
        $refund = $this->refund($order, $admin, 6000);
        $this->netOpenDebits($sub, $admin, $super); // zaduženje refundacije 10,00 je prebijeno
        app(OrderPaymentService::class)->void($refund, $admin);
        self::assertSame(['order_refund_void' => '10.00'], CommissionAdjustment::query()->where('commission_id', $commission->id)->where('kind', 'credit')->pluck('amount_eur', 'source')->all());

        app(OrderPaymentService::class)->void($first, $admin);
        $proposal = CommissionAdjustment::query()->where('commission_id', $commission->id)->where('status', 'proposed')->sole();
        self::assertSame('10.00', $proposal->amount_eur);
        app(CommissionReversalService::class)->confirmDebit($proposal, $super);
        $this->netOpenDebits($sub, $admin, $super); // i ovo zaduženje je prebijeno

        $this->pay($order, $admin, 6000);

        self::assertSame(['lost_cover_restore' => '10.00', 'order_refund_void' => '10.00'],
            CommissionAdjustment::query()->where('commission_id', $commission->id)->where('kind', 'credit')->where('status', 'confirmed')->orderBy('source')->pluck('amount_eur', 'source')->all(),
            'oba prebijena zaduženja su vraćena agentu');
        self::assertSame('0.00', $this->exposure($commission));
    }

    public function test_delivered_order_counts_a_voided_payment_and_a_refund_once(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $first = $this->pay($order, $admin, 6000);
        $this->pay($order, $admin, 6000);
        $this->completeOrder($order, $admin);
        $this->payOut($commission, $super);
        app(OrderPaymentService::class)->void($first, $admin);
        self::assertSame('10.00', $this->exposure($commission));

        $this->refund($order, $admin, 3000);

        self::assertSame('10.00', $commission->fresh()->openDebitEur(), 'refundacija 3.000 od plaćenih 6.000');
        self::assertSame('5.00', CommissionAdjustment::query()->where('status', 'proposed')->sole()->amount_eur);
        self::assertSame('15.00', $this->exposure($commission), 'isto kao na neisporučenoj: bez pokrića 9.000 od 12.000');
    }

    public function test_re_entry_in_two_halves_leaves_no_rounding_remainder(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $this->pay($order, $admin, 11900);
        $small = $this->pay($order, $admin, 100);
        $this->completeOrder($order, $admin);
        $this->payOut($commission, $super);
        app(OrderPaymentService::class)->void($small, $admin);
        $proposal = CommissionAdjustment::query()->sole();
        self::assertSame('0.17', $proposal->amount_eur);

        $this->pay($order, $admin, 50);
        self::assertSame(['proposed', '0.08'], [$proposal->fresh()->status, $proposal->fresh()->amount_eur]);
        $this->pay($order, $admin, 50);

        self::assertSame('rejected', $proposal->fresh()->status);
        self::assertSame('0.00', $this->exposure($commission));
    }

    public function test_proposal_rejected_by_superadmin_is_not_proposed_again_for_the_same_facts(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $payment = $this->pay($order, $admin, 3000);
        $this->completeOrder($order, $admin);
        $this->payOut($commission, $super);
        app(OrderWorkflowService::class)->reopen($order->fresh(), $super, 'Korekcija.');
        app(CommissionReversalService::class)->rejectDebit(CommissionAdjustment::query()->sole(), $super, 'Isplata ostaje.');

        $refund = $this->refund($order, $admin, 3000);
        app(OrderPaymentService::class)->void($refund, $admin);

        self::assertSame('0.00', $commission->fresh()->openDebitEur(), 'refundacija je poništena');
        self::assertSame(0, CommissionAdjustment::query()->where('status', 'proposed')->count(), 'isto stanje kao kad je predlog odbijen');

        app(OrderPaymentService::class)->void($payment, $admin); // nova činjenica: još 3.000 bez pokrića

        $new = CommissionAdjustment::query()->where('status', 'proposed')->sole();
        self::assertSame('5.00', $new->amount_eur, '20,00 ukupno bez pokrića, od toga je 15,00 već odbijeno');
        self::assertStringContainsString((string) $payment->payment_number, $new->reason);
    }

    public function test_total_of_all_debits_never_exceeds_the_paid_commission(): void
    {
        [$sub, $admin, $order, $commission, $super] = $this->scenario();
        $first = $this->pay($order, $admin, 6000);
        $second = $this->pay($order, $admin, 6000);
        $this->payOut($commission, $super);
        $seen = [];
        $check = function (string $step) use ($commission, &$seen): void {
            $seen[$step] = $this->exposure($commission);
            self::assertLessThanOrEqual(20.0, (float) $seen[$step], $step);
        };

        app(OrderPaymentService::class)->void($first, $admin);
        $check('void');
        [$return, $case] = $this->returnAction($sub, $admin, $order, 1);
        app(AfterSalesActionService::class)->complete($case, $return, $admin, [], true);
        $check('return');
        $this->refund($order, $admin, 6000);
        $check('refund');
        app(OrderPaymentService::class)->void($second, $admin);
        $check('second void');
        foreach (CommissionAdjustment::query()->where('status', 'proposed')->get() as $proposal) {
            try {
                app(CommissionReversalService::class)->confirmDebit($proposal, $super);
            } catch (ValidationException) {
                // potvrda preko isplaćenog iznosa se odbija
            }
        }
        $check('confirm all');

        self::assertSame('10.00', $seen['void']);
        self::assertSame('10.00', $seen['return'], 'predlog povrata robe 10,00 ulazi u isti zbir, pa predlog poništene uplate ustupa mesto');
        self::assertSame('20.00', $seen['refund']);
        self::assertLessThanOrEqual(20.0, (float) $commission->fresh()->openDebitEur());
    }

    public function test_confirmed_void_debit_already_netted_from_a_payout_becomes_a_credit_on_re_entry(): void
    {
        [$sub, $admin, $order, $commission, $super] = $this->scenario();
        $payment = $this->pay($order, $admin, 12000);
        $this->payOut($commission, $super);
        app(OrderPaymentService::class)->void($payment, $admin);
        $debit = CommissionAdjustment::query()->sole();
        app(CommissionReversalService::class)->confirmDebit($debit, $super);
        $next = $this->placeOrder($sub, $admin);
        $this->pay($next, $admin, 12000);
        $batch = app(CommissionWorkflowService::class)->markPaidBulk([(int) OrderCommission::query()->where('order_id', $next->id)->value('id')], $super, ['payment_method' => 'cash']);
        self::assertSame(['20.00', '20.00', '0.00'], [$batch->total_eur, $batch->debit_eur, $batch->net_eur], 'zaduženje je prebijeno iz sledeće isplate');

        $this->pay($order, $admin, 12000);
        $this->pay($order, $admin, 50); // sledeći događaj ne sme da napravi drugi kredit

        self::assertSame(['confirmed', '20.00'], [$debit->fresh()->status, $debit->fresh()->amount_eur], 'prebijeno zaduženje se ne menja');
        $credit = CommissionAdjustment::query()->where('commission_id', $commission->id)->where('kind', 'credit')->sole();
        self::assertSame(['confirmed', '20.00'], [$credit->status, $credit->amount_eur]);
        self::assertSame(['paid', '20.00'], [$commission->fresh()->status, $commission->fresh()->total_eur]);
    }

    public function test_open_void_proposal_and_refund_debit_are_counted_apart_and_never_exceed_the_commission(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $first = $this->pay($order, $admin, 6000);
        $this->pay($order, $admin, 6000);
        $this->payOut($commission, $super);
        app(OrderPaymentService::class)->void($first, $admin);
        $proposal = CommissionAdjustment::query()->sole();
        self::assertSame(['proposed', '10.00'], [$proposal->status, $proposal->amount_eur]);

        $this->refund($order, $admin, 3000);

        self::assertSame('10.00', $commission->fresh()->openDebitEur(), 'refundacija 3.000 od plaćenih 6.000, kao bez predloga');
        self::assertSame(['proposed', '5.00'], [$proposal->fresh()->status, $proposal->fresh()->amount_eur], 'neto bez pokrića 9.000 od 12.000 = 15,00 ukupno');

        $this->pay($order, $admin, 6000);

        self::assertSame('5.00', $commission->fresh()->openDebitEur(), 'refundacija 3.000 od 12.000');
        self::assertSame('rejected', $proposal->fresh()->status);
    }

    public function test_refund_after_reopen_follows_the_refund_rule_and_void_of_that_refund_brings_the_proposal_back(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $this->pay($order, $admin, 3000);
        $this->completeOrder($order, $admin);
        $this->payOut($commission, $super);
        app(OrderWorkflowService::class)->reopen($order->fresh(), $super, 'Korekcija.');
        $proposal = CommissionAdjustment::query()->sole();
        self::assertSame(['proposed', '15.00'], [$proposal->status, $proposal->amount_eur]);

        $refund = $this->refund($order, $admin, 3000);

        self::assertSame('20.00', $commission->fresh()->openDebitEur(), 'refundirano je sve plaćeno');
        self::assertSame('rejected', $proposal->fresh()->status);

        app(OrderPaymentService::class)->void($refund, $admin);

        self::assertSame('0.00', $commission->fresh()->openDebitEur());
        $open = CommissionAdjustment::query()->where('status', 'proposed')->sole();
        self::assertSame(['debit', '15.00'], [$open->kind, $open->amount_eur]);
        self::assertStringContainsString((string) $refund->payment_number, $open->reason);

        $this->refund($order, $admin, 3000);
        $this->completeOrder($order, $admin);

        self::assertSame('20.00', $commission->fresh()->openDebitEur(), 'po pravilu refundacije, i posle ponovne isporuke');
        self::assertSame(0, CommissionAdjustment::query()->where('status', 'proposed')->count());
    }

    public function test_open_void_proposal_does_not_block_the_return_of_goods_proposal(): void
    {
        [$sub, $admin, $order, $commission, $super] = $this->scenario();
        $payment = $this->pay($order, $admin, 12000);
        $this->payOut($commission, $super);
        app(OrderPaymentService::class)->void($payment, $admin);
        self::assertSame('payment_void', CommissionAdjustment::query()->sole()->source);

        [$return, $case] = $this->returnAction($sub, $admin, $order, 1);
        app(AfterSalesActionService::class)->complete($case, $return, $admin, [], true);

        $row = CommissionAdjustment::query()->where('source', 'after_sales_return')->sole();
        self::assertSame(['debit', 'proposed', '10.00'], [$row->kind, $row->status, $row->amount_eur]);
    }

    public function test_proposal_covers_only_the_payment_that_was_voided_now_not_older_voids(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $old = $this->pay($order, $admin, 12000);
        $this->payOut($commission, $super);
        // Zatečeno stanje: uplata poništena pre ove izmene, bez predloga.
        OrderPayment::query()->whereKey($old->id)->update(['status' => 'voided', 'voided_at' => now()]);
        app(OrderPaymentService::class)->recalculate($order->fresh());
        self::assertSame('0.00', $order->fresh()->paid_total_rsd);

        $new = $this->pay($order, $admin, 3000);
        self::assertSame(0, CommissionAdjustment::query()->count(), 'uplata ne pravi predlog ni za zatečeno stanje');
        app(OrderPaymentService::class)->void($new, $admin);

        $proposal = CommissionAdjustment::query()->sole();
        self::assertSame(['proposed', '5.00'], [$proposal->status, $proposal->amount_eur], 'samo 3.000 od 12.000');
        self::assertStringContainsString((string) $new->payment_number, $proposal->reason);
        self::assertStringNotContainsString((string) $old->payment_number, $proposal->reason);
    }

    public function test_superadmin_list_names_every_kind_of_debit_proposal(): void
    {
        [, $admin, $order, $commission, $super] = $this->scenario();
        $payment = $this->pay($order, $admin, 12000);
        $this->payOut($commission, $super);
        app(OrderPaymentService::class)->void($payment, $admin);

        $page = $this->actingAs($super)->get(route('admin.commissions.index'))->assertOk();

        $page->assertSee('Poništena uplata '.$payment->payment_number);
        $page->assertSee('poništena uplata ili ponovo otvorena isporuka');
        $page->assertDontSee('Povrat artikla na već isplaćenu proviziju. Predlog');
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
        self::assertNull(app(CommissionReversalService::class)->syncLostCover(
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

    public function test_refund_on_a_cancelled_order_keeps_a_case_with_an_instalment_plan_closed(): void
    {
        [, $admin, $order, , $super] = $this->scenario();
        $order->forceFill(['payment_method' => 'bank_transfer', 'payment_due_at' => now()->addDays(7)])->save();
        $receivables = app(ReceivablesService::class);
        $case = $receivables->ensureForOrder($order->fresh(), $admin);
        self::assertInstanceOf(ReceivableCase::class, $case);
        $receivables->replacePlan($case, $admin, [['due_at' => now()->addDays(5)->toDateString(), 'amount_rsd' => 12000]]);
        self::assertArrayHasKey('plan_payment_high_water_id', (array) $case->fresh()->metadata_json, 'grana sa planom otplate');
        $this->pay($order, $admin, 12000);
        self::assertSame('closed', $case->fresh()->status);
        app(OrderWorkflowService::class)->cancel($order->fresh(), $super, 'Kupac je odustao.');

        $this->refund($order, $admin, 12000);

        self::assertSame('0.00', $order->fresh()->paid_total_rsd);
        self::assertSame('closed', $case->fresh()->status);
    }

    /** @return array{0:AfterSalesAction,1:AfterSalesCase} */
    private function returnAction(User $sub, User $admin, Order $order, int $quantity): array
    {
        $order->fresh()->forceFill(['status' => 'shipped'])->save();
        $orderItem = $order->items()->firstOrFail();
        $case = AfterSalesCase::query()->create([
            'case_number' => 'PS-CVR-'.++$this->seq, 'order_id' => $order->id, 'opened_by' => $sub->id,
            'assigned_to' => $admin->id, 'case_type' => 'complaint', 'priority' => 'normal', 'status' => 'approved',
            'subject' => 'Povrat', 'description' => 'Povrat artikla.', 'resolution_type' => 'return',
            'resolution_summary' => 'Odobreno.',
        ]);
        $caseItem = AfterSalesCaseItem::query()->create([
            'after_sales_case_id' => $case->id, 'order_item_id' => $orderItem->id, 'product_id' => $orderItem->product_id,
            'sku_snapshot' => $orderItem->product_sku, 'product_name_snapshot' => $orderItem->product_name, 'quantity' => 2,
        ]);
        $this->actingAs($admin)->post('/admin/after-sales/'.$case->id.'/actions', [
            'action_type' => 'return_receipt', 'inventory_handling' => 'external', 'assigned_to' => $admin->id,
            'items' => [$caseItem->id => ['selected' => '1', 'quantity' => $quantity, 'disposition' => 'quarantine']],
        ])->assertRedirect()->assertSessionHas('status');

        return [AfterSalesAction::query()->latest('id')->firstOrFail(), $case];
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

    /** Zbir svih potvrđenih i otvorenih zaduženja i storna, umanjen za kredite agentu (otvorene i isplaćene). */
    private function exposure(OrderCommission $commission): string
    {
        $cents = 0;
        foreach (CommissionAdjustment::query()->where('commission_id', $commission->id)->get() as $row) {
            if (in_array($row->kind, ['debit', 'reversal'], true) && in_array($row->status, ['confirmed', 'proposed'], true)) {
                $cents += (int) round(((float) $row->amount_eur) * 100);
            } elseif ($row->kind === 'credit' && in_array($row->status, ['confirmed', CommissionAdjustment::CREDIT_SETTLED], true)) {
                $cents -= (int) round(((float) $row->amount_eur) * 100);
            }
        }

        return number_format($cents / 100, 2, '.', '');
    }

    /** Nova porudžbina istog agenta se naplati i isplati, pa isplata prebije sva njegova otvorena potvrđena zaduženja. */
    private function netOpenDebits(User $sub, User $admin, User $super): void
    {
        $next = $this->placeOrder($sub, $admin);
        $this->pay($next, $admin, 12000);
        $batch = app(CommissionWorkflowService::class)->markPaidBulk([(int) OrderCommission::query()->where('order_id', $next->id)->value('id')], $super, ['payment_method' => 'cash']);
        self::assertGreaterThan(0.0, (float) $batch->debit_eur, 'isplata je prebila otvoreno zaduženje');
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
