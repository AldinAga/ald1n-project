<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\Api\V1\Admin\CustomerPortalController;
use App\Models\AfterSalesCase;
use App\Models\AuditLog;
use App\Models\CustomerCrmNote;
use App\Models\Order;
use App\Models\PortalConversation;
use App\Models\PortalMessage;
use App\Models\PortalOrderLinkHistory;
use App\Models\Product;
use App\Models\ProductWarranty;
use App\Models\Role;
use App\Models\User;
use App\Services\Customer360Service;
use App\Services\CustomerPortalAdminService;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Port of bin/customer-360-contract-smoke.php (audit CMS-01):
 * Customer360Service and CustomerPortalAdminService CRM-note contract.
 */
final class Customer360ContractTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private User $admin;
    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        $this->customer = $this->makeUser('c360-main', 'user');
        $this->admin = $this->makeUser('c360-admin', 'admin');
        // Reads are supplier scoped; the aggregate contract is asserted as the SuperAdministrator, who sees every order.
        $this->super = $this->makeUser('c360-super', 'superadmin');
    }

    private function makeUser(string $username, string $role): User
    {
        return User::query()->create([
            'role_id' => Role::query()->where('slug', $role)->valueOrFail('id'),
            'user_group_id' => 1,
            'username' => $username,
            'email' => $username.'@example.invalid',
            'password_hash' => Hash::make('Secret123!'),
            'status' => 'active',
        ]);
    }

    private function makeOrder(string $number, ?int $userId, float $subtotal, float $paid, string $status, string $createdAt, bool $archived = false): Order
    {
        $order = Order::query()->create([
            'source_system' => 'laravel',
            'order_number' => $number,
            'user_id' => $userId,
            'status' => $status,
            'shipping_full_name' => 'C360 Buyer',
            'shipping_address' => 'Test Street 1',
            'shipping_city' => 'Beograd',
            'shipping_postal_code' => '11000',
            'shipping_phone' => 'C360',
            'subtotal_rsd' => $subtotal,
            'paid_total_rsd' => $paid,
            'payment_method' => 'bank_transfer',
            'payment_status' => 'pending',
            'payment_state' => 'unpaid',
        ]);
        $order->forceFill([
            'archived_at' => $archived ? now() : null,
            'cancelled_at' => $status === 'cancelled' ? now() : null,
            'created_at' => Carbon::parse($createdAt),
            'updated_at' => Carbon::parse($createdAt),
        ])->save();

        return $order;
    }

    // --- model / schema / route contract -------------------------------------------------

    public function test_crm_note_model_and_schema_contract(): void
    {
        self::assertTrue(Schema::hasTable('customer_crm_notes'));
        self::assertFalse(Schema::hasColumn('customer_crm_notes', 'deleted_at'));
        self::assertTrue(method_exists(User::class, 'crmNotes'));

        $userRelation = (new User())->crmNotes();
        self::assertInstanceOf(HasMany::class, $userRelation);
        self::assertSame('user_id', $userRelation->getForeignKeyName());

        $model = new CustomerCrmNote();
        self::assertSame('customer_crm_notes', $model->getTable());
        self::assertSame(['user_id', 'author_user_id', 'body'], $model->getFillable());
        $casts = $model->getCasts();
        self::assertSame('integer', $casts['user_id'] ?? null);
        self::assertSame('integer', $casts['author_user_id'] ?? null);
        self::assertInstanceOf(BelongsTo::class, $model->customer());
        self::assertSame('user_id', $model->customer()->getForeignKeyName());
        self::assertInstanceOf(BelongsTo::class, $model->author());
        self::assertSame('author_user_id', $model->author()->getForeignKeyName());
        self::assertNotContains(SoftDeletes::class, class_uses_recursive(CustomerCrmNote::class));
    }

    public function test_no_crm_note_update_delete_or_parallel_crm_routes_exist(): void
    {
        $routesSource = (string) file_get_contents(base_path('routes/api.php'));

        self::assertStringNotContainsString('customer-portal.users.crm-notes.update', $routesSource);
        self::assertStringNotContainsString('customer-portal.users.crm-notes.destroy', $routesSource);
        self::assertStringNotContainsString("Route::prefix('crm')", $routesSource);
        self::assertStringNotContainsString('Route::prefix("crm")', $routesSource);
    }

    public function test_service_source_contract(): void
    {
        self::assertTrue(method_exists(Customer360Service::class, 'build'));
        self::assertTrue(method_exists(Customer360Service::class, 'unlinkedBuyers'));

        $source = (string) file_get_contents(base_path('app/Services/Customer360Service.php'));
        self::assertStringContainsString('TIMELINE_LIMIT = 50', $source);
        foreach (["'gross_profit", "'net_contribution", "'ltv'", "'gmroi'"] as $placeholder) {
            self::assertStringNotContainsString($placeholder, $source, 'profitability placeholder '.$placeholder);
        }
    }

    public function test_admin_endpoints_and_routes_contract(): void
    {
        $controllerSource = (string) file_get_contents(base_path('app/Http/Controllers/Api/V1/Admin/CustomerPortalController.php'));
        self::assertTrue(method_exists(CustomerPortalAdminService::class, 'appendCrmNote'));
        self::assertTrue(method_exists(CustomerPortalController::class, 'storeCrmNote'));
        self::assertTrue(method_exists(CustomerPortalController::class, 'unlinkedBuyers'));
        self::assertStringContainsString("'customer_360' => \$customer360->build(\$user, \$request->user())", $controllerSource);
        foreach (["'customer' =>", "'orders' =>", "'order_search' =>", "'active_web_sessions' =>", "'conversations' =>", "'status_labels' =>"] as $legacyKey) {
            self::assertStringContainsString($legacyKey, $controllerSource, 'legacy detail key '.$legacyKey);
        }
        $start = strpos($controllerSource, 'public function storeCrmNote(');
        $end = strpos($controllerSource, 'public function invite(');
        self::assertNotFalse($start);
        self::assertNotFalse($end);
        self::assertGreaterThan($start, $end);
        self::assertStringContainsString('], 201);', substr($controllerSource, $start, $end - $start));

        $routes = app('router')->getRoutes();
        $note = $routes->getByName('api.v1.admin.customer-portal.users.crm-notes.store');
        $unlinked = $routes->getByName('api.v1.admin.customer-portal.unlinked-buyers.index');
        $link = $routes->getByName('api.v1.admin.customer-portal.users.orders.link');

        self::assertNotNull($note);
        self::assertStringEndsWith('admin/customer-portal/users/{user}/crm-notes', $note->uri());
        self::assertContains('permission:system.manage_users', $note->gatherMiddleware());
        self::assertContains('throttle:admin-write', $note->gatherMiddleware());
        self::assertNotNull($unlinked);
        self::assertStringEndsWith('admin/customer-portal/unlinked-buyers', $unlinked->uri());
        self::assertContains('permission:system.manage_users', $unlinked->gatherMiddleware());
        self::assertNotNull($link);
        self::assertStringEndsWith('admin/customer-portal/users/{user}/orders/link', $link->uri());
    }

    // --- Customer360Service aggregates ---------------------------------------------------

    /** @return array{orderOne:Order,unlinked:Order,archivedUnlinked:Order} */
    private function seedAggregateFixture(): array
    {
        $orderOne = $this->makeOrder('C360-Q1', $this->customer->id, 1000.0, 200.0, 'processing', '2026-09-01 10:00:00');
        $this->makeOrder('C360-Q2', $this->customer->id, 500.0, 800.0, 'processing', '2026-09-02 11:00:00');
        $this->makeOrder('C360-CANCELLED', $this->customer->id, 700.0, 0.0, 'cancelled', '2026-09-03 12:00:00');
        $this->makeOrder('C360-ARCHIVED', $this->customer->id, 900.0, 0.0, 'processing', '2026-09-04 13:00:00', true);
        $unlinked = $this->makeOrder('C360-UNLINKED', null, 1234.0, 0.0, 'new', '2026-09-05 14:00:00');
        $archivedUnlinked = $this->makeOrder('C360-UNLINKED-ARCHIVED', null, 4321.0, 0.0, 'new', '2026-09-06 15:00:00', true);

        CustomerCrmNote::query()->create([
            'user_id' => $this->customer->id,
            'author_user_id' => $this->admin->id,
            'body' => 'C360 transaction CRM note',
        ]);
        PortalOrderLinkHistory::query()->create([
            'order_id' => $orderOne->id,
            'from_user_id' => null,
            'to_user_id' => $this->customer->id,
            'changed_by' => $this->admin->id,
            'reason' => 'C360 transaction link',
            'created_at' => now(),
        ]);
        AfterSalesCase::query()->create([
            'case_number' => 'C360-CASE',
            'order_id' => $orderOne->id,
            'opened_by' => $this->customer->id,
            'assigned_to' => $this->admin->id,
            'case_type' => 'complaint',
            'priority' => 'normal',
            'status' => 'open',
            'subject' => 'C360 case',
            'description' => 'Customer360 fixture',
        ]);
        $conversation = PortalConversation::query()->create([
            'user_id' => $this->customer->id,
            'order_id' => $orderOne->id,
            'assigned_to' => $this->admin->id,
            'created_by' => $this->customer->id,
            'subject' => 'C360 conversation',
            'status' => 'waiting_staff',
            'priority' => 'normal',
            'last_message_at' => now(),
        ]);
        PortalMessage::query()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $this->customer->id,
            'visibility' => 'public',
            'body' => 'C360 unread customer message',
            'sent_at' => now(),
            'read_by_customer_at' => now(),
            'read_by_staff_at' => null,
            'created_at' => now(),
        ]);

        $product = Product::query()->create([
            'sku' => 'C360-SKU', 'slug' => 'c360-sku', 'name' => 'C360 warranty product',
            'description' => 'fixture', 'price_amount' => 1000, 'price_currency' => 'RSD',
            'stock_quantity' => 1, 'status' => 'active', 'created_by' => $this->admin->id,
        ]);
        $item = $orderOne->items()->create([
            'product_id' => $product->id, 'product_sku' => $product->sku, 'product_name' => $product->name,
            'quantity' => 1, 'unit_price_original' => 1000, 'original_currency' => 'RSD',
            'unit_price_rsd' => 1000, 'line_total_rsd' => 1000,
        ]);
        ProductWarranty::query()->create([
            'warranty_number' => 'C360-WAR',
            'order_id' => $orderOne->id,
            'order_item_id' => $item->id,
            'product_id' => $product->id,
            'user_id' => $this->customer->id,
            'status' => 'active',
            'starts_at' => today()->subDay(),
            'expires_at' => today()->addYear(),
            'duration_months' => 12,
            'quantity' => 1,
            'serial_numbers_json' => [],
            'product_sku_snapshot' => $product->sku,
            'product_name_snapshot' => $product->name,
            'customer_name_snapshot' => $this->customer->displayName(),
            'terms_snapshot' => 'C360 transaction warranty',
            'created_by' => $this->admin->id,
        ]);

        return ['orderOne' => $orderOne, 'unlinked' => $unlinked, 'archivedUnlinked' => $archivedUnlinked];
    }

    public function test_build_summary_aggregates_and_timeline(): void
    {
        $this->seedAggregateFixture();
        $result = (new Customer360Service())->build($this->customer, $this->super);
        $summary = $result['summary'];

        self::assertSame(2, $summary['orders_count'], 'excludes cancelled and archived orders');
        self::assertEqualsWithDelta(1500.0, (float) $summary['lifetime_revenue_rsd'], 0.001);
        self::assertEqualsWithDelta(750.0, (float) $summary['average_order_value_rsd'], 0.001);
        self::assertEqualsWithDelta(800.0, (float) $summary['outstanding_rsd'], 0.001, 'overpaid order clamps at zero');
        self::assertIsString($summary['last_purchase_at']);
        self::assertStringStartsWith('2026-09-02', $summary['last_purchase_at']);
        self::assertSame(1, $summary['active_after_sales_count']);
        self::assertSame(1, $summary['active_warranties_count']);
        self::assertSame(1, $summary['open_conversations_count']);
        self::assertSame(1, $summary['unread_staff_messages_count']);

        $timeline = $result['timeline'];
        self::assertLessThanOrEqual(50, count($timeline));
        $keys = ['type', 'occurred_at', 'title', 'summary', 'order_id', 'conversation_id', 'after_sales_case_id', 'actor'];
        foreach ($timeline as $event) {
            self::assertSame($keys, array_keys($event));
        }
        $types = collect($timeline)->pluck('type');
        foreach (['order', 'order_link', 'crm_note', 'after_sales', 'conversation'] as $type) {
            self::assertTrue($types->contains($type), 'timeline merges '.$type);
        }
        self::assertTrue(collect($result['crm_notes'])->contains(
            static fn (array $note): bool => str_contains((string) ($note['body'] ?? ''), 'C360 transaction CRM note')
        ));
    }

    public function test_build_for_customer_without_orders_is_zeroed(): void
    {
        $empty = (new Customer360Service())->build($this->makeUser('c360-empty', 'user'), $this->super)['summary'];

        self::assertSame(0, $empty['orders_count']);
        self::assertEqualsWithDelta(0.0, (float) $empty['average_order_value_rsd'], 0.001);
        self::assertArrayHasKey('last_purchase_at', $empty);
        self::assertNull($empty['last_purchase_at']);
    }

    public function test_unlinked_buyers_returns_canonical_facts_only(): void
    {
        $fixture = $this->seedAggregateFixture();

        $candidates = (new Customer360Service())->unlinkedBuyers($this->super, 'C360', 50);
        $ids = $candidates->pluck('id')->map(static fn ($id): int => (int) $id);

        self::assertTrue($ids->contains((int) $fixture['unlinked']->id), 'includes operational user_id null order');
        self::assertFalse($ids->contains((int) $fixture['orderOne']->id), 'excludes linked order');
        self::assertFalse($ids->contains((int) $fixture['archivedUnlinked']->id), 'excludes archived order');
        self::assertNotEmpty($candidates);
        foreach ($candidates as $candidate) {
            foreach (['suggested_user_id', 'match_score', 'confidence', 'user_id'] as $inferred) {
                self::assertArrayNotHasKey($inferred, $candidate);
            }
            self::assertSame(['id', 'number', 'status', 'name', 'email', 'phone', 'subtotal_rsd', 'created_at'], array_keys($candidate));
        }
    }

    // --- CustomerPortalAdminService::appendCrmNote ---------------------------------------

    public function test_append_crm_note_trims_records_author_and_audits_without_body(): void
    {
        $portal = app(CustomerPortalAdminService::class);
        $trimmed = 'C360T3 CRM note';
        $before = CustomerCrmNote::query()->where('user_id', $this->customer->id)->count();

        $note = $portal->appendCrmNote($this->customer, '  '.$trimmed.'  ', $this->admin);

        self::assertSame($before + 1, CustomerCrmNote::query()->where('user_id', $this->customer->id)->count());
        self::assertSame($trimmed, $note->body);
        self::assertSame((int) $this->customer->id, (int) $note->user_id);
        self::assertSame((int) $this->admin->id, (int) $note->author_user_id);

        $audit = AuditLog::query()
            ->where('action', 'customer_crm.note_created')
            ->where('auditable_id', $note->id)
            ->latest('id')
            ->first();
        self::assertInstanceOf(AuditLog::class, $audit);
        self::assertSame((int) $this->admin->id, (int) $audit->user_id);
        $metadata = is_array($audit->metadata_json) ? $audit->metadata_json : [];
        self::assertSame((int) $this->customer->id, (int) ($metadata['customer_id'] ?? 0));
        self::assertSame((int) $note->id, (int) ($metadata['note_id'] ?? 0));
        self::assertSame(mb_strlen($trimmed), (int) ($metadata['body_length'] ?? -1));
        $payload = json_encode([$audit->before_json, $audit->after_json, $audit->metadata_json], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        self::assertIsString($payload);
        self::assertStringNotContainsString($trimmed, $payload);
    }

    public function test_append_crm_note_rejects_short_long_and_non_customer(): void
    {
        $portal = app(CustomerPortalAdminService::class);

        foreach ([[$this->customer, ' x '], [$this->customer, str_repeat('x', 5001)], [$this->admin, 'non customer guard']] as [$target, $body]) {
            try {
                $portal->appendCrmNote($target, $body, $this->admin);
                self::fail('ValidationException expected');
            } catch (ValidationException) {
                self::addToAssertionCount(1);
            }
        }
        self::assertSame(0, CustomerCrmNote::query()->count());
    }
}
