<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mcp\FieldSpec;
use App\Mcp\McpTokenService;
use App\Mcp\Tool;
use App\Mcp\ToolContext;
use App\Mcp\ToolRegistry;
use App\Mcp\WriteGuard;
use App\Models\AuditLog;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\Support\McpFixtures;
use Tests\TestCase;

final class McpServerTest extends TestCase
{
    use McpFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        config(['mcp.enabled' => true, 'mcp.redact_pii' => false]);
        $this->seedMcpFixture();
    }

    public function test_disabled_by_default_returns_404(): void
    {
        config(['mcp.enabled' => false]);
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping'], ['Authorization' => 'Bearer '.$this->mcpToken()])->assertNotFound();
    }

    public function test_without_token_is_401(): void
    {
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping'])->assertUnauthorized()->assertHeader('WWW-Authenticate');
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping'], ['Authorization' => 'Bearer nepostojeci|token'])->assertUnauthorized();
    }

    public function test_token_without_mcp_read_ability_is_403(): void
    {
        $plain = $this->super->createToken('mcp:bez-sposobnosti', ['catalog.view'], now()->addDay())->plainTextToken;
        $this->rpc($plain, 'ping')->assertForbidden();

        // Običan API token (mobilna aplikacija, sposobnost *) ne radi na /mcp.
        $mobile = $this->super->createToken('Android', ['*'], now()->addDay())->plainTextToken;
        $this->rpc($mobile, 'ping')->assertForbidden();
    }

    public function test_mcp_token_does_not_work_on_regular_api(): void
    {
        $this->withHeaders(['Authorization' => 'Bearer '.$this->mcpToken()])->getJson('/api/v1/admin/orders')->assertForbidden();
    }

    public function test_non_superadmin_cannot_get_token_or_use_one(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        try {
            app(McpTokenService::class)->issue($this->agent);
        } finally {
            // Ručno napravljen token za običnog korisnika također ne prolazi.
            $plain = $this->agent->createToken('mcp:ruzan', [McpTokenService::ABILITY_READ], now()->addDay())->plainTextToken;
            $this->rpc($plain, 'ping')->assertUnauthorized();
        }
    }

    public function test_expired_and_revoked_tokens_are_401(): void
    {
        $expired = $this->super->createToken('mcp:istekao', [McpTokenService::ABILITY_READ], now()->subMinute())->plainTextToken;
        $this->rpc($expired, 'ping')->assertUnauthorized();

        $noExpiry = $this->super->createToken('mcp:bez-roka', [McpTokenService::ABILITY_READ])->plainTextToken;
        $this->rpc($noExpiry, 'ping')->assertUnauthorized();

        $good = $this->mcpToken();
        $this->rpc($good, 'ping')->assertOk();
        self::assertSame(1, app(McpTokenService::class)->revoke($this->super, PersonalAccessToken::findToken($good)->id));
        $this->rpc($good, 'ping')->assertUnauthorized();
    }

    public function test_token_is_stored_hashed_with_configured_expiry(): void
    {
        config(['mcp.token_ttl_days' => 7]);
        $new = app(McpTokenService::class)->issue($this->super);
        $row = PersonalAccessToken::query()->findOrFail($new->accessToken->id);
        self::assertNotSame($new->plainTextToken, $row->token);
        self::assertStringNotContainsString(explode('|', $new->plainTextToken, 2)[1], (string) $row->token);
        self::assertSame(['mcp:read'], $row->abilities);
        self::assertTrue($row->expires_at->between(now()->addDays(7)->subMinute(), now()->addDays(7)->addMinute()));
        self::assertStringStartsWith('mcp:', $row->name);
    }

    public function test_default_config_values(): void
    {
        self::assertSame(30, (int) config('mcp.token_ttl_days'));
        self::assertSame(200, (int) config('mcp.write_daily_cap'));
        self::assertFalse((bool) config('mcp.write_enabled'));
        self::assertFalse((bool) config('mcp.redact_pii'));
    }

    public function test_initialize_ping_and_tools_list(): void
    {
        $token = $this->mcpToken();
        $init = $this->rpc($token, 'initialize', ['protocolVersion' => '2025-06-18', 'capabilities' => new \stdClass(), 'clientInfo' => ['name' => 't', 'version' => '1']]);
        $init->assertOk()->assertJsonPath('result.protocolVersion', '2025-06-18')->assertJsonStructure(['result' => ['capabilities' => ['tools'], 'serverInfo' => ['name', 'version']]]);
        $this->rpc($token, 'initialize', ['protocolVersion' => '1999-01-01'])->assertJsonPath('result.protocolVersion', '2025-06-18');

        $this->rpc($token, 'ping')->assertOk()->assertJsonPath('id', 1);

        $list = $this->rpc($token, 'tools/list')->assertOk();
        $names = array_column($list->json('result.tools'), 'name');
        sort($names);
        $expected = array_keys($this->allToolCalls());
        sort($expected);
        self::assertSame($expected, $names);
        foreach ($list->json('result.tools') as $tool) {
            self::assertSame('object', $tool['inputSchema']['type']);
            self::assertTrue($tool['annotations']['readOnlyHint']);
        }

        // Notifikacija nema id: 202 bez tijela.
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'method' => 'notifications/initialized'], ['Authorization' => 'Bearer '.$token])->assertStatus(202);
        // GET nije podržan (nema SSE).
        $this->getJson('/mcp', ['Authorization' => 'Bearer '.$token])->assertStatus(405);
    }

    public function test_protocol_errors(): void
    {
        $token = $this->mcpToken();
        $this->rpc($token, 'nepoznata/metoda')->assertOk()->assertJsonPath('error.code', -32601);
        $this->callTool($token, 'nepostojeci_alat')->assertOk()->assertJsonPath('error.code', -32602);
        $this->callTool($token, 'catalog_search', ['nepoznat_argument' => 1])->assertJsonPath('error.code', -32602);
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 5], ['Authorization' => 'Bearer '.$token])->assertJsonPath('error.code', -32600);
        $this->call('POST', '/mcp', [], [], [], ['HTTP_AUTHORIZATION' => 'Bearer '.$token, 'CONTENT_TYPE' => 'application/json'], '{nije json')->assertStatus(400)->assertJsonPath('error.code', -32700);
        // Batch nije dio ove verzije protokola.
        $this->postJson('/mcp', [['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping']], ['Authorization' => 'Bearer '.$token])->assertJsonPath('error.code', -32600);
        // Neispravan argument alata je isError, ne pad servera.
        $bad = $this->callTool($token, 'orders_list', ['limit' => 100000])->assertOk();
        self::assertTrue($bad->json('result.isError'));
    }

    public function test_rate_limit_per_token(): void
    {
        config(['mcp.rate_limit_per_minute' => 3]);
        $token = $this->mcpToken();
        for ($i = 0; $i < 3; $i++) {
            $this->rpc($token, 'ping')->assertOk();
        }
        $this->rpc($token, 'ping')->assertStatus(429)->assertHeader('Retry-After');
        // Drugi token ima svoj brojač.
        $this->rpc($this->mcpToken(), 'ping')->assertOk();
    }

    public function test_failed_auth_is_rate_limited_per_ip(): void
    {
        config(['mcp.auth_failures_per_minute' => 2]);
        $this->rpc('x|y', 'ping')->assertUnauthorized();
        $this->rpc('x|y', 'ping')->assertUnauthorized();
        $this->rpc('x|y', 'ping')->assertStatus(429);
    }

    public function test_browser_origin_is_rejected_unless_allowed(): void
    {
        $token = $this->mcpToken();
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping'], ['Authorization' => 'Bearer '.$token, 'Origin' => 'https://zlonamjerni.example'])->assertForbidden();
        config(['mcp.allowed_origins' => ['https://claude.ai']]);
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping'], ['Authorization' => 'Bearer '.$token, 'Origin' => 'https://claude.ai'])->assertOk();
        // Nema CORS zaglavlja ni za dozvoljen origin: preglednik sa druge domene ne čita odgovor.
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping'], ['Authorization' => 'Bearer '.$token, 'Origin' => 'https://claude.ai'])->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    public function test_https_is_required_when_configured(): void
    {
        config(['mcp.require_https' => true]);
        $token = $this->mcpToken();
        // Apsolutni URL: shema se ne nasljeđuje iz APP_URL okruženja (CI koristi https).
        $body = ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping'];
        $this->postJson('http://localhost/mcp', $body, ['Authorization' => 'Bearer '.$token])->assertForbidden();
        $this->postJson('http://localhost/mcp', $body, ['Authorization' => 'Bearer '.$token, 'X-Forwarded-Proto' => 'https'])->assertOk();
        $this->postJson('https://localhost/mcp', $body, ['Authorization' => 'Bearer '.$token])->assertOk();
    }

    public function test_every_tool_call_writes_audit_row_with_source_mcp(): void
    {
        $token = $this->mcpToken();
        $before = AuditLog::query()->count();
        $this->callTool($token, 'catalog_search', ['q' => 'MCP', 'password' => 'tajna-vrijednost'])->assertOk();
        // password nije u šemi alata pa je poziv odbijen, ali revizija ipak nastaje samo za poznate alate sa poznatim argumentima:
        $this->callTool($token, 'catalog_search', ['q' => 'MCP', 'limit' => 5])->assertOk();

        $row = AuditLog::query()->where('action', 'mcp.tool_call')->latest('id')->firstOrFail();
        self::assertSame($before + 1, AuditLog::query()->count());
        self::assertSame('mcp', $row->metadata_json['source']);
        self::assertSame('catalog_search', $row->metadata_json['tool']);
        self::assertSame(['q' => 'MCP', 'limit' => 5], $row->metadata_json['arguments']);
        self::assertSame($this->super->id, $row->user_id);
        self::assertStringNotContainsString(explode('|', $token, 2)[1], json_encode($row->toArray()));
    }

    public function test_audit_arguments_never_store_secret_named_values(): void
    {
        $registry = app(ToolRegistry::class);
        $registry->register(new class extends Tool {
            public function name(): string { return 'fake_secret_args'; }
            public function description(): string { return 'x'; }
            public function permission(): string { return 'catalog.view'; }
            public function properties(): array { return ['api_key' => ['type' => 'string'], 'q' => ['type' => 'string']]; }
            public function spec(): FieldSpec { return new FieldSpec(safe: ['ok']); }
            public function run(array $args, ToolContext $ctx): array { return ['data' => []]; }
        });
        $this->callTool($this->mcpToken(), 'fake_secret_args', ['api_key' => 'SUPER-TAJNA', 'q' => str_repeat('a', 500)])->assertOk();
        $row = AuditLog::query()->where('action', 'mcp.tool_call')->latest('id')->firstOrFail();
        self::assertSame('[REDACTED]', $row->metadata_json['arguments']['api_key']);
        self::assertSame(200, mb_strlen($row->metadata_json['arguments']['q']));
        self::assertStringNotContainsString('SUPER-TAJNA', json_encode($row->toArray()));
    }

    public function test_audit_failure_returns_no_data(): void
    {
        $token = $this->mcpToken();
        \Illuminate\Support\Facades\Schema::drop('audit_logs');
        $response = $this->callTool($token, 'catalog_search');
        self::assertArrayHasKey('error', $response->json());
        self::assertStringNotContainsString('MCP-SKU-1', $response->getContent());
    }

    public function test_tool_requires_gate_permission(): void
    {
        $registry = app(ToolRegistry::class);
        $registry->register(new class extends Tool {
            public function name(): string { return 'fake_backups'; }
            public function description(): string { return 'x'; }
            public function permission(): string { return 'backups.manage'; }
            public function properties(): array { return []; }
            public function spec(): FieldSpec { return new FieldSpec(safe: ['ok']); }
            public function run(array $args, ToolContext $ctx): array { return ['data' => ['ok' => 1]]; }
        });
        $tokenModel = PersonalAccessToken::findToken($this->mcpToken());
        $message = ['jsonrpc' => '2.0', 'id' => 9, 'method' => 'tools/call', 'params' => ['name' => 'fake_backups', 'arguments' => []]];

        // SuperAdministrator ima dozvolu, korisnik bez nje dobija grešku iz Gate-a (iste dozvole kao web).
        $allowed = app(\App\Mcp\McpServer::class)->handle($message, $this->super, $tokenModel, request());
        self::assertFalse($allowed['result']['isError']);
        $denied = app(\App\Mcp\McpServer::class)->handle($message, $this->agent, $tokenModel, request());
        self::assertTrue($denied['result']['isError']);
        self::assertStringContainsString('dozvolu', $denied['result']['structuredContent']['error']);
    }

    public function test_commands_issue_and_revoke(): void
    {
        $code = Artisan::call('mcp:token', ['email' => $this->super->email, '--label' => 'telefon', '--days' => 3]);
        self::assertSame(0, $code);
        $output = Artisan::output();
        self::assertStringContainsString('MCP token', $output);
        preg_match('/\n(\d+\|[A-Za-z0-9]+)\n/', $output, $m);
        self::assertNotEmpty($m[1] ?? null, 'Token mora biti ispisan jednom.');
        $this->rpc($m[1], 'ping')->assertOk();
        // Token se ne bilježi u audit_logs.
        self::assertStringNotContainsString(explode('|', $m[1], 2)[1], json_encode(AuditLog::query()->get()->toArray()));

        self::assertSame(1, Artisan::call('mcp:token', ['email' => $this->agent->email]));
        self::assertSame(1, Artisan::call('mcp:token', ['email' => 'nema@example.test']));

        $regular = $this->super->createToken('Android', ['*'], now()->addDay());
        self::assertSame(0, Artisan::call('mcp:revoke', ['--all' => true]));
        $this->rpc($m[1], 'ping')->assertUnauthorized();
        self::assertNotNull(PersonalAccessToken::query()->find($regular->accessToken->id), 'Obični API token se ne opoziva.');
        self::assertSame(1, Artisan::call('mcp:revoke'));
    }

    public function test_route_inventory_adds_exactly_two_routes_outside_api_and_web_groups(): void
    {
        $mcp = collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => $r->uri() === 'mcp');
        self::assertSame(['GET', 'POST'], $mcp->flatMap(fn ($r) => array_diff($r->methods(), ['HEAD']))->sort()->values()->all());
        foreach ($mcp as $route) {
            $middleware = $route->gatherMiddleware();
            self::assertNotContains('web', $middleware);
            self::assertNotContains('api', $middleware);
            self::assertContains(\App\Http\Middleware\AuthenticateMcpToken::class, $middleware);
        }
    }

    public function test_write_tools_are_blocked_in_phase_one_and_guarded_for_later(): void
    {
        $registry = app(ToolRegistry::class);
        $fake = new class extends Tool {
            public int $executed = 0;
            public function name(): string { return 'fake_write'; }
            public function description(): string { return 'x'; }
            public function permission(): string { return 'catalog.view'; }
            public function properties(): array { return ['value' => ['type' => 'integer']]; }
            public function spec(): FieldSpec { return new FieldSpec(safe: ['done']); }
            public function isWrite(): bool { return true; }
            public function preview(array $args, ToolContext $ctx): array { return ['will_change' => $args['value'] ?? null]; }
            public function run(array $args, ToolContext $ctx): array { $this->executed++; return ['data' => ['done' => true]]; }
        };
        $registry->register($fake);
        $token = $this->mcpToken();

        // Faza 1: nijedan registrovan alat ne piše, a alat za pisanje se ne vidi u spisku i ne izvršava.
        self::assertNotContains('fake_write', array_column($this->rpc($token, 'tools/list')->json('result.tools'), 'name'));
        self::assertTrue($this->callTool($token, 'fake_write', ['value' => 1])->json('result.isError'));
        self::assertSame(0, $fake->executed);

        config(['mcp.write_enabled' => true]);
        // Token sa samo mcp:read ne može pisati.
        self::assertTrue($this->callTool($token, 'fake_write', ['value' => 1])->json('result.isError'));
        self::assertSame(0, $fake->executed);

        $writeToken = $this->super->createToken('mcp:pisanje', ['mcp:read', 'mcp:write'], now()->addDay())->plainTextToken;
        $first = $this->callTool($writeToken, 'fake_write', ['value' => 7])->assertOk();
        self::assertTrue($first->json('result.structuredContent.requires_confirmation'));
        self::assertSame(['will_change' => 7], $first->json('result.structuredContent.preview'));
        self::assertSame(0, $fake->executed);
        $confirmation = $first->json('result.structuredContent.confirm_token');

        // Potvrda je vezana za tačne argumente.
        self::assertTrue($this->callTool($writeToken, 'fake_write', ['value' => 8, 'confirm_token' => $confirmation])->json('result.isError'));
        self::assertSame(0, $fake->executed);
        $ok = $this->callTool($writeToken, 'fake_write', ['value' => 7, 'confirm_token' => $confirmation])->assertOk();
        self::assertFalse($ok->json('result.isError'));
        self::assertSame(1, $fake->executed);

        $row = AuditLog::query()->where('action', 'mcp.tool_call')->latest('id')->firstOrFail();
        self::assertTrue($row->metadata_json['write']);
        self::assertSame('[REDACTED]', $row->metadata_json['arguments']['confirm_token']);
    }

    public function test_daily_write_cap_and_confirmation_expiry(): void
    {
        $guard = new WriteGuard();
        config(['mcp.write_daily_cap' => 2]);
        self::assertTrue($guard->consume(42));
        self::assertTrue($guard->consume(42));
        self::assertFalse($guard->consume(42));
        self::assertTrue($guard->consume(43));

        $confirmation = $guard->issueConfirmation(1, 'x', ['a' => 1]);
        self::assertTrue($guard->verifyConfirmation($confirmation, 1, 'x', ['a' => 1]));
        self::assertFalse($guard->verifyConfirmation($confirmation, 2, 'x', ['a' => 1]));
        self::assertFalse($guard->verifyConfirmation($confirmation, 1, 'y', ['a' => 1]));
        $this->travel(6)->minutes();
        self::assertFalse($guard->verifyConfirmation($confirmation, 1, 'x', ['a' => 1]));
    }
}
