<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\{Order, OrderPayment, Role, User};
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Hash, Mail, Notification};
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** ADM-03: centralni red uplata na čekanju (Potvrdi / Odbij preko postojećih ruta i servisa). */
final class PendingPaymentsQueueTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;
    private User $supplier;
    private User $otherAdmin;
    private User $superadmin;
    private Order $order;
    private OrderPayment $payment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        Notification::fake();
        Mail::fake();
        $this->buyer = $this->user('buyer', 'user');
        $this->supplier = $this->user('supplier', 'admin');
        $this->otherAdmin = $this->user('other', 'admin');
        $this->superadmin = $this->user('super', 'superadmin');
        $this->order = Order::query()->create([
            'source_system' => 'laravel', 'order_number' => 'APC-PPQ-1',
            'user_id' => $this->buyer->id, 'supplier_user_id' => $this->supplier->id,
            'supplier_name_snapshot' => $this->supplier->displayName(), 'supplier_role_snapshot' => 'Administrator',
            'status' => 'new', 'inventory_state' => 'reserved',
            'shipping_full_name' => 'PPQ Synthetic Buyer', 'shipping_address' => 'Synthetic Street 1',
            'shipping_city' => 'Beograd', 'shipping_postal_code' => '11000', 'shipping_phone' => '0600000000',
            'subtotal_rsd' => 12000, 'payment_method' => 'bank_transfer',
            'payment_status' => 'pending', 'payment_state' => 'unpaid', 'paid_total_rsd' => 0,
        ]);
        $this->payment = OrderPayment::query()->create([
            'order_id' => $this->order->id, 'payment_number' => 'UPL-PPQ-1', 'entry_type' => 'payment',
            'status' => 'submitted', 'amount_rsd' => 5000, 'payment_method' => 'bank_transfer',
            'paid_at' => now(), 'submitted_by' => $this->buyer->id,
        ]);
    }

    public function test_buyer_and_guest_cannot_open_the_queue(): void
    {
        $this->get(route('admin.payments.pending'))->assertRedirect();
        $this->actingAs($this->buyer)->get(route('admin.payments.pending'))->assertForbidden();
    }

    public function test_supplier_admin_sees_own_pending_payment_and_superadmin_sees_all(): void
    {
        $this->actingAs($this->supplier)->get(route('admin.payments.pending'))
            ->assertOk()->assertSee('UPL-PPQ-1')->assertSee('APC-PPQ-1')->assertSee('Potvrdi uplatu UPL-PPQ-1');
        $this->actingAs($this->superadmin)->get(route('admin.payments.pending'))->assertOk()->assertSee('UPL-PPQ-1');
    }

    public function test_other_admin_does_not_see_a_foreign_payment_and_resolved_ones_leave_the_queue(): void
    {
        $this->actingAs($this->otherAdmin)->get(route('admin.payments.pending'))->assertOk()->assertDontSee('UPL-PPQ-1');
        $this->payment->update(['status' => 'rejected']);
        $this->actingAs($this->supplier)->get(route('admin.payments.pending'))->assertOk()->assertDontSee('UPL-PPQ-1');
    }

    public function test_confirm_from_the_queue_verifies_through_the_existing_service(): void
    {
        $this->actingAs($this->supplier)->from(route('admin.payments.pending'))
            ->post(route('admin.orders.payments.verify', ['order' => $this->order->id, 'payment' => $this->payment->id]))
            ->assertRedirect(route('admin.payments.pending'));

        $this->payment->refresh();
        self::assertSame('verified', $this->payment->status);
        self::assertSame($this->supplier->id, (int) $this->payment->verified_by);
        self::assertSame(5000.0, (float) $this->order->fresh()->paid_total_rsd);
    }

    public function test_reject_from_the_queue_requires_a_reason_and_stores_it(): void
    {
        $url = route('admin.orders.payments.reject', ['order' => $this->order->id, 'payment' => $this->payment->id]);
        $this->actingAs($this->supplier)->from(route('admin.payments.pending'))->post($url, [])->assertSessionHasErrors('reason');
        self::assertSame('submitted', $this->payment->fresh()->status);

        $this->actingAs($this->supplier)->from(route('admin.payments.pending'))->post($url, ['reason' => 'Iznos se ne poklapa'])
            ->assertRedirect(route('admin.payments.pending'));
        $this->payment->refresh();
        self::assertSame(['rejected', 'Iznos se ne poklapa'], [$this->payment->status, $this->payment->rejection_reason]);
    }

    public function test_foreign_admin_cannot_confirm_a_payment_of_another_supplier(): void
    {
        $this->actingAs($this->otherAdmin)
            ->post(route('admin.orders.payments.verify', ['order' => $this->order->id, 'payment' => $this->payment->id]))
            ->assertNotFound();
        self::assertSame('submitted', $this->payment->fresh()->status);
    }

    public function test_api_rejects_guest_and_buyer(): void
    {
        $this->getJson('/api/v1/admin/payments/pending')->assertUnauthorized();
        $this->getJson('/api/v1/commissions/statement.pdf?month='.now()->format('Y-m'))->assertUnauthorized();
        $this->getJson('/api/v1/commissions/payouts/1.pdf')->assertUnauthorized();

        Sanctum::actingAs($this->buyer, ['*']);
        $this->getJson('/api/v1/admin/payments/pending')->assertForbidden();
    }

    public function test_api_scope_matches_the_web_queue(): void
    {
        foreach ([$this->supplier, $this->superadmin] as $actor) {
            Sanctum::actingAs($actor, ['*']);
            $this->getJson('/api/v1/admin/payments/pending')->assertOk()
                ->assertJsonPath('meta.total', 1)
                ->assertJsonPath('data.0.payment_number', 'UPL-PPQ-1')
                ->assertJsonPath('data.0.order.id', $this->order->id);
        }

        Sanctum::actingAs($this->otherAdmin, ['*']);
        $this->getJson('/api/v1/admin/payments/pending')->assertOk()->assertJsonPath('meta.total', 0)->assertJsonCount(0, 'data');

        $this->payment->update(['status' => 'rejected']);
        Sanctum::actingAs($this->supplier, ['*']);
        $this->getJson('/api/v1/admin/payments/pending')->assertOk()->assertJsonPath('meta.total', 0);
    }

    private function user(string $name, string $role): User
    {
        return User::query()->create([
            'role_id' => Role::query()->where('slug', $role)->valueOrFail('id'),
            'user_group_id' => $role === 'user' ? 1 : null,
            'username' => 'ppq-'.$name, 'email' => 'ppq-'.$name.'@example.test',
            'password_hash' => Hash::make('DisposableOnlyPpq1!'), 'status' => 'active',
        ]);
    }
}
