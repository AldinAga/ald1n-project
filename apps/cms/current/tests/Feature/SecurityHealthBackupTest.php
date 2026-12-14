<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Role;
use App\Models\SecurityEvent;
use App\Models\User;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class SecurityHealthBackupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
    }

    public function test_security_headers_and_request_id_are_present(): void
    {
        $response = $this->get('/login')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            // B816 requires the stronger policy; never waive these headers.
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertHeader('X-Request-ID');

        // Symfony may normalize Cache-Control directive order. Verify the
        // complete required semantics, not presentation/order of directives.
        $cache = (string) $response->headers->get('Cache-Control');
        self::assertStringContainsString('private', $cache);
        self::assertStringContainsString('no-store', $cache);
        self::assertStringContainsString('max-age=0', $cache);
    }

    public function test_failed_login_is_written_to_security_events_without_plain_login(): void
    {
        $this->post('/login', ['login' => 'secret-user@example.test', 'password' => 'wrong-password'])
            ->assertSessionHasErrors('login');

        $event = SecurityEvent::query()->where('event_type', 'login.failed')->firstOrFail();
        self::assertArrayHasKey('login_hash', $event->context_json);
        self::assertStringNotContainsString('secret-user@example.test', json_encode($event->context_json));
    }

    public function test_superadmin_can_open_system_health_page(): void
    {
        $this->actingAs($this->superadmin())
            ->get('/admin/settings/system-health')
            ->assertOk()
            ->assertSee('System Health & Backup', false)
            ->assertSee('Privatni backup');
    }

    public function test_prune_failure_shows_message_instead_of_server_error_and_button_asks_for_confirmation(): void
    {
        $this->mock(\App\Services\BackupService::class)
            ->shouldReceive('prune')->once()->andThrow(new \RuntimeException('Nisu pronadjena dva restore-ready backupa'));
        $admin = $this->superadmin();

        $this->actingAs($admin)->get('/admin/settings/system-health')
            ->assertOk()
            ->assertSee('data-confirm-message', false);

        $this->actingAs($admin)->from('/admin/settings/system-health')
            ->post(route('admin.settings.system-health.prune'))
            ->assertRedirect('/admin/settings/system-health')
            ->assertSessionHasErrors('backup');
    }

    public function test_permission_denial_creates_security_event(): void
    {
        $user = User::query()->create([
            'role_id' => Role::query()->where('slug', 'user')->valueOrFail('id'),
            'user_group_id' => 1,
            'username' => 'limited-user',
            'email' => 'limited@example.test',
            'password_hash' => Hash::make('Secret123!'),
            'status' => 'active',
        ]);

        $this->actingAs($user)->get('/admin/settings/system-health')->assertForbidden();
        self::assertTrue(SecurityEvent::query()->where('event_type', 'permission.denied')->exists());
    }

    private function superadmin(): User
    {
        return User::query()->create([
            'role_id' => Role::query()->where('slug', 'superadmin')->valueOrFail('id'),
            'username' => 'health-superadmin',
            'email' => 'health-superadmin@example.test',
            'password_hash' => Hash::make('Secret123!'),
            'status' => 'active',
        ]);
    }
}
