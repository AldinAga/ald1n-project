<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\OrderCommission;
use App\Models\Product;
use App\Models\ReceivableCase;
use App\Models\Role;
use App\Models\User;
use App\Support\CsvSafe;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

/** Svi CSV izvozi moraju neutralisati ćelije koje počinju sa = + - @ (formula injection u Excelu/Sheets). */
final class CsvFormulaInjectionExportersTest extends TestCase
{
    use RefreshDatabase;

    public function test_helper_prefixes_text_only_and_keeps_numbers_and_negative_amounts(): void
    {
        foreach (['=1+1', '+7', '-2+3', '@SUM1', "\tx", "\rx"] as $text) {
            self::assertSame("'".$text, CsvSafe::cell($text));
        }
        foreach (['-123.45', '-1,50', '-7', 'Običan', '', 'a=b'] as $plain) {
            self::assertSame($plain, CsvSafe::cell($plain));
        }
        self::assertSame(-5, CsvSafe::cell(-5));
        self::assertSame(-5.5, CsvSafe::cell(-5.5));
        self::assertNull(CsvSafe::cell(null));
        self::assertSame(["'=A1", 3, '-9.00'], CsvSafe::row(['=A1', 3, '-9.00']));
    }

    public function test_order_payment_and_inventory_report_exports_neutralise_hostile_cells(): void
    {
        [$super, $order] = $this->fixture();

        $orders = $this->body($this->actingAs($super)->get(route('admin.reports.orders.csv')));
        foreach (['=CITY1', '=BUYER1'] as $p) {
            $this->assertNeutralised($orders, $p);
        }

        $payments = $this->body($this->actingAs($super)->get(route('admin.reports.payments.csv')));
        $this->assertNeutralised($payments, '=BUYER1');

        $inventory = $this->body($this->actingAs($super)->get(route('admin.reports.inventory.csv')));
        $this->assertNeutralised($inventory, '=SKU1');
        $this->assertNeutralised($inventory, '@NAME1');
    }

    public function test_api_inventory_export_neutralises_hostile_cells(): void
    {
        [$super] = $this->fixture();
        Sanctum::actingAs($super, ['*']);

        $csv = $this->body($this->get(route('api.v1.admin.inventory.csv')));

        $this->assertNeutralised($csv, '=SKU1');
        $this->assertNeutralised($csv, '@NAME1');
    }

    public function test_receivables_export_neutralises_hostile_cells(): void
    {
        [$super, $order] = $this->fixture();
        ReceivableCase::query()->create(['order_id' => $order->id, 'case_number' => '=CASE1', 'status' => 'monitoring', 'created_by' => $super->id]);

        $csv = $this->body($this->actingAs($super)->get(route('admin.receivables.csv')));

        $this->assertNeutralised($csv, '=CASE1');
        $this->assertNeutralised($csv, '=SHIPNAME1');
    }

    public function test_commission_export_neutralises_hostile_cells(): void
    {
        [$super, $order] = $this->fixture();
        OrderCommission::query()->create([
            'order_id' => $order->id, 'user_id' => $order->user_id, 'total_eur' => 10, 'status' => 'pending',
            'status_note' => '@NOTE1', 'payment_reference' => '=REF1',
        ]);

        $csv = $this->body($this->actingAs($super)->get(route('admin.commissions.csv')));

        $this->assertNeutralised($csv, '@NOTE1');
        $this->assertNeutralised($csv, '=REF1');
    }

    public function test_management_report_export_neutralises_hostile_segment_label(): void
    {
        $this->fixture();
        $super = User::query()->where('username', 'csv-super')->sole();

        $csv = $this->body($this->actingAs($super)->get(route('admin.reports.management.csv', ['scope' => 'all', 'group_by' => 'product'])));

        $this->assertNeutralised($csv, '=ITEM1');
    }

    public function test_audit_log_export_neutralises_hostile_cells(): void
    {
        [$super] = $this->fixture();
        AuditLog::query()->create([
            'user_id' => $super->id, 'action' => '=ACTION1', 'level' => 'info', 'subject' => '@SUBJECT1',
            'ip_address' => '203.0.113.7', 'user_agent' => 'Mozilla', 'created_at' => now(),
        ]);

        $csv = $this->body($this->actingAs($super)->get(route('admin.audit.csv')));

        $this->assertNeutralised($csv, '=ACTION1');
        $this->assertNeutralised($csv, '@SUBJECT1');
    }

    public function test_normal_data_is_exported_unchanged(): void
    {
        [$super] = $this->fixture();
        Product::query()->create($this->productAttributes('OK-1', 'Običan naziv', $super));

        $csv = $this->body($this->actingAs($super)->get(route('admin.reports.inventory.csv')));

        self::assertStringContainsString('OK-1;"Običan naziv";', $csv);
        self::assertStringNotContainsString("'Običan", $csv);
    }

    /** @return array{0:User,1:Order} */
    private function fixture(): array
    {
        $this->seed(CoreAccessSeeder::class);
        $super = User::query()->create([
            'role_id' => Role::query()->where('slug', 'superadmin')->valueOrFail('id'), 'username' => 'csv-super',
            'email' => 'csv-super@test.local', 'password_hash' => Hash::make('Secret123!'), 'status' => 'active',
        ]);
        $buyer = User::query()->create([
            'role_id' => Role::query()->where('slug', 'user')->valueOrFail('id'), 'user_group_id' => 1, 'username' => 'csv-buyer',
            'email' => 'csv-buyer@test.local', 'first_name' => '=BUYER1', 'password_hash' => Hash::make('Secret123!'), 'status' => 'active',
        ]);
        $product = Product::query()->create($this->productAttributes('=SKU1', '@NAME1', $super));
        $order = Order::query()->create([
            'source_system' => 'laravel', 'order_number' => 'CSV-ORDER-1', 'user_id' => $buyer->id, 'supplier_user_id' => $super->id,
            'supplier_name_snapshot' => 'Super', 'supplier_role_snapshot' => 'SuperAdministrator',
            'status' => 'new', 'inventory_state' => 'reserved',
            'shipping_full_name' => '=SHIPNAME1', 'shipping_address' => 'Adresa 1',
            'shipping_city' => '=CITY1', 'shipping_postal_code' => '11000', 'shipping_phone' => '0600000000',
            'subtotal_rsd' => 12500, 'eur_rsd_rate' => 117.78, 'payment_method' => 'deferred_payment',
            'payment_status' => 'pending', 'payment_state' => 'unpaid', 'paid_total_rsd' => 0,
            'payment_due_at' => now()->addMonth(),
        ]);
        $order->items()->create([
            'product_id' => $product->id, 'product_sku' => $product->sku, 'product_name' => '=ITEM1',
            'quantity' => 1, 'unit_price_original' => 12500, 'original_currency' => 'RSD',
            'unit_price_rsd' => 12500, 'line_total_rsd' => 12500,
        ]);

        return [$super, $order];
    }

    /** @return array<string,mixed> */
    private function productAttributes(string $sku, string $name, User $creator): array
    {
        return [
            'sku' => $sku, 'name' => $name, 'slug' => strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $sku)), 'price_amount' => 1,
            'price_currency' => 'EUR', 'description' => 'o', 'stock_quantity' => 1, 'low_stock_threshold' => 1,
            'status' => 'active', 'created_by' => $creator->id, 'updated_by' => $creator->id,
        ];
    }

    private function body(\Illuminate\Testing\TestResponse $response): string
    {
        $response->assertOk();

        return $response->baseResponse instanceof StreamedResponse ? $response->streamedContent() : (string) $response->getContent();
    }

    private function assertNeutralised(string $csv, string $payload): void
    {
        self::assertStringContainsString("'".$payload, $csv);
        self::assertDoesNotMatchRegularExpression('/(^|;)"?'.preg_quote($payload, '/').'/m', $csv);
    }
}
