<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AfterSalesCase;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\ReceivableCase;
use App\Models\Role;
use App\Models\User;
use App\Services\AfterSalesAccessService;
use App\Services\OrderOperationalService;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Reassigning an order hands its open receivable and after-sales cases to the new supplier.
 * Author: Ald1n <https://ald1n.com>
 */
final class OrderReassignOpenCasesTest extends TestCase
{
    use RefreshDatabase;

    private User $super;
    private User $old;
    private User $new;
    private User $third;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        $this->super = $this->person('superadmin');
        $this->old = $this->person('admin');
        $this->new = $this->person('admin');
        $this->third = $this->person('admin');
    }

    public function test_open_cases_of_the_old_supplier_follow_the_order(): void
    {
        $order = $this->order('ROC-1');
        $receivable = $this->receivable($order, 'ROC-R1', 'monitoring', $this->old);
        $open = $this->afterSales($order, 'ROC-A1', 'open', $this->old);
        $resolved = $this->afterSales($order, 'ROC-A2', 'resolved', $this->old);

        $this->reassign($order);

        foreach ([$receivable, $open, $resolved] as $case) {
            self::assertSame((int) $this->new->id, (int) $case->fresh()->assigned_to);
        }
        self::assertSame(3, AuditLog::query()->where('action', 'order.case_reassigned')->count());
        $access = app(AfterSalesAccessService::class);
        self::assertFalse($access->canView($open->fresh(), $this->old));
        self::assertTrue($access->canView($open->fresh(), $this->new));
    }

    public function test_closed_third_party_and_other_order_cases_are_left_alone(): void
    {
        $order = $this->order('ROC-2');
        $other = $this->order('ROC-3');
        $closedReceivable = $this->receivable($order, 'ROC-R2', 'closed', $this->old);
        $closed = $this->afterSales($order, 'ROC-A3', 'closed', $this->old);
        $thirds = $this->afterSales($order, 'ROC-A4', 'open', $this->third);
        $elsewhere = $this->afterSales($other, 'ROC-A5', 'open', $this->old);
        $elsewhereReceivable = $this->receivable($other, 'ROC-R3', 'monitoring', $this->old);

        $this->reassign($order);

        foreach ([$closedReceivable, $closed, $elsewhere, $elsewhereReceivable] as $case) {
            self::assertSame((int) $this->old->id, (int) $case->fresh()->assigned_to);
        }
        self::assertSame((int) $this->third->id, (int) $thirds->fresh()->assigned_to);
        self::assertSame(0, AuditLog::query()->where('action', 'order.case_reassigned')->count());
    }

    private function reassign(Order $order): void
    {
        app(OrderOperationalService::class)->reassign($order, $this->new, $this->super, 'Test predaje');
    }

    private function receivable(Order $order, string $number, string $status, User $assignee): ReceivableCase
    {
        return ReceivableCase::query()->create([
            'order_id' => $order->id, 'case_number' => $number, 'status' => $status,
            'collection_stage' => 0, 'assigned_to' => $assignee->id,
        ]);
    }

    private function afterSales(Order $order, string $number, string $status, User $assignee): AfterSalesCase
    {
        return AfterSalesCase::query()->create([
            'case_number' => $number, 'order_id' => $order->id, 'opened_by' => $this->super->id,
            'assigned_to' => $assignee->id, 'case_type' => 'complaint', 'priority' => 'normal',
            'status' => $status, 'subject' => 'Synthetic case', 'description' => 'Reassign fixture',
        ]);
    }

    private function order(string $number): Order
    {
        return Order::query()->create([
            'source_system' => 'laravel', 'order_number' => $number, 'supplier_user_id' => $this->old->id,
            'supplier_name_snapshot' => $this->old->displayName(), 'status' => 'new',
            'payment_method' => 'cash_on_delivery', 'payment_status' => 'pending',
            'shipping_full_name' => 'Synthetic Customer', 'shipping_address' => 'Test street 1',
            'shipping_city' => 'Test', 'shipping_postal_code' => '11000', 'shipping_phone' => '0600000000',
            'subtotal_rsd' => 1000, 'paid_total_rsd' => 0,
        ]);
    }

    private function person(string $role): User
    {
        static $n = 0;
        $n++;

        return User::query()->create([
            'role_id' => Role::query()->where('slug', $role)->valueOrFail('id'),
            'username' => 'roc-'.$role.'-'.$n, 'email' => 'roc-'.$role.'-'.$n.'@example.test',
            'password_hash' => Hash::make('TestOnlyROC!'), 'status' => 'active',
        ]);
    }
}
