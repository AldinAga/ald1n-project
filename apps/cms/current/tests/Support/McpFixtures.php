<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Mcp\McpTokenService;
use App\Models\AfterSalesCase;
use App\Models\Order;
use App\Models\ProductWarranty;
use App\Models\OrderCommission;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\Product;
use App\Models\ReceivableCase;
use App\Models\Role;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Fixture za MCP testove: prepoznatljive vrijednosti u ličnim poljima i tajnama. */
trait McpFixtures
{
    /** Lični podaci kupca / narudžbe koji NE smiju izaći kad je mcp.redact_pii=true. */
    public const PII = [
        'PiiIme-Zlatko', 'PiiPrezime-Kovac', 'pii.kupac@tajna-posta.test', '+381600777111', 'Ulica Tajna 77',
        'PiiGrad-Nis', 'PII-SHIP-NAME', 'PII-SHIP-ADDR', 'PII-SHIP-PHONE', 'PII-SHIP-CITY', 'PII-AGENT-IME', 'PII-AGENT-PREZIME',
        'PII-SNAP-EMAIL', 'PII-SNAP-PHONE',
    ];

    /** Slobodan tekst: izlazi samo kao dužina, u oba režima. */
    public const FREE_TEXT = ['FREE-NOTE-KUPAC', 'FREE-COMPLETION-NOTE', 'FREE-PRODUCT-NOTES', 'FREE-PAY-REF', 'FREE-PAY-NOTE', 'FREE-COMM-NOTE', 'FREE-COMM-REF', 'FREE-MOVE-NOTE', 'FREE-RECV-NOTE', 'FREE-CASE-SUBJECT', 'FREE-CASE-DESC', 'FREE-CASE-RESOLUTION', 'FREE-VOID-REASON'];

    /** Tajne: ne smiju izaći nikad. */
    public const SECRETS = ['SECRET-ACCT-55501', 'SECRET-DISP-5550001', 'SECRET-PROOF-PATH', 'SECRET-PROOF-NAME', 'SECRET-IDEMPOTENCY', 'SECRET-IMG-PATH-/storage/'];

    protected User $super;
    protected User $customer;
    protected User $agent;
    protected string $customerPasswordHash = '';
    protected Product $product;
    protected Order $order;

    protected function makeUser(string $username, string $role, array $extra = []): User
    {
        return User::query()->create(array_merge([
            'role_id' => Role::query()->where('slug', $role)->valueOrFail('id'),
            'user_group_id' => $role === 'user' ? 1 : null,
            'username' => $username,
            'email' => $username.'@example.test',
            'password_hash' => Hash::make('Secret123!'),
            'status' => 'active',
        ], $extra));
    }

    protected function seedMcpFixture(): void
    {
        $this->super = $this->makeUser('mcp-owner', 'superadmin', ['first_name' => 'Vlasnik', 'last_name' => 'Sistema']);
        $this->customer = $this->makeUser('mcp-customer', 'customer', [
            'first_name' => 'PiiIme-Zlatko', 'last_name' => 'PiiPrezime-Kovac', 'email' => 'pii.kupac@tajna-posta.test',
            'phone' => '+381600777111', 'address' => 'Ulica Tajna 77', 'city' => 'PiiGrad-Nis', 'postal_code' => '18000',
        ]);
        $this->customerPasswordHash = (string) $this->customer->password_hash;
        $this->agent = $this->makeUser('mcp-agent', 'user', ['first_name' => 'PII-AGENT-IME', 'last_name' => 'PII-AGENT-PREZIME']);

        $this->product = Product::query()->create([
            'sku' => 'MCP-SKU-1', 'name' => 'MCP Testni artikal', 'slug' => 'mcp-testni-artikal', 'price_amount' => 15000,
            'price_currency' => 'RSD', 'description' => 'Javni opis artikla.', 'notes' => 'FREE-PRODUCT-NOTES',
            'stock_quantity' => 3, 'low_stock_threshold' => 5, 'status' => 'active', 'created_by' => $this->super->id,
            'purchase_price_rsd' => 9999, 'ean' => '3850000000011', 'supplier_code' => 'SUP-1',
        ]);
        DB::table('product_images')->insert([
            'product_id' => $this->product->id, 'file_path' => 'SECRET-IMG-PATH-/storage/a.jpg', 'original_filename' => 'a.jpg',
            'mime_type' => 'image/jpeg', 'file_size' => 1234, 'sort_order' => 0, 'is_primary' => true,
        ]);

        $this->order = Order::query()->create([
            'source_system' => 'laravel', 'order_number' => 'ORD-MCP0001', 'idempotency_key_hash' => 'SECRET-IDEMPOTENCY',
            'user_id' => $this->customer->id, 'supplier_user_id' => $this->agent->id, 'supplier_name_snapshot' => 'PII-AGENT-IME PII-AGENT-PREZIME',
            'supplier_email_snapshot' => 'PII-SNAP-EMAIL@x.test', 'supplier_phone_snapshot' => 'PII-SNAP-PHONE', 'supplier_role_snapshot' => 'SubAgent',
            'assigned_at' => now(), 'status' => 'confirmed', 'inventory_state' => 'reserved',
            'shipping_full_name' => 'PII-SHIP-NAME', 'shipping_address' => 'PII-SHIP-ADDR', 'shipping_city' => 'PII-SHIP-CITY',
            'shipping_postal_code' => '11000', 'shipping_phone' => 'PII-SHIP-PHONE', 'subtotal_rsd' => 30000,
            'customer_note' => 'FREE-NOTE-KUPAC', 'completion_note' => 'FREE-COMPLETION-NOTE',
            'payment_method' => 'bank_transfer', 'payment_status' => 'pending', 'payment_state' => 'partial', 'paid_total_rsd' => 10000,
            'payment_due_at' => now()->subDay(),
            'bank_account_number_snapshot' => 'SECRET-ACCT-55501', 'bank_account_number_display_snapshot' => 'SECRET-DISP-5550001',
        ]);
        OrderItem::query()->create([
            'order_id' => $this->order->id, 'product_id' => $this->product->id, 'product_sku' => $this->product->sku,
            'product_name' => $this->product->name, 'quantity' => 2, 'unit_price_original' => 15000,
            'original_currency' => 'RSD', 'unit_price_rsd' => 15000, 'line_total_rsd' => 30000,
        ]);
        OrderPayment::query()->create([
            'order_id' => $this->order->id, 'payment_number' => 'UPL-MCP-1', 'entry_type' => 'payment', 'status' => 'verified',
            'amount_rsd' => 10000, 'payment_method' => 'bank_transfer', 'paid_at' => now(), 'reference' => 'FREE-PAY-REF',
            'note' => 'FREE-PAY-NOTE', 'proof_path' => 'SECRET-PROOF-PATH', 'proof_original_name' => 'SECRET-PROOF-NAME',
            'submitted_by' => $this->super->id, 'verified_by' => $this->super->id, 'verified_at' => now(),
        ]);
        OrderCommission::query()->create([
            'order_id' => $this->order->id, 'user_id' => $this->agent->id, 'total_eur' => '20.00', 'status' => 'pending',
            'status_note' => 'FREE-COMM-NOTE', 'payment_reference' => 'FREE-COMM-REF',
        ]);
        StockMovement::query()->create([
            'event_key' => 'mcp-test-evt-1', 'product_id' => $this->product->id, 'user_id' => $this->super->id,
            'movement_type' => 'manual_adjustment', 'source' => 'admin_adjustment', 'quantity_change' => 3,
            'quantity_before' => 0, 'quantity_after' => 3, 'note' => 'FREE-MOVE-NOTE', 'metadata_json' => ['x' => 'SECRET-IDEMPOTENCY'],
        ]);
        ReceivableCase::query()->create([
            'order_id' => $this->order->id, 'case_number' => 'CASE-MCP-1', 'status' => 'monitoring',
            'internal_note' => 'FREE-RECV-NOTE', 'created_by' => $this->super->id,
        ]);
        DB::table('receivable_installments')->insert([
            'receivable_case_id' => ReceivableCase::query()->value('id'), 'sequence_no' => 1, 'due_at' => now()->subDays(3),
            'amount_rsd' => 20000, 'paid_amount_rsd' => 0, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    protected function mcpToken(?User $user = null): string
    {
        return app(McpTokenService::class)->issue($user ?? $this->super)->plainTextToken;
    }

    /** @param array<string,mixed> $params */
    protected function rpc(string $token, string $method, array $params = [], int $id = 1): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => $id, 'method' => $method, 'params' => $params], ['Authorization' => 'Bearer '.$token]);
    }

    /** @param array<string,mixed> $args */
    protected function callTool(string $token, string $name, array $args = []): \Illuminate\Testing\TestResponse
    {
        return $this->rpc($token, 'tools/call', ['name' => $name, 'arguments' => $args === [] ? new \stdClass() : $args]);
    }

    /** @return array<string,array<string,mixed>> sve alate sa svojim podrazumijevanim argumentima */
    protected function allToolCalls(): array
    {
        return [
            'catalog_search' => [],
            'catalog_get' => ['id' => $this->product->id],
            'orders_list' => [],
            'orders_get' => ['id' => $this->order->id],
            'customers_list' => [],
            'inventory_list' => [],
            'stock_movements_list' => [],
            'commissions_list' => [],
            'reports_management' => [],
            'receivables_list' => [],
            'audit_events_list' => [],
            'after_sales_list' => [],
            'warranties_list' => [],
            'subagent_sales' => ['period' => 'year', 'scope' => 'active'],
        ];
    }

    /** Odvojeno od seedMcpFixture: ostali MCP testovi ne očekuju slučaj i garanciju na narudžbi. */
    protected function seedAfterSalesFixture(): void
    {
        AfterSalesCase::query()->create([
            'case_number' => 'PS-MCP-1', 'order_id' => $this->order->id, 'opened_by' => $this->customer->id, 'case_type' => 'complaint',
            'priority' => 'normal', 'status' => 'open', 'subject' => 'FREE-CASE-SUBJECT', 'description' => 'FREE-CASE-DESC',
            'resolution_summary' => 'FREE-CASE-RESOLUTION', 'customer_name_snapshot' => 'PII-SHIP-NAME',
            'customer_phone_snapshot' => 'PII-SHIP-PHONE', 'customer_address_snapshot' => 'PII-SHIP-ADDR',
        ]);
        ProductWarranty::query()->create([
            'warranty_number' => 'GAR-MCP-1', 'order_id' => $this->order->id, 'order_item_id' => OrderItem::query()->value('id'),
            'product_id' => $this->product->id, 'user_id' => $this->customer->id, 'status' => 'active',
            'starts_at' => today()->subYear(), 'expires_at' => today()->addDays(10), 'duration_months' => 12,
            'customer_name_snapshot' => 'PII-SHIP-NAME', 'customer_address_snapshot' => 'PII-SHIP-ADDR',
            'customer_city_snapshot' => 'PII-SHIP-CITY', 'customer_phone_snapshot' => 'PII-SHIP-PHONE',
            'product_name_snapshot' => $this->product->name, 'void_reason' => 'FREE-VOID-REASON',
        ]);
    }
}
