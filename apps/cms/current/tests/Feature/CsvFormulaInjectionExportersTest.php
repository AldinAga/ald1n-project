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

    public function test_helper_neutralises_invisible_prefixes_and_fullwidth_triggers(): void
    {
        foreach ([' =1+1', "\n=1+1", "\u{00A0}=1+1", "\u{200B}=1+1", "\u{FEFF}=1+1", "  \t @SUM1",
            "\u{FF1D}1+1", "\u{FF0B}1", "\u{FF0D}1", "\u{FF20}SUM1", "\u{2212}1+1", '-1e5', '--1', "-1\n", '-1 2', '-2+3'] as $text) {
            self::assertSame("'".$text, CsvSafe::cell($text), json_encode($text));
        }
        foreach (['-1.234,50', '-1,234.50', '-1 234,50', "-1\u{00A0}234,50", '-.5', '-,5', '-1.234', '-12.345.678,90', 'a =b', ' obican', "'=1"] as $plain) {
            self::assertSame($plain, CsvSafe::cell($plain), $plain);
        }
    }

    public function test_every_fputcsv_call_in_app_disables_the_escape_character(): void
    {
        $offenders = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path('app'), \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $src = (string) file_get_contents($file->getPathname());
            $offset = 0;
            while (($pos = strpos($src, 'fputcsv(', $offset)) !== false) {
                $offset = $pos + 8;
                $depth = 1;
                $quote = null;
                for ($i = $offset, $n = strlen($src); $i < $n && $depth > 0; $i++) {
                    $c = $src[$i];
                    if ($quote !== null) {
                        if ($c === '\\') {
                            $i++;
                        } elseif ($c === $quote) {
                            $quote = null;
                        }
                    } elseif ($c === "'" || $c === '"') {
                        $quote = $c;
                    } elseif ($c === '(') {
                        $depth++;
                    } elseif ($c === ')') {
                        $depth--;
                    }
                }
                $call = substr($src, $offset, $i - $offset - 1);
                if (preg_match('/,\s*\'"\',\s*\'\'\s*$/', $call) !== 1) {
                    $offenders[] = $file->getFilename().': fputcsv('.substr(trim($call), 0, 60);
                }
            }
        }

        self::assertSame([], $offenders, 'fputcsv mora imati escape parametar \'\' (npr. , \';\', \'"\', \'\').');
    }

    public function test_backslash_quote_breakout_payload_cannot_create_a_formula_cell(): void
    {
        [$super, $order] = $this->fixture();
        $payload = 'a\\";=1+1;"';
        $order->update(['shipping_city' => $payload, 'shipping_full_name' => $payload]);
        Product::query()->update(['name' => $payload]);
        ReceivableCase::query()->create(['order_id' => $order->id, 'case_number' => 'CASE-B', 'status' => 'monitoring', 'created_by' => $super->id]);
        AuditLog::query()->create([
            'user_id' => $super->id, 'action' => 'x', 'level' => 'info', 'subject' => 's', 'metadata_json' => ['m' => $payload],
            'ip_address' => '203.0.113.7', 'user_agent' => 'Mozilla', 'created_at' => now(),
        ]);

        // Izvozi su pod throttle:exports, pa API ide u poseban test.
        foreach (['admin.reports.orders.csv', 'admin.reports.inventory.csv', 'admin.receivables.csv', 'admin.audit.csv'] as $name) {
            $this->assertNoFormulaCells($this->body($this->actingAs($super)->get(route($name))), $name);
        }
    }

    public function test_backslash_quote_breakout_payload_in_api_inventory_export(): void
    {
        [$super] = $this->fixture();
        Product::query()->update(['name' => 'a\\";=1+1;"']);
        $this->assertNoFormulaCells($this->body($this->actingAs($super)->get(route('admin.inventory.csv'))), 'web inventory');
        Sanctum::actingAs($super, ['*']);

        $this->assertNoFormulaCells($this->body($this->get(route('api.v1.admin.inventory.csv'))), 'api inventory');
    }

    public function test_audit_security_and_legacy_sources_and_api_audit_events_are_neutralised(): void
    {
        [$super] = $this->fixture();
        $payload = 'a\\";=1+1;"';
        \App\Models\SecurityEvent::query()->create([
            'user_id' => $super->id, 'event_type' => '=EVT1', 'severity' => 'info', 'request_id' => '@REQ1', 'route_name' => '+ROUTE1',
            'method' => 'GET', 'ip_address' => '203.0.113.7', 'user_agent' => 'Mozilla', 'context_json' => ['m' => $payload], 'created_at' => now(),
        ]);
        \App\Models\LegacyAuditLog::query()->create([
            'user_id' => $super->id, 'action' => '=LEGACY1', 'entity_type' => '@ENT1', 'entity_id' => 1,
            'old_values' => ['m' => $payload], 'new_values' => ['m' => $payload], 'ip_address' => '203.0.113.7', 'user_agent' => 'Mozilla', 'created_at' => now(),
        ]);

        $security = $this->body($this->actingAs($super)->get(route('admin.audit.csv', ['source' => 'security'])));
        $this->assertNeutralised($security, '=EVT1');
        $this->assertNoFormulaCells($security, 'security');

        $legacy = $this->body($this->actingAs($super)->get(route('admin.audit.csv', ['source' => 'legacy'])));
        $this->assertNeutralised($legacy, '=LEGACY1');
        $this->assertNoFormulaCells($legacy, 'legacy');

        Sanctum::actingAs($super, ['*']);
        $api = $this->body($this->get(route('api.v1.admin.audit-events.csv')));
        $this->assertNeutralised($api, '=EVT1');
        $this->assertNoFormulaCells($api, 'api audit');
    }

    public function test_whole_exported_row_keeps_money_numeric_and_exact_bytes(): void
    {
        [$super] = $this->fixture();

        $csv = $this->body($this->actingAs($super)->get(route('admin.reports.orders.csv')));
        $lines = explode("\n", rtrim($csv, "\n"));

        self::assertSame("\xEF\xBB\xBF\"Broj porudžbine\";Datum;Korisnik;E-mail;\"Odgovorno lice / kanal\";Status;Plaćanje;\"Iznos RSD\";\"Provizija EUR\";Grad", $lines[0]);
        self::assertCount(2, $lines);
        self::assertMatchesRegularExpression(
            "/^CSV-ORDER-1;\"\\d{2}\\.\\d{2}\\.\\d{4} \\d{2}:\\d{2}\";'=BUYER1;csv-buyer@test\\.local;Super;new;pending;12500\\.00;0\\.00;'=CITY1\$/",
            $lines[1],
        );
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

    /** Parsira izlaz kao Excel (bez escape karaktera) i tvrdi da nijedna ćelija ne počinje okidačem. */
    private function assertNoFormulaCells(string $csv, string $label): void
    {
        $h = fopen('php://temp', 'w+');
        fwrite($h, preg_replace('/^\xEF\xBB\xBF/', '', $csv));
        rewind($h);
        while (($row = fgetcsv($h, 0, ';', '"', '')) !== false) {
            foreach ($row as $cell) {
                $trimmed = preg_replace('/^[\s\x{00A0}\x{200B}\x{FEFF}]+/u', '', (string) $cell);
                self::assertDoesNotMatchRegularExpression('/^[=+@\x{FF1D}\x{FF0B}\x{FF20}]/u', $trimmed, $label.': '.$cell);
                if (str_starts_with($trimmed, '-') && preg_match('/^-[\d.,\s]+$/', $trimmed) !== 1) {
                    self::fail($label.': '.$cell);
                }
            }
        }
        fclose($h);
    }

    private function assertNeutralised(string $csv, string $payload): void
    {
        self::assertStringContainsString("'".$payload, $csv);
        self::assertDoesNotMatchRegularExpression('/(^|;)"?'.preg_quote($payload, '/').'/m', $csv);
    }
}
