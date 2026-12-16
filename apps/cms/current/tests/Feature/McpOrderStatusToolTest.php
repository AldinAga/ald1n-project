<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mcp\McpServer;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\OrderCommission;
use App\Models\OrderPayment;
use App\Models\OrderShipment;
use App\Services\OrderVersionService;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Support\McpFixtures;
use Tests\TestCase;

/** Faza 3: order_set_status (dvostepeno, samo SuperAdministrator) i polja za čitanje narudžbi. */
final class McpOrderStatusToolTest extends TestCase
{
    use McpFixtures;
    use RefreshDatabase;

    private string $token = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        config(['mcp.enabled' => true, 'mcp.redact_pii' => false, 'mcp.write_enabled' => true]);
        $this->seedMcpFixture();
        $this->token = $this->super->createToken('mcp:pisanje', ['mcp:read', 'mcp:write'], now()->addDay())->plainTextToken;
    }

    private function version(?Order $order = null): string
    {
        return app(OrderVersionService::class)->token(Order::query()->findOrFail(($order ?? $this->order)->id));
    }

    /** @return array<string,mixed> */
    private function args(array $extra = [], ?Order $order = null): array
    {
        return array_merge(['order_id' => ($order ?? $this->order)->id, 'status' => 'cancelled', 'order_version' => $this->version($order), 'reason' => 'Kupac je odustao'], $extra);
    }

    private function preview(array $args): TestResponse
    {
        return $this->callTool($this->token, 'order_set_status', $args)->assertOk();
    }

    private function confirmed(array $args, string $confirm): TestResponse
    {
        return $this->callTool($this->token, 'order_set_status', $args + ['confirm_token' => $confirm])->assertOk();
    }

    private function newOrder(): Order
    {
        return Order::query()->create([
            'source_system' => 'laravel', 'order_number' => 'ORD-MCP0002', 'idempotency_key_hash' => 'SECRET-IDEMPOTENCY-2',
            'user_id' => $this->customer->id, 'supplier_user_id' => $this->agent->id, 'status' => 'new', 'inventory_state' => 'reserved',
            'shipping_full_name' => 'PII-SHIP-NAME', 'shipping_address' => 'PII-SHIP-ADDR', 'shipping_city' => 'PII-SHIP-CITY',
            'shipping_postal_code' => '11000', 'shipping_phone' => 'PII-SHIP-PHONE', 'subtotal_rsd' => 1000,
            'payment_method' => 'bank_transfer', 'payment_status' => 'pending', 'payment_state' => 'unpaid', 'paid_total_rsd' => 0,
        ]);
    }

    private function assertOrderUntouched(): void
    {
        self::assertSame('confirmed', (string) Order::query()->findOrFail($this->order->id)->status);
    }

    public function test_tool_is_hidden_without_write_ability_or_when_writing_is_disabled(): void
    {
        $readNames = array_column($this->rpc($this->mcpToken(), 'tools/list')->json('result.tools'), 'name');
        self::assertNotContains('order_set_status', $readNames);
        self::assertTrue($this->callTool($this->mcpToken(), 'order_set_status', $this->args())->json('result.isError'));

        $tools = collect($this->rpc($this->token, 'tools/list')->json('result.tools'))->keyBy('name');
        self::assertFalse($tools['order_set_status']['annotations']['readOnlyHint']);
        self::assertArrayHasKey('confirm_token', $tools['order_set_status']['inputSchema']['properties']);

        config(['mcp.write_enabled' => false]);
        self::assertNotContains('order_set_status', array_column($this->rpc($this->token, 'tools/list')->json('result.tools'), 'name'));
        self::assertTrue($this->callTool($this->token, 'order_set_status', $this->args())->json('result.isError'));
        $this->assertOrderUntouched();
    }

    public function test_preview_changes_nothing_and_confirmed_cancel_goes_through_the_order_service(): void
    {
        $args = $this->args();
        $first = $this->preview($args);
        self::assertFalse($first->json('result.isError'));
        self::assertTrue($first->json('result.structuredContent.requires_confirmation'));
        self::assertSame(['old' => 'confirmed', 'new' => 'cancelled'], $first->json('result.structuredContent.preview.changes.status'));
        $this->assertOrderUntouched();

        $done = $this->confirmed($args, $first->json('result.structuredContent.confirm_token'));
        self::assertFalse($done->json('result.isError'), $done->getContent());
        self::assertSame('cancelled', (string) Order::query()->findOrFail($this->order->id)->status);
        self::assertTrue(DB::table('order_status_history')->where('order_id', $this->order->id)->where('new_status', 'cancelled')->where('note', 'Kupac je odustao')->exists());
        self::assertSame('mcp', AuditLog::query()->where('action', 'order.status_changed')->latest('id')->firstOrFail()->channel);

        // Uplate i iznos provizije ostaju netaknuti; provizija se stornira samo statusom kroz servis.
        $payment = OrderPayment::query()->where('order_id', $this->order->id)->firstOrFail();
        self::assertSame('10000.00', (string) $payment->amount_rsd);
        self::assertSame('verified', (string) $payment->status);
        self::assertSame(1, OrderPayment::query()->where('order_id', $this->order->id)->count());
        $commission = OrderCommission::query()->where('order_id', $this->order->id)->firstOrFail();
        self::assertSame('20.00', (string) $commission->total_eur);
        self::assertSame('cancelled', (string) $commission->status);
    }

    public function test_confirmation_is_one_step_and_takes_the_order_over(): void
    {
        $order = $this->newOrder();
        $args = $this->args(['status' => 'confirmed', 'reason' => null], $order);
        $args = array_filter($args, static fn ($v): bool => $v !== null);
        $confirm = $this->preview($args)->json('result.structuredContent.confirm_token');
        self::assertFalse($this->confirmed($args, $confirm)->json('result.isError'));

        $fresh = Order::query()->findOrFail($order->id);
        self::assertSame('confirmed', (string) $fresh->status);
        self::assertSame((int) $this->super->id, (int) $fresh->accepted_by);
        self::assertNull($fresh->completed_at); // isporuka je zaseban korak, nije dirnuta
    }

    public function test_cancel_requires_a_reason_and_only_confirm_or_cancel_are_accepted(): void
    {
        $noReason = array_filter($this->args(['reason' => null]), static fn ($v): bool => $v !== null);
        $refused = $this->callTool($this->token, 'order_set_status', $noReason)->assertOk();
        self::assertTrue($refused->json('result.isError'));
        self::assertStringContainsString('Razlog', $refused->json('result.structuredContent.error'));

        foreach (['shipped', 'completed', 'new', 'processing'] as $bad) {
            self::assertTrue($this->callTool($this->token, 'order_set_status', $this->args(['status' => $bad]))->json('result.isError'), $bad);
        }
        // Nedozvoljen prelaz (otkazana se ne vraća u potvrđenu).
        $this->order->forceFill(['status' => 'cancelled'])->save();
        $back = $this->callTool($this->token, 'order_set_status', $this->args(['status' => 'confirmed', 'reason' => null]))->assertOk();
        self::assertTrue($back->json('result.isError'));
        self::assertSame('cancelled', (string) Order::query()->findOrFail($this->order->id)->status);
    }

    public function test_wrong_tampered_and_used_confirm_tokens_are_refused(): void
    {
        $args = $this->args();
        $confirm = $this->preview($args)->json('result.structuredContent.confirm_token');

        self::assertTrue($this->confirmed($args, 'pogresan')->json('result.isError'));
        self::assertTrue($this->confirmed(array_merge($args, ['reason' => 'Drugi razlog']), $confirm)->json('result.isError'));
        $other = $this->super->createToken('mcp:drugi', ['mcp:read', 'mcp:write'], now()->addDay())->plainTextToken;
        self::assertTrue($this->callTool($other, 'order_set_status', $args + ['confirm_token' => $confirm])->json('result.isError'));
        $this->assertOrderUntouched();

        self::assertFalse($this->confirmed($args, $confirm)->json('result.isError'));
        $replay = $this->confirmed($args, $confirm);
        self::assertTrue($replay->json('result.isError'));
        self::assertStringContainsString('iskorišten', $replay->json('result.structuredContent.error'));
    }

    public function test_expired_confirm_token_is_refused(): void
    {
        $args = $this->args();
        $confirm = $this->preview($args)->json('result.structuredContent.confirm_token');
        $this->travel(6)->minutes();

        self::assertTrue($this->confirmed($args, $confirm)->json('result.isError'));
        $this->assertOrderUntouched();
    }

    public function test_stale_version_is_refused_with_409_at_preview_and_at_confirmation(): void
    {
        $stale = $this->args(['order_version' => str_repeat('a', 64)]);
        $atPreview = $this->callTool($this->token, 'order_set_status', $stale)->assertOk();
        self::assertTrue($atPreview->json('result.isError'));
        self::assertStringContainsString('409', $atPreview->json('result.structuredContent.error'));

        // Narudžba se promijeni između pregleda i potvrde.
        $args = $this->args();
        $confirm = $this->preview($args)->json('result.structuredContent.confirm_token');
        DB::table('orders')->where('id', $this->order->id)->update(['customer_note' => 'Naknadna izmjena', 'updated_at' => now()->addHour()]);
        $atConfirm = $this->confirmed($args, $confirm);
        self::assertTrue($atConfirm->json('result.isError'));
        self::assertStringContainsString('409', $atConfirm->json('result.structuredContent.error'));
        $this->assertOrderUntouched();
    }

    public function test_daily_cap_is_shared_with_the_product_write_tools(): void
    {
        config(['mcp.write_daily_cap' => 1]);
        $productArgs = ['product_id' => $this->product->id, 'status' => 'inactive'];
        $productConfirm = $this->callTool($this->token, 'set_product_status', $productArgs)->json('result.structuredContent.confirm_token');
        self::assertFalse($this->callTool($this->token, 'set_product_status', $productArgs + ['confirm_token' => $productConfirm])->json('result.isError'));

        $args = $this->args();
        $confirm = $this->preview($args)->json('result.structuredContent.confirm_token'); // pregled radi i iznad kape
        $blocked = $this->confirmed($args, $confirm);
        self::assertTrue($blocked->json('result.isError'));
        self::assertStringContainsString('kapa', $blocked->json('result.structuredContent.error'));
        $this->assertOrderUntouched();
        self::assertFalse($this->callTool($this->token, 'orders_get', ['id' => $this->order->id])->json('result.isError'));
    }

    public function test_only_superadministrator_can_use_the_tool(): void
    {
        // HTTP: /mcp prima samo SuperAdministratora (SubAgent token je odbijen prije alata).
        $plain = $this->agent->createToken('mcp:subagent', ['mcp:read', 'mcp:write'], now()->addDay());
        $this->callTool($plain->plainTextToken, 'order_set_status', $this->args())->assertUnauthorized();

        // Čak i administrator kome je narudžba dodijeljena (pa je smije upravljati u webu) ne prolazi kroz ovaj alat.
        $admin = $this->makeUser('mcp-admin', 'admin');
        DB::table('orders')->where('id', $this->order->id)->update(['supplier_user_id' => $admin->id]);
        $args = $this->args();
        $token = $admin->createToken('mcp:admin', ['mcp:read', 'mcp:write'], now()->addDay());
        $response = app(McpServer::class)->handle(
            ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call', 'params' => ['name' => 'order_set_status', 'arguments' => $args]],
            $admin,
            $token->accessToken,
            Request::create('/mcp', 'POST'),
        );
        self::assertTrue($response['result']['isError']);
        self::assertStringContainsString('dozvolu', $response['result']['structuredContent']['error']);
        self::assertArrayNotHasKey('requires_confirmation', $response['result']['structuredContent']);
        $this->assertOrderUntouched();
    }

    public function test_order_detail_shows_shipment_and_payments_separately_and_redacts_pii_without_leaking_secrets(): void
    {
        OrderShipment::query()->create([
            'order_id' => $this->order->id, 'shipment_method' => 'courier', 'courier_name_snapshot' => 'Kurir Test', 'shipped_at' => now(),
            'recipient_name' => 'PII-SHIP-NAME', 'recipient_phone' => 'PII-SHIP-PHONE', 'tracking_number_snapshot' => 'TRK-MCP-1',
            'note' => 'FREE-NOTE-KUPAC', 'proof_path' => 'SECRET-PROOF-PATH', 'proof_original_name' => 'SECRET-PROOF-NAME',
        ]);

        $open = $this->callTool($this->token, 'orders_get', ['id' => $this->order->id])->assertOk();
        $data = $open->json('result.structuredContent.data');
        self::assertSame($this->version(), $data['version']);
        self::assertSame('TRK-MCP-1', $data['shipment']['tracking_number_snapshot']);
        self::assertSame('PII-SHIP-NAME', $data['shipment']['recipient_name']);
        self::assertSame(1, count($data['payments']));
        self::assertSame('verified', $data['payments'][0]['status']);

        config(['mcp.redact_pii' => true]);
        $bodies = [
            $this->callTool($this->token, 'orders_get', ['id' => $this->order->id])->getContent(),
            $this->callTool($this->token, 'orders_list', [])->getContent(),
            $this->preview($this->args())->getContent(),
        ];
        $redacted = json_decode($bodies[0], true)['result']['structuredContent']['data'];
        self::assertSame('TRK-MCP-1', $redacted['shipment']['tracking_number_snapshot']);
        self::assertArrayNotHasKey('recipient_name', $redacted['shipment']);
        self::assertArrayNotHasKey('proof_path', $redacted['shipment']);
        foreach ($bodies as $body) {
            foreach ([...self::PII, ...self::FREE_TEXT, ...self::SECRETS] as $needle) {
                self::assertStringNotContainsString($needle, $body, $needle);
            }
        }
        // Uvijek i bez redakcije: tajne i slobodan tekst ne izlaze.
        config(['mcp.redact_pii' => false]);
        foreach ([$this->callTool($this->token, 'orders_get', ['id' => $this->order->id])->getContent(), $this->preview($this->args())->getContent()] as $body) {
            foreach ([...self::FREE_TEXT, ...self::SECRETS] as $needle) {
                self::assertStringNotContainsString($needle, $body, $needle);
            }
        }
    }

    public function test_order_list_page_is_capped_at_25_and_filters_by_status_customer_and_date(): void
    {
        $over = $this->callTool($this->token, 'orders_list', ['limit' => 26])->assertOk();
        self::assertTrue($over->json('result.isError'));
        self::assertFalse($this->callTool($this->token, 'orders_list', ['limit' => 25])->json('result.isError'));
        $schema = collect($this->rpc($this->token, 'tools/list')->json('result.tools'))->keyBy('name')['orders_list']['inputSchema']['properties']['limit'];
        self::assertSame(25, $schema['maximum']);

        $this->newOrder();
        $byStatus = $this->callTool($this->token, 'orders_list', ['status' => 'new', 'customer_id' => $this->customer->id, 'date_from' => now()->toDateString(), 'date_to' => now()->toDateString()])->json('result.structuredContent');
        self::assertSame(['ORD-MCP0002'], array_column($byStatus['data'], 'order_number'));
    }
}
