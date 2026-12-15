<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mcp\McpServer;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\StockMovement;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Support\McpFixtures;
use Tests\TestCase;

/** Faza 2: update_product_price_stock i set_product_status, dvostepena potvrda, dnevna kapa i prava. */
final class McpWriteToolsTest extends TestCase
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

    private function version(?Product $product = null): int
    {
        return (int) Product::query()->findOrFail(($product ?? $this->product)->id)->updated_at->getTimestamp();
    }

    /** @return array<string,mixed> */
    private function priceArgs(array $extra = []): array
    {
        return array_merge(['product_id' => $this->product->id, 'version' => $this->version(), 'price_amount' => 20000, 'price_currency' => 'EUR', 'stock_quantity' => 7], $extra);
    }

    private function preview(array $args, string $tool = 'update_product_price_stock'): TestResponse
    {
        return $this->callTool($this->token, $tool, $args)->assertOk();
    }

    private function confirmed(array $args, string $confirm, string $tool = 'update_product_price_stock'): TestResponse
    {
        return $this->callTool($this->token, $tool, $args + ['confirm_token' => $confirm])->assertOk();
    }

    private function assertProductUntouched(): void
    {
        $fresh = Product::query()->findOrFail($this->product->id);
        self::assertSame('15000.00', (string) $fresh->price_amount);
        self::assertSame('RSD', (string) $fresh->price_currency);
        self::assertSame(3, (int) $fresh->stock_quantity);
        self::assertSame('active', (string) $fresh->status);
    }

    public function test_tools_are_hidden_and_refused_when_writing_is_disabled(): void
    {
        config(['mcp.write_enabled' => false]);
        $names = array_column($this->rpc($this->token, 'tools/list')->json('result.tools'), 'name');
        self::assertNotContains('update_product_price_stock', $names);
        self::assertNotContains('set_product_status', $names);
        self::assertTrue($this->callTool($this->token, 'update_product_price_stock', $this->priceArgs())->json('result.isError'));
        $this->assertProductUntouched();
    }

    public function test_write_tools_are_listed_with_confirm_token_in_schema_when_enabled(): void
    {
        $tools = collect($this->rpc($this->token, 'tools/list')->json('result.tools'))->keyBy('name');
        foreach (['update_product_price_stock', 'set_product_status'] as $name) {
            self::assertFalse($tools[$name]['annotations']['readOnlyHint']);
            self::assertArrayHasKey('confirm_token', $tools[$name]['inputSchema']['properties']);
        }
    }

    public function test_first_call_returns_preview_and_changes_nothing(): void
    {
        $movements = StockMovement::query()->count();
        $first = $this->preview($this->priceArgs());

        self::assertFalse($first->json('result.isError'));
        self::assertTrue($first->json('result.structuredContent.requires_confirmation'));
        self::assertNotEmpty($first->json('result.structuredContent.confirm_token'));
        $changes = $first->json('result.structuredContent.preview.changes');
        self::assertSame(['old' => '15000.00', 'new' => '20000.00'], $changes['price_amount']);
        self::assertSame(['old' => 'RSD', 'new' => 'EUR'], $changes['price_currency']);
        self::assertSame(['old' => 3, 'new' => 7], $changes['stock_quantity']);
        $this->assertProductUntouched();
        self::assertSame($movements, StockMovement::query()->count());
    }

    public function test_confirmed_call_updates_through_the_service_and_audits_with_channel_mcp(): void
    {
        $args = $this->priceArgs();
        $confirm = $this->preview($args)->json('result.structuredContent.confirm_token');
        $done = $this->confirmed($args, $confirm);

        self::assertFalse($done->json('result.isError'));
        $fresh = Product::query()->findOrFail($this->product->id);
        self::assertSame('20000.00', (string) $fresh->price_amount);
        self::assertSame('EUR', (string) $fresh->price_currency);
        self::assertSame(7, (int) $fresh->stock_quantity);
        self::assertSame($fresh->updated_at->getTimestamp(), $done->json('result.structuredContent.data.version'));
        self::assertTrue(StockMovement::query()->where('product_id', $this->product->id)->where('quantity_after', 7)->where('source', 'product_edit')->exists());

        // Servisni audit i audit poziva alata nose kanal mcp.
        self::assertSame('mcp', AuditLog::query()->where('action', 'product.updated')->latest('id')->firstOrFail()->channel);
        $call = AuditLog::query()->where('action', 'mcp.tool_call')->latest('id')->firstOrFail();
        self::assertSame('mcp', $call->channel);
        self::assertTrue($call->metadata_json['write']);
        self::assertSame('[REDACTED]', $call->metadata_json['arguments']['confirm_token']);
    }

    public function test_wrong_tampered_and_used_confirm_tokens_are_refused(): void
    {
        $args = $this->priceArgs();
        $confirm = $this->preview($args)->json('result.structuredContent.confirm_token');

        // Pogrešan token i token za druge argumente.
        self::assertTrue($this->confirmed($args, 'pogresan')->json('result.isError'));
        self::assertTrue($this->confirmed($args, '9999999999.'.str_repeat('a', 64))->json('result.isError'));
        self::assertTrue($this->confirmed(array_merge($args, ['price_amount' => 1]), $confirm)->json('result.isError'));
        // Token drugog MCP tokena.
        $other = $this->super->createToken('mcp:drugi', ['mcp:read', 'mcp:write'], now()->addDay())->plainTextToken;
        self::assertTrue($this->callTool($other, 'update_product_price_stock', $args + ['confirm_token' => $confirm])->json('result.isError'));
        $this->assertProductUntouched();

        // Ispravan token radi jednom; ponovna upotreba je odbijena i ne mijenja ništa.
        self::assertFalse($this->confirmed($args, $confirm)->json('result.isError'));
        DB::table('products')->where('id', $this->product->id)->update(['stock_quantity' => 50]);
        $replay = $this->confirmed($args, $confirm);
        self::assertTrue($replay->json('result.isError'));
        self::assertStringContainsString('iskorišten', $replay->json('result.structuredContent.error'));
        self::assertSame(50, (int) Product::query()->findOrFail($this->product->id)->stock_quantity);
    }

    public function test_expired_confirm_token_is_refused(): void
    {
        $args = $this->priceArgs();
        $confirm = $this->preview($args)->json('result.structuredContent.confirm_token');
        $this->travel(6)->minutes();

        self::assertTrue($this->confirmed($args, $confirm)->json('result.isError'));
        $this->assertProductUntouched();
    }

    public function test_daily_cap_blocks_writes_but_not_reads(): void
    {
        config(['mcp.write_daily_cap' => 1]);
        $first = $this->priceArgs(['stock_quantity' => 4, 'price_amount' => null, 'price_currency' => null]);
        $first = array_filter($first, static fn ($v): bool => $v !== null);
        self::assertFalse($this->confirmed($first, $this->preview($first)->json('result.structuredContent.confirm_token'))->json('result.isError'));

        $second = $this->priceArgs(['stock_quantity' => 9, 'price_amount' => null, 'price_currency' => null]);
        $second = array_filter($second, static fn ($v): bool => $v !== null);
        // Pregled radi i iznad kape, izvršenje ne.
        $confirm = $this->preview($second)->json('result.structuredContent.confirm_token');
        $blocked = $this->confirmed($second, $confirm);
        self::assertTrue($blocked->json('result.isError'));
        self::assertStringContainsString('kapa', $blocked->json('result.structuredContent.error'));
        self::assertSame(4, (int) Product::query()->findOrFail($this->product->id)->stock_quantity);

        // Čitanje nije pogođeno.
        self::assertFalse($this->callTool($this->token, 'catalog_get', ['id' => $this->product->id])->json('result.isError'));
    }

    public function test_stale_version_is_refused_with_409_at_preview_and_at_confirmation(): void
    {
        $stale = $this->priceArgs(['version' => $this->version() - 100]);
        $atPreview = $this->callTool($this->token, 'update_product_price_stock', $stale)->assertOk();
        self::assertTrue($atPreview->json('result.isError'));
        self::assertStringContainsString('409', $atPreview->json('result.structuredContent.error'));

        // Artikal se izmijeni između pregleda i potvrde (drugi tab ili uređaj).
        $args = $this->priceArgs();
        $confirm = $this->preview($args)->json('result.structuredContent.confirm_token');
        DB::table('products')->where('id', $this->product->id)->update(['updated_at' => now()->addHour()]);
        $atConfirm = $this->confirmed($args, $confirm);
        self::assertTrue($atConfirm->json('result.isError'));
        self::assertStringContainsString('409', $atConfirm->json('result.structuredContent.error'));
        $fresh = Product::query()->findOrFail($this->product->id);
        self::assertSame('15000.00', (string) $fresh->price_amount);
        self::assertSame(3, (int) $fresh->stock_quantity);
    }

    public function test_input_is_validated_like_the_web_form(): void
    {
        foreach ([
            ['price_amount' => null, 'price_currency' => null, 'stock_quantity' => null],
            ['price_currency' => 'USD'],
            ['price_amount' => 0, 'stock_quantity' => null],
            ['stock_quantity' => -1],
            ['price_amount' => null, 'price_currency' => 'EUR'],
        ] as $bad) {
            $args = array_filter($this->priceArgs($bad), static fn ($v): bool => $v !== null);
            self::assertTrue($this->callTool($this->token, 'update_product_price_stock', $args)->json('result.isError'), json_encode($bad));
        }
        $this->assertProductUntouched();
    }

    public function test_status_tool_previews_then_changes_and_rejects_other_statuses(): void
    {
        $args = ['product_id' => $this->product->id, 'status' => 'inactive'];
        $first = $this->preview($args, 'set_product_status');
        self::assertSame(['old' => 'active', 'new' => 'inactive'], $first->json('result.structuredContent.preview.changes.status'));
        $this->assertProductUntouched();

        $done = $this->confirmed($args, $first->json('result.structuredContent.confirm_token'), 'set_product_status');
        self::assertFalse($done->json('result.isError'));
        self::assertSame('inactive', (string) Product::query()->findOrFail($this->product->id)->status);
        self::assertSame('mcp', AuditLog::query()->where('action', 'product.status_changed')->latest('id')->firstOrFail()->channel);

        self::assertTrue($this->callTool($this->token, 'set_product_status', ['product_id' => $this->product->id, 'status' => 'draft'])->json('result.isError'));
        self::assertTrue($this->callTool($this->token, 'set_product_status', ['product_id' => $this->product->id])->json('result.isError'));
    }

    public function test_token_without_write_ability_cannot_write(): void
    {
        $readOnly = $this->mcpToken();
        self::assertTrue($this->callTool($readOnly, 'set_product_status', ['product_id' => $this->product->id, 'status' => 'inactive'])->json('result.isError'));
        $this->assertProductUntouched();
    }

    public function test_subagent_cannot_write_over_http_or_through_the_server(): void
    {
        // HTTP: /mcp prima samo SuperAdministratora.
        $plain = $this->agent->createToken('mcp:subagent', ['mcp:read', 'mcp:write'], now()->addDay());
        $this->callTool($plain->plainTextToken, 'update_product_price_stock', $this->priceArgs())->assertUnauthorized();

        // Čak i kad bi token prošao autentikaciju, dozvola artikla nedostaje.
        $response = app(McpServer::class)->handle(
            ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call', 'params' => ['name' => 'set_product_status', 'arguments' => ['product_id' => $this->product->id, 'status' => 'inactive']]],
            $this->agent,
            $plain->accessToken,
            Request::create('/mcp', 'POST'),
        );
        self::assertTrue($response['result']['isError']);
        self::assertStringContainsString('dozvolu', $response['result']['structuredContent']['error']);
        $this->assertProductUntouched();
    }

    public function test_administrator_changes_only_own_products(): void
    {
        $admin = $this->makeUser('mcp-admin', 'admin');
        $token = $admin->createToken('mcp:admin', ['mcp:read', 'mcp:write'], now()->addDay());
        $call = fn (array $args) => app(McpServer::class)->handle(
            ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call', 'params' => ['name' => 'update_product_price_stock', 'arguments' => $args]],
            $admin,
            $token->accessToken,
            Request::create('/mcp', 'POST'),
        )['result'];

        // Tuđi artikal (kreirao ga SuperAdministrator): isti odgovor kao da ne postoji, bez pregleda.
        $foreign = $call(['product_id' => $this->product->id, 'version' => $this->version(), 'price_amount' => 1]);
        self::assertTrue($foreign['isError']);
        self::assertArrayNotHasKey('requires_confirmation', $foreign['structuredContent']);

        // Svoj artikal: pregled prolazi.
        $own = Product::query()->create([
            'sku' => 'MCP-OWN-1', 'name' => 'Moj artikal', 'slug' => 'moj-artikal', 'price_amount' => 100, 'price_currency' => 'RSD',
            'description' => 'Opis.', 'stock_quantity' => 1, 'low_stock_threshold' => 1, 'status' => 'inactive', 'created_by' => $admin->id,
        ]);
        $preview = $call(['product_id' => $own->id, 'version' => $this->version($own), 'price_amount' => 250]);
        self::assertFalse($preview['isError']);
        self::assertTrue($preview['structuredContent']['requires_confirmation']);
    }
}
