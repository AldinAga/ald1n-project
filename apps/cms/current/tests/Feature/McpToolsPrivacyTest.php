<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mcp\FieldSpec;
use App\Mcp\Redactor;
use App\Mcp\ToolRegistry;
use App\Models\Order;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\Support\McpFixtures;
use Tests\TestCase;

final class McpToolsPrivacyTest extends TestCase
{
    use McpFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        config(['mcp.enabled' => true, 'mcp.redact_pii' => false]);
        $this->seedMcpFixture();
        $this->seedAfterSalesFixture();
    }

    /** @return array<string,string> alat => tijelo odgovora */
    private function callAll(string $token): array
    {
        $bodies = [];
        foreach ($this->allToolCalls() as $tool => $args) {
            $response = $this->callTool($token, $tool, $args)->assertOk();
            self::assertFalse($response->json('result.isError'), $tool.' mora raditi: '.$response->getContent());
            $bodies[$tool] = $response->getContent();
        }

        return $bodies;
    }

    public function test_every_tool_works_and_returns_data(): void
    {
        $bodies = $this->callAll($this->mcpToken());
        self::assertCount(14, $bodies);
        self::assertStringContainsString('PS-MCP-1', $bodies['after_sales_list']);
        self::assertStringContainsString('GAR-MCP-1', $bodies['warranties_list']);
        self::assertStringContainsString('"subagent_id":'.$this->customer->id, $bodies['subagent_sales']);
        self::assertStringContainsString('MCP-SKU-1', $bodies['catalog_search']);
        self::assertStringContainsString('MCP-SKU-1', $bodies['catalog_get']);
        self::assertStringContainsString('ORD-MCP0001', $bodies['orders_list']);
        self::assertStringContainsString('UPL-MCP-1', $bodies['orders_get']);
        self::assertStringContainsString('kupac #'.$this->customer->id, $bodies['customers_list']);
        self::assertStringContainsString('MCP-SKU-1', $bodies['inventory_list']);
        self::assertStringContainsString('manual_adjustment', $bodies['stock_movements_list']);
        self::assertMatchesRegularExpression('/"total_eur":"?20(\.00)?"?/', $bodies['commissions_list']);
        self::assertStringContainsString('revenue_rsd', $bodies['reports_management']);
        self::assertStringContainsString('CASE-MCP-1', $bodies['receivables_list']);
        self::assertStringContainsString('"overdue_installments":1', $bodies['receivables_list']);
        self::assertStringContainsString('mcp.tool_call', json_encode($this->callTool($this->mcpToken(), 'audit_events_list', [])->json()));
    }

    public function test_secrets_never_leave_in_either_mode(): void
    {
        $token = $this->mcpToken();
        foreach ([false, true] as $redact) {
            config(['mcp.redact_pii' => $redact]);
            foreach ($this->callAll($token) as $tool => $body) {
                foreach (self::SECRETS as $secret) {
                    self::assertStringNotContainsString($secret, $body, "$tool/$secret (redact=".var_export($redact, true).')');
                }
                self::assertStringNotContainsString($this->customerPasswordHash, $body, $tool);
                self::assertStringNotContainsString(explode('|', $token, 2)[1], $body, $tool);
                self::assertDoesNotMatchRegularExpression('/"[a-z_]*(password|token|secret|hash|iban|proof_path|account_number)[a-z_]*"\s*:/i', $body, $tool);
            }
        }
    }

    public function test_free_text_returns_only_length_in_both_modes(): void
    {
        $token = $this->mcpToken();
        foreach ([false, true] as $redact) {
            config(['mcp.redact_pii' => $redact]);
            foreach ($this->callAll($token) as $tool => $body) {
                foreach (self::FREE_TEXT as $text) {
                    self::assertStringNotContainsString($text, $body, "$tool/$text");
                }
            }
        }
        $order = $this->callTool($token, 'orders_get', ['id' => $this->order->id])->json('result.structuredContent.data');
        self::assertSame(mb_strlen('FREE-NOTE-KUPAC'), $order['customer_note_length']);
        self::assertSame(mb_strlen('FREE-PAY-REF'), $order['payments'][0]['reference_length']);
        self::assertArrayNotHasKey('customer_note', $order);
    }

    public function test_pseudonymized_mode_hides_all_personal_data(): void
    {
        config(['mcp.redact_pii' => true]);
        $token = $this->mcpToken();
        $bodies = $this->callAll($token);
        foreach ($bodies as $tool => $body) {
            foreach (self::PII as $pii) {
                self::assertStringNotContainsString($pii, $body, "$tool/$pii");
            }
            self::assertStringNotContainsString('"email"', $body, $tool);
            self::assertStringNotContainsString('"phone"', $body, $tool);
        }
        $label = 'kupac #'.$this->customer->id;
        self::assertStringContainsString($label, $bodies['orders_list']);
        self::assertStringContainsString($label, $bodies['orders_get']);
        self::assertStringContainsString($label, $bodies['customers_list']);
        self::assertStringContainsString($label, $bodies['receivables_list']);
        // Iznosi, statusi i brojevi narudžbi i dalje prolaze.
        self::assertMatchesRegularExpression('/"subtotal_rsd":"?30000(\.00)?"?/', $bodies['orders_get']);
        self::assertStringContainsString('ORD-MCP0001', $bodies['orders_get']);
    }

    public function test_default_mode_returns_customer_personal_fields_where_tool_needs_them(): void
    {
        $token = $this->mcpToken();
        $customers = $this->callTool($token, 'customers_list')->json('result.structuredContent.data.0');
        self::assertSame('PiiIme-Zlatko', $customers['first_name']);
        self::assertSame('pii.kupac@tajna-posta.test', $customers['email']);
        self::assertSame('+381600777111', $customers['phone']);
        self::assertSame('Ulica Tajna 77', $customers['address']);
        self::assertSame(1, $customers['orders_count']);

        $order = $this->callTool($token, 'orders_get', ['order_number' => 'ORD-MCP0001'])->json('result.structuredContent.data');
        self::assertSame('PII-SHIP-NAME', $order['shipping_full_name']);
        self::assertSame('PII-SHIP-PHONE', $order['shipping_phone']);

        $commission = $this->callTool($token, 'commissions_list')->json('result.structuredContent.data.0');
        self::assertSame('PII-AGENT-IME', $commission['user_first_name']);

        // Pretraga kupca po e-mailu radi samo dok lični podaci nisu pseudonimizovani.
        $found = $this->callTool($token, 'customers_list', ['q' => 'tajna-posta'])->json('result.structuredContent.data');
        self::assertCount(1, $found);
        config(['mcp.redact_pii' => true]);
        self::assertTrue($this->callTool($token, 'customers_list', ['q' => 'tajna-posta'])->json('result.isError'));
        self::assertCount(1, $this->callTool($token, 'customers_list', ['id' => $this->customer->id])->json('result.structuredContent.data'));
    }

    public function test_output_keys_stay_inside_each_tools_allowlist(): void
    {
        $registry = app(ToolRegistry::class);
        foreach ([false, true] as $redact) {
            config(['mcp.redact_pii' => $redact]);
            $token = $this->mcpToken();
            foreach ($this->allToolCalls() as $name => $args) {
                $data = $this->callTool($token, $name, $args)->json('result.structuredContent.data');
                $rows = array_is_list($data) ? $data : [$data];
                foreach ($rows as $row) {
                    $this->assertKeysWithin($row, $registry->find($name)->spec(), $redact, $name);
                }
            }
        }
    }

    /** @param array<string,mixed> $row */
    private function assertKeysWithin(array $row, FieldSpec $spec, bool $redact, string $path): void
    {
        $allowed = $spec->outputKeys(!$redact);
        foreach ($row as $key => $value) {
            self::assertContains((string) $key, $allowed, "$path.$key nije u allowlisti (redact=".var_export($redact, true).')');
            if (isset($spec->nested[$key])) {
                foreach (array_is_list($value) ? $value : [$value] as $child) {
                    $this->assertKeysWithin($child, $spec->nested[$key], $redact, $path.'.'.$key);
                }
            }
        }
    }

    public function test_new_model_column_does_not_pass_until_added_to_allowlist(): void
    {
        Schema::table('products', static function ($table): void {
            $table->string('zz_new_field')->nullable();
        });
        Schema::table('orders', static function ($table): void {
            $table->string('zz_new_order_field')->nullable();
        });
        Schema::table('users', static function ($table): void {
            $table->string('zz_new_user_field')->nullable();
        });
        DB::table('products')->update(['zz_new_field' => 'NOVO-POLJE-PROIZVOD']);
        DB::table('orders')->update(['zz_new_order_field' => 'NOVO-POLJE-NARUDZBA']);
        DB::table('users')->update(['zz_new_user_field' => 'NOVO-POLJE-KORISNIK']);

        foreach ([false, true] as $redact) {
            config(['mcp.redact_pii' => $redact]);
            foreach ($this->callAll($this->mcpToken()) as $tool => $body) {
                foreach (['NOVO-POLJE-PROIZVOD', 'NOVO-POLJE-NARUDZBA', 'NOVO-POLJE-KORISNIK', 'zz_new'] as $needle) {
                    self::assertStringNotContainsString($needle, $body, $tool);
                }
            }
        }

        // Na nivou redaktora: polje koje nije u allowlisti ne prolazi, dodato u allowlistu prolazi.
        $row = ['id' => 1, 'brand_new_field' => 'x'];
        self::assertSame(['id' => 1], (new Redactor(false))->project($row, new FieldSpec(safe: ['id'])));
        self::assertSame(['id' => 1, 'brand_new_field' => 'x'], (new Redactor(false))->project($row, new FieldSpec(safe: ['id', 'brand_new_field'])));
    }

    public function test_allowlist_rejects_secret_looking_fields(): void
    {
        foreach (['password_hash', 'remember_token', 'api_token', 'bank_account_number_snapshot', 'proof_path', 'ip_address', 'smtp_password', 'passkey_id', 'otp', 'card_number', 'session_id', 'recovery_code', 'idempotency_key_hash'] as $key) {
            try {
                new FieldSpec(safe: [$key]);
                self::fail($key.' ne smije u allowlistu.');
            } catch (LogicException) {
                self::assertTrue(true);
            }
        }
        foreach (['payment_reference', 'order_number', 'payment_method', 'tracking_number', 'description'] as $key) {
            self::assertInstanceOf(FieldSpec::class, new FieldSpec(safe: [$key]));
        }
        // Svi alati iz registra se konstruišu (nijedan nema tajnu u allowlisti).
        self::assertCount(23, app(ToolRegistry::class)->all()); // 14 za čitanje + 2 za pisanje (faza 2) + 1 za status narudžbe (faza 3) + 2 za kreiranje artikla i slike (faza 4) + 4 za izmjenu artikla (izmjena, specifikacije, slike, arhiviranje)
        foreach (app(ToolRegistry::class)->all() as $tool) {
            $tool->spec();
        }
    }

    public function test_redactor_scrubs_secret_keys_even_if_they_reach_output(): void
    {
        $scrubbed = (new Redactor(false))->scrub(['id' => 1, 'password_hash' => 'x', 'nested' => ['api_token' => 'y', 'ok' => 2]]);
        self::assertSame(['id' => 1, 'nested' => ['ok' => 2]], $scrubbed);
    }

    public function test_pagination_is_capped_and_queries_do_not_grow_with_rows(): void
    {
        $token = $this->mcpToken();
        config(['mcp.max_page_size' => 5]);
        self::assertTrue($this->callTool($token, 'orders_list', ['limit' => 6])->json('result.isError'));

        $count = function () use ($token): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            foreach (['orders_list', 'customers_list', 'receivables_list', 'commissions_list', 'catalog_search', 'inventory_list', 'after_sales_list', 'warranties_list', 'subagent_sales'] as $tool) {
                $this->callTool($token, $tool, ['limit' => 5])->assertOk();
            }
            $queries = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $queries;
        };
        $few = $count();
        for ($i = 2; $i <= 9; $i++) {
            $order = $this->order->replicate();
            $order->order_number = 'ORD-MCP'.str_pad((string) $i, 4, '0', STR_PAD_LEFT);
            $order->idempotency_key_hash = 'SECRET-IDEMPOTENCY-'.$i;
            $order->save();
        }
        $many = $count();
        self::assertSame($few, $many, 'Broj upita ne smije rasti sa brojem redova (N+1).');

        $page = $this->callTool($token, 'orders_list', ['limit' => 3])->json('result.structuredContent');
        self::assertCount(3, $page['data']);
        self::assertTrue($page['meta']['has_more']);
        $page2 = $this->callTool($token, 'orders_list', ['limit' => 3, 'page' => 3])->json('result.structuredContent');
        self::assertCount(3, $page2['data']);
        self::assertSame(9, Order::query()->count());
    }
}
