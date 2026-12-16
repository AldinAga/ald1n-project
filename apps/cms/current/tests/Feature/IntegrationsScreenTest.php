<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mcp\McpTokenService;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\AdFeedTokenService;
use App\Services\SettingsService;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

/**
 * SuperAdministrator screen "Integracije": MCP tokens and the trazimnudim feed token.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class IntegrationsScreenTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Secret123!';
    private const ENV_TOKEN = 'env-feed-token-0123456789abcdef0123456789abcdef';
    private const FEED = '/feed/trazimnudim.json';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        $this->withoutMiddleware(ThrottleRequests::class);
        config()->set('public_storefront.enabled', true);
        config()->set('app.url', 'https://cms.example.test');
        config()->set('services.ad_feed.trazimnudim_token_sha256', hash('sha256', self::ENV_TOKEN));
        app(SettingsService::class)->putMany(['public_storefront_open' => '1', 'eur_rsd_rate' => '117.78'], null);
        Storage::fake('public');
    }

    private function member(string $role): User
    {
        return User::query()->create([
            'role_id' => Role::query()->where('slug', $role)->valueOrFail('id'),
            'user_group_id' => $role === 'user' ? 1 : null,
            'username' => 'int-'.$role,
            'email' => 'int-'.$role.'@example.test',
            'first_name' => 'Int',
            'password_hash' => Hash::make(self::PASSWORD),
            'status' => 'active',
        ]);
    }

    private function revealed(string $html): string
    {
        self::assertSame(1, preg_match('/id="token-reveal-value" readonly value="([^"]+)"/', $html, $m), 'Raw token is not shown in the response.');

        return html_entity_decode($m[1]);
    }

    private function allAuditText(): string
    {
        return (string) json_encode(AuditLog::query()->get()->toArray());
    }

    public function test_only_superadmin_can_open_and_use_the_screen(): void
    {
        $this->get('/admin/settings/integrations')->assertRedirect();

        foreach (['admin', 'user'] as $role) {
            $this->actingAs($this->member($role));
            $this->get('/admin/settings/integrations')->assertForbidden();
            $this->post('/admin/settings/integrations/mcp', ['label' => 'x', 'days' => 7, 'current_password' => self::PASSWORD])->assertForbidden();
            $this->post('/admin/settings/integrations/feed', ['current_password' => self::PASSWORD])->assertForbidden();
            $this->delete('/admin/settings/integrations/feed')->assertForbidden();
            $this->delete('/admin/settings/integrations/mcp/1')->assertForbidden();
        }
        self::assertSame(0, PersonalAccessToken::query()->count());

        $this->actingAs($this->member('superadmin'))->get('/admin/settings/integrations')
            ->assertOk()->assertSee('Integracije')->assertSee('Feed trazimnudim');
    }

    public function test_settings_hub_links_the_screen_for_superadmin_only(): void
    {
        $this->actingAs($this->member('superadmin'))->get('/admin/settings')->assertOk()->assertSee(route('admin.settings.integrations.index'), false);
        $this->actingAs($this->member('admin'))->get('/admin/settings')->assertOk()->assertDontSee(route('admin.settings.integrations.index'), false);
    }

    public function test_issue_and_generate_routes_are_throttled(): void
    {
        foreach (['admin.settings.integrations.mcp.issue', 'admin.settings.integrations.feed.generate'] as $name) {
            $middleware = Route::getRoutes()->getByName($name)->gatherMiddleware();
            self::assertContains('throttle:admin-write', $middleware, $name);
            self::assertContains('throttle:integrations-issue', $middleware, $name);
        }
    }

    public function test_issuing_requires_the_correct_password(): void
    {
        $this->actingAs($this->member('superadmin'));
        $this->post('/admin/settings/integrations/mcp', ['label' => 'desktop', 'days' => 30])->assertSessionHasErrors('current_password');
        $this->post('/admin/settings/integrations/mcp', ['label' => 'desktop', 'days' => 30, 'current_password' => 'wrong-password'])->assertSessionHasErrors('current_password');
        $this->post('/admin/settings/integrations/feed', [])->assertSessionHasErrors('current_password');
        $this->post('/admin/settings/integrations/feed', ['current_password' => 'wrong-password'])->assertSessionHasErrors('current_password');

        self::assertSame(0, PersonalAccessToken::query()->count());
        self::assertFalse(app(SettingsService::class)->hasStoredValue(AdFeedTokenService::KEY_HASH));
    }

    public function test_mcp_token_is_issued_read_only_for_the_chosen_term_and_shown_once(): void
    {
        $this->actingAs($this->member('superadmin'));
        $response = $this->post('/admin/settings/integrations/mcp', ['label' => 'desktop', 'days' => 7, 'current_password' => self::PASSWORD]);
        $response->assertOk();
        self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $raw = $this->revealed($response->getContent());

        $row = PersonalAccessToken::findToken($raw);
        self::assertNotNull($row);
        self::assertSame([McpTokenService::ABILITY_READ], $row->abilities);
        self::assertStringStartsWith('mcp:desktop-', $row->name);
        self::assertEqualsWithDelta(7, now()->diffInDays($row->expires_at, true), 0.1);

        // Refreshing the page (a plain GET) never shows it again, and it is not parked in the session.
        $this->get('/admin/settings/integrations')->assertOk()->assertDontSee($raw, false)->assertDontSee('token-reveal', false);
        self::assertStringNotContainsString($raw, (string) json_encode(session()->all()));
    }

    public function test_write_capability_and_term_limits(): void
    {
        $this->actingAs($this->member('superadmin'));
        $raw = $this->revealed($this->post('/admin/settings/integrations/mcp', ['label' => 'phone', 'days' => 90, 'write' => '1', 'current_password' => self::PASSWORD])->getContent());
        $row = PersonalAccessToken::findToken($raw);
        self::assertSame([McpTokenService::ABILITY_READ, McpTokenService::ABILITY_WRITE], $row->abilities);
        self::assertEqualsWithDelta(90, now()->diffInDays($row->expires_at, true), 0.1);

        $before = PersonalAccessToken::query()->count();
        $this->post('/admin/settings/integrations/mcp', ['label' => 'phone', 'days' => 91, 'current_password' => self::PASSWORD])->assertSessionHasErrors('days');
        $this->post('/admin/settings/integrations/mcp', ['label' => '<script>', 'days' => 7, 'current_password' => self::PASSWORD])->assertSessionHasErrors('label');
        self::assertSame($before, PersonalAccessToken::query()->count());
    }

    public function test_list_shows_active_tokens_only_and_revoke_removes_one(): void
    {
        $super = $this->member('superadmin');
        $keep = app(McpTokenService::class)->issue($super, 'keep', 30);
        $drop = app(McpTokenService::class)->issue($super, 'drop', 30);
        $expired = app(McpTokenService::class)->issue($super, 'old', 30);
        $expired->accessToken->forceFill(['expires_at' => now()->subDay()])->save();
        $plain = $super->createToken('mobile-login'); // not an MCP token

        $page = $this->actingAs($super)->get('/admin/settings/integrations')->assertOk();
        $page->assertSee('keep')->assertSee('drop')->assertDontSee('old-'.now()->format('Ymd'))->assertDontSee('mobile-login');

        $this->delete('/admin/settings/integrations/mcp/'.$drop->accessToken->id)->assertRedirect(route('admin.settings.integrations.index'));
        self::assertNull(PersonalAccessToken::query()->find($drop->accessToken->id));
        self::assertNotNull(PersonalAccessToken::query()->find($keep->accessToken->id));

        // A normal (non-MCP) token cannot be removed through this screen.
        $this->delete('/admin/settings/integrations/mcp/'.$plain->accessToken->id)->assertNotFound();
        self::assertNotNull(PersonalAccessToken::query()->find($plain->accessToken->id));

        self::assertSame(1, AuditLog::query()->where('action', 'integrations.mcp_revoked')->count());
    }

    public function test_feed_accepts_the_new_token_and_rejects_the_old_and_wrong_ones(): void
    {
        $this->getJson(self::FEED, ['Authorization' => 'Bearer '.self::ENV_TOKEN])->assertOk(); // env reserve works until a token is generated

        $this->actingAs($this->member('superadmin'));
        $response = $this->post('/admin/settings/integrations/feed', ['current_password' => self::PASSWORD])->assertOk();
        self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $raw = $this->revealed($response->getContent());

        $this->getJson(self::FEED, ['Authorization' => 'Bearer '.$raw])->assertOk();
        $this->getJson(self::FEED, ['Authorization' => 'Bearer '.self::ENV_TOKEN])->assertUnauthorized();
        $this->getJson(self::FEED, ['Authorization' => 'Bearer wrong'])->assertUnauthorized();
        $this->getJson(self::FEED)->assertUnauthorized();

        // Only the fingerprint is stored.
        self::assertSame(hash('sha256', $raw), app(SettingsService::class)->get(AdFeedTokenService::KEY_HASH));
        self::assertStringNotContainsString($raw, (string) json_encode(Setting::query()->get()->toArray()));

        $this->get('/admin/settings/integrations')->assertOk()->assertDontSee($raw, false)->assertDontSee('Nema podataka');
    }

    public function test_feed_revoke_answers_401_even_for_the_env_token_and_a_new_token_restores_it(): void
    {
        $this->actingAs($this->member('superadmin'));
        $this->delete('/admin/settings/integrations/feed')->assertRedirect(route('admin.settings.integrations.index'));

        $this->getJson(self::FEED, ['Authorization' => 'Bearer '.self::ENV_TOKEN])->assertUnauthorized();
        $this->get('/admin/settings/integrations')->assertOk()->assertSee('Opozvan');

        $raw = $this->revealed($this->post('/admin/settings/integrations/feed', ['current_password' => self::PASSWORD])->getContent());
        $this->getJson(self::FEED, ['Authorization' => 'Bearer '.$raw])->assertOk();
    }

    public function test_feed_is_off_without_any_token_and_a_corrupt_stored_value_never_falls_back_to_env(): void
    {
        config()->set('services.ad_feed.trazimnudim_token_sha256', '');
        $this->getJson(self::FEED, ['Authorization' => 'Bearer '.self::ENV_TOKEN])->assertNotFound();

        config()->set('services.ad_feed.trazimnudim_token_sha256', hash('sha256', self::ENV_TOKEN));
        app(SettingsService::class)->putMany([AdFeedTokenService::KEY_HASH => 'not-a-fingerprint'], null);
        $this->getJson(self::FEED, ['Authorization' => 'Bearer '.self::ENV_TOKEN])->assertUnauthorized();
    }

    public function test_audit_records_actions_but_never_a_token(): void
    {
        $this->actingAs($this->member('superadmin'));
        $mcp = $this->revealed($this->post('/admin/settings/integrations/mcp', ['label' => 'audit', 'days' => 30, 'current_password' => self::PASSWORD])->getContent());
        $feed = $this->revealed($this->post('/admin/settings/integrations/feed', ['current_password' => self::PASSWORD])->getContent());
        $this->delete('/admin/settings/integrations/feed');

        foreach (['integrations.mcp_issued', 'integrations.feed_generated', 'integrations.feed_revoked'] as $action) {
            self::assertSame(1, AuditLog::query()->where('action', $action)->count(), $action);
        }
        $audit = $this->allAuditText();
        foreach ([$mcp, explode('|', $mcp, 2)[1] ?? $mcp, $feed, hash('sha256', $feed), hash('sha256', $mcp)] as $secret) {
            self::assertStringNotContainsString($secret, $audit);
        }
    }
}
