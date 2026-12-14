<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\OrderEmailOutbox;
use App\Models\Role;
use App\Models\User;
use App\Services\SystemHealthService;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** SA-03: "Stanje sistema" board (green/yellow/red), SuperAdministrator only. Author: Ald1n <https://ald1n.com> */
final class SystemStatusBoardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
    }

    private function person(string $role): User
    {
        return User::query()->create([
            'role_id' => Role::query()->where('slug', $role)->valueOrFail('id'),
            'username' => 'board-'.$role, 'email' => 'board-'.$role.'@example.test',
            'password_hash' => Hash::make('Secret123!'), 'status' => 'active',
        ]);
    }

    /** A fully healthy inspect() result, so the board verdict depends only on the pieces under test. */
    private function report(?int $heartbeatAge = 1): array
    {
        $ok = static fn (string $key): array => ['key' => $key, 'label' => $key, 'status' => 'healthy', 'message' => 'ok'];

        return [
            'status' => 'healthy',
            'checks' => array_map($ok, ['app_debug', 'database', 'migrations', 'scheduler', 'backup', 'errors']),
            'metrics' => [
                'php_version' => PHP_VERSION, 'laravel_version' => '13', 'app_version' => '9.9.9',
                'log_errors_24h' => 0, 'last_backup_at' => now()->subHours(2)->toIso8601String(),
                'scheduler_heartbeat_age_min' => $heartbeatAge,
            ],
            'checked_at' => now()->toIso8601String(),
        ];
    }

    private function item(array $board, string $key): array
    {
        return collect($board['items'])->firstWhere('key', $key);
    }

    private function outbox(string $status, ?string $scheduledFor = null): void
    {
        OrderEmailOutbox::query()->create([
            'recipient_email' => 'x@example.test', 'event_type' => 'order.created', 'dedupe_key' => bin2hex(random_bytes(16)),
            'batch_key' => 'b', 'subject' => 's', 'message' => 'm', 'status' => $status, 'scheduled_for' => $scheduledFor,
        ]);
    }

    public function test_green_when_everything_is_fine(): void
    {
        $board = app(SystemHealthService::class)->statusBoard($this->report());

        self::assertSame('healthy', $board['status']);
        self::assertSame(0, $board['counts']['critical'] + $board['counts']['warning']);
        self::assertSame('Isključen', $this->item($board, 'mcp')['value']);
    }

    public function test_yellow_for_failed_mail_and_unconfirmed_cron(): void
    {
        $this->outbox('failed');
        $service = app(SystemHealthService::class);

        $board = $service->statusBoard($this->report());
        self::assertSame('warning', $board['status']);
        self::assertSame('warning', $this->item($board, 'mail_queue')['status']);

        $unconfirmed = $service->statusBoard($this->report(null));
        self::assertSame('Nepotvrđeno', $this->item($unconfirmed, 'scheduler')['value']);
        self::assertSame('warning', $this->item($unconfirmed, 'scheduler')['status']);
    }

    public function test_stale_pending_mail_is_a_warning_but_future_scheduled_mail_is_not(): void
    {
        $this->outbox('pending', now()->addHour()->toDateTimeString());
        self::assertSame('healthy', $this->item(app(SystemHealthService::class)->statusBoard($this->report()), 'mail_queue')['status']);

        $this->outbox('retry', now()->subHours(3)->toDateTimeString());
        self::assertSame('warning', $this->item(app(SystemHealthService::class)->statusBoard($this->report()), 'mail_queue')['status']);
    }

    public function test_red_when_cron_heartbeat_is_stale(): void
    {
        $board = app(SystemHealthService::class)->statusBoard($this->report(45));

        self::assertSame('critical', $board['status']);
        self::assertSame('critical', $this->item($board, 'scheduler')['status']);
        self::assertSame(1, $board['counts']['critical']);
    }

    public function test_board_never_exposes_secrets(): void
    {
        config(['mcp.enabled' => true]);
        $json = json_encode(app(SystemHealthService::class)->statusBoard($this->report()));

        self::assertStringNotContainsString((string) config('app.key'), (string) $json);
        self::assertStringNotContainsString((string) config('database.connections.'.config('database.default').'.password'), (string) $json);
        self::assertSame('Uključen', $this->item(json_decode((string) $json, true), 'mcp')['value']);
    }

    public function test_only_superadmin_sees_the_board_on_the_health_page(): void
    {
        $this->actingAs($this->person('superadmin'))->get('/admin/settings/system-health')
            ->assertOk()->assertSee('data-system-status-board', false)->assertSee('Stanje sistema')
            ->assertSee(route('admin.settings.smtp.index'), false)->assertSee(route('admin.audit.index'), false);

        $this->actingAs($this->person('admin'))->get('/admin/settings/system-health')
            ->assertOk()->assertDontSee('data-system-status-board', false);
    }

    public function test_only_superadmin_sees_the_dashboard_card(): void
    {
        $this->actingAs($this->person('superadmin'))->get('/')->assertOk()->assertSee('data-dashboard-system-status', false);
        $this->actingAs($this->person('admin'))->get('/')->assertOk()->assertDontSee('data-dashboard-system-status', false);
    }
}
