<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mcp\McpTokenService;
use App\Models\SecurityEvent;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\Support\McpFixtures;
use Tests\TestCase;

/** Ojačavanje MCP provjere tokena: izolacija od API-ja, sigurnosni dnevnik, PII u reviziji, rok tokena, spisak alata. */
final class McpHardeningTest extends TestCase
{
    use McpFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        config(['mcp.enabled' => true, 'mcp.redact_pii' => false, 'mcp.write_enabled' => false]);
        $this->seedMcpFixture();
    }

    private function bearer(string $plain): array
    {
        return ['Authorization' => 'Bearer '.$plain];
    }

    public function test_mcp_token_is_rejected_on_every_api_route_without_permission_middleware(): void
    {
        $mcp = $this->mcpToken();

        $this->getJson('/api/v1/me', $this->bearer($mcp))->assertForbidden();
        $this->getJson('/api/v1/bootstrap', $this->bearer($mcp))->assertForbidden();
        $this->postJson('/api/v1/auth/restore/register', [], $this->bearer($mcp))->assertForbidden();
        // Javna ruta bez auth:sanctum: token se odbija i ovdje.
        $this->postJson('/api/v1/auth/password/forgot', ['email' => 'x@example.test'], $this->bearer($mcp))->assertForbidden();
    }

    public function test_token_is_rejected_by_name_prefix_or_by_either_mcp_ability(): void
    {
        $byName = $this->super->createToken('mcp:samo-naziv', ['*'], now()->addDay())->plainTextToken;
        $byRead = $this->super->createToken('Android', ['mcp:read'], now()->addDay())->plainTextToken;
        $byWrite = $this->super->createToken('Android', ['mcp:write'], now()->addDay())->plainTextToken;

        foreach ([$byName, $byRead, $byWrite] as $plain) {
            $this->getJson('/api/v1/me', $this->bearer($plain))->assertForbidden();
        }
    }

    public function test_regular_mobile_token_still_works_and_mcp_still_works_with_mcp_token(): void
    {
        // Bez tokena prvo: guard u istom procesu testa pamti korisnika iz prethodnog zahtjeva.
        $this->getJson('/api/v1/me')->assertUnauthorized();

        $mobile = $this->super->createToken('Android', ['*'], now()->addDay())->plainTextToken;
        $this->getJson('/api/v1/me', $this->bearer($mobile))->assertOk();
        $this->rpc($this->mcpToken(), 'ping')->assertOk();
    }

    public function test_failed_mcp_authentication_is_recorded_without_the_token(): void
    {
        $secret = 'nepostojeci-tajni-token-12345';
        $this->rpc('1|'.$secret, 'ping')->assertUnauthorized();

        $event = SecurityEvent::query()->where('event_type', 'mcp.auth_failed')->sole();
        self::assertSame('warning', $event->severity);
        self::assertNotEmpty($event->ip_address);
        self::assertSame(401, $event->context_json['status']);
        self::assertSame('unknown_token', $event->context_json['reason']);
        self::assertStringNotContainsString($secret, json_encode($event->toArray()));

        $noAbility = $this->super->createToken('mcp:bez-sposobnosti', ['catalog.view'], now()->addDay())->plainTextToken;
        $this->rpc($noAbility, 'ping')->assertForbidden();
        $forbidden = SecurityEvent::query()->where('event_type', 'mcp.auth_failed')->latest('id')->firstOrFail();
        self::assertSame(403, $forbidden->context_json['status']);
        self::assertSame('missing_ability', $forbidden->context_json['reason']);
        self::assertStringNotContainsString(explode('|', $noAbility, 2)[1], json_encode(SecurityEvent::query()->get()->toArray()));
    }

    public function test_rate_limited_authentication_is_recorded_once_per_window(): void
    {
        config(['mcp.auth_failures_per_minute' => 1]);
        $this->rpc('x|y', 'ping')->assertUnauthorized();
        $this->rpc('x|y', 'ping')->assertStatus(429);
        $this->rpc('x|y', 'ping')->assertStatus(429);

        $limited = SecurityEvent::query()->where('event_type', 'mcp.auth_failed')->get()->filter(static fn (SecurityEvent $e): bool => $e->context_json['status'] === 429);
        self::assertCount(1, $limited);
    }

    public function test_refused_write_is_recorded_without_arguments_or_token(): void
    {
        config(['mcp.write_enabled' => true]);
        $readOnly = $this->mcpToken();
        $args = ['product_id' => $this->product->id, 'status' => 'inactive'];

        self::assertTrue($this->callTool($readOnly, 'set_product_status', $args)->json('result.isError'));

        $event = SecurityEvent::query()->where('event_type', 'mcp.write_denied')->sole();
        self::assertSame('warning', $event->severity);
        self::assertSame('set_product_status', $event->context_json['tool']);
        self::assertSame('missing_ability', $event->context_json['reason']);
        self::assertNotEmpty($event->ip_address);
        self::assertStringNotContainsString(explode('|', $readOnly, 2)[1], json_encode($event->toArray()));

        // Pogrešna potvrda je također odbijeno pisanje.
        $writeToken = $this->super->createToken('mcp:pisanje', ['mcp:read', 'mcp:write'], now()->addDay())->plainTextToken;
        self::assertTrue($this->callTool($writeToken, 'set_product_status', $args + ['confirm_token' => '9999999999.pogresno'])->json('result.isError'));
        self::assertSame('confirmation_invalid', SecurityEvent::query()->where('event_type', 'mcp.write_denied')->latest('id')->firstOrFail()->context_json['reason']);
    }

    public function test_audit_subject_is_pii_and_only_its_length_leaves_when_redaction_is_on(): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $this->super->id, 'action' => 'test.subject', 'subject' => 'PII-SUBJECT-Zlatko-Kovac', 'created_at' => now(),
        ]);

        config(['mcp.redact_pii' => true]);
        $body = (string) $this->callTool($this->mcpToken(), 'audit_events_list', ['action' => 'test.subject'])->assertOk()->getContent();
        self::assertStringNotContainsString('PII-SUBJECT', $body);
        self::assertStringNotContainsString('"subject":', $body);
        self::assertStringContainsString('"subject_length":'.mb_strlen('PII-SUBJECT-Zlatko-Kovac'), $body);

        config(['mcp.redact_pii' => false]);
        $open = (string) $this->callTool($this->mcpToken(), 'audit_events_list', ['action' => 'test.subject'])->assertOk()->getContent();
        self::assertStringContainsString('PII-SUBJECT-Zlatko-Kovac', $open);
    }

    public function test_token_lifetime_has_an_upper_bound(): void
    {
        $service = app(McpTokenService::class);

        $max = $service->issue($this->super, 'granica', 90);
        self::assertTrue($max->accessToken->expires_at->between(now()->addDays(90)->subMinute(), now()->addDays(90)->addMinute()));

        try {
            $service->issue($this->super, 'predugo', 91);
            self::fail('Rok iznad granice mora biti odbijen.');
        } catch (\InvalidArgumentException $e) {
            self::assertStringContainsString('90', $e->getMessage());
        }

        // Podrazumijevani rok iz konfiguracije se također ograničava.
        config(['mcp.token_ttl_days' => 400]);
        $default = $service->issue($this->super, 'podrazumijevano');
        self::assertTrue($default->accessToken->expires_at->lte(now()->addDays(90)->addMinute()));

        self::assertSame(1, Artisan::call('mcp:token', ['email' => $this->super->email, '--days' => 91]));
        self::assertSame(0, Artisan::call('mcp:token', ['email' => $this->super->email, '--days' => 90]));
    }

    public function test_tools_list_shows_write_tools_only_to_a_token_with_write_ability(): void
    {
        config(['mcp.write_enabled' => true]);
        $writeToken = $this->super->createToken('mcp:pisanje', ['mcp:read', 'mcp:write'], now()->addDay())->plainTextToken;

        $readNames = array_column($this->rpc($this->mcpToken(), 'tools/list')->json('result.tools'), 'name');
        $writeNames = array_column($this->rpc($writeToken, 'tools/list')->json('result.tools'), 'name');

        self::assertNotContains('set_product_status', $readNames);
        self::assertNotContains('update_product_price_stock', $readNames);
        self::assertContains('set_product_status', $writeNames);
        self::assertContains('update_product_price_stock', $writeNames);
    }
}
