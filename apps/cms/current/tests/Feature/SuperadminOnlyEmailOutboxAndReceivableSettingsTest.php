<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\OrderEmailOutbox;
use App\Models\Role;
use App\Models\User;
use App\Services\SettingsService;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Primaoci e-mail poruka i opomena naplate su globalna podešavanja: ceo e-mail outbox red i podešavanja/provera
 * potraživanja su samo za SuperAdministratora. Gate::before daje ulozi admin skoro sve, pa čuvar stoji u kontroleru.
 */
final class SuperadminOnlyEmailOutboxAndReceivableSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    private function person(string $role, string $name): User
    {
        return User::query()->create([
            'role_id' => Role::query()->where('slug', $role)->valueOrFail('id'),
            'username' => $name, 'email' => $name.'@example.test', 'first_name' => ucfirst($name),
            'password_hash' => Hash::make('Secret123!'), 'status' => 'active',
        ]);
    }

    /** @return array<string,array{0:string,1:string,2:array<string,mixed>}> */
    public static function guardedRoutes(): array
    {
        $receivables = [
            'receivables_due_soon_days' => 3, 'receivables_reminder_stages' => '0,3,7', 'receivables_attach_document' => 'none',
            'receivables_custom_recipients' => 'extra@example.test',
        ];

        return [
            'web outbox pregled' => ['get', 'admin.settings.order-emails.index', []],
            'web outbox slanje' => ['post', 'admin.settings.order-emails.dispatch', []],
            'web outbox ponovo' => ['post', 'admin.settings.order-emails.retry', []],
            'api outbox pregled' => ['getJson', 'api.v1.admin.system-settings.order-emails.index', []],
            'api outbox slanje' => ['postJson', 'api.v1.admin.system-settings.order-emails.dispatch', []],
            'api outbox ponovo' => ['postJson', 'api.v1.admin.system-settings.order-emails.retry', []],
            'web naplata podešavanja' => ['put', 'admin.receivables.settings.update', $receivables],
            'web naplata provera' => ['post', 'admin.receivables.scan', []],
            'api naplata podešavanja' => ['putJson', 'api.v1.admin.receivables.settings.update', $receivables],
            'api naplata provera' => ['postJson', 'api.v1.admin.receivables.scan', []],
        ];
    }

    private function state(): string
    {
        return json_encode([
            DB::table('settings')->orderBy('setting_key')->get(['setting_key', 'setting_value'])->all(),
            DB::table('order_email_outbox')->orderBy('id')->get()->all(),
            DB::table('audit_logs')->count(),
        ], JSON_THROW_ON_ERROR);
    }

    private function as(User $user, string $verb): void
    {
        str_ends_with($verb, 'Json') ? Sanctum::actingAs($user, ['*']) : $this->actingAs($user);
    }

    /** @param array<string,mixed> $payload */
    #[DataProvider('guardedRoutes')]
    public function test_admin_is_forbidden_and_nothing_changes(string $verb, string $route, array $payload): void
    {
        OrderEmailOutbox::query()->create([
            'recipient_email' => 'kupac@example.test', 'dedupe_key' => hash('sha256', 'guard-test'), 'batch_key' => 'guard-test','event_type' => 'order_created', 'subject' => 'Test', 'status' => 'failed',
            'message' => 'Test', 'scheduled_for' => now()->subHour(), 'attempt_count' => 1, 'last_error' => 'x',
        ]);
        $this->as($this->person('admin', 'adm-guard'), $verb);
        $before = $this->state();

        $this->{$verb}(route($route), $payload)->assertForbidden();

        self::assertSame($before, $this->state());
    }

    /** @param array<string,mixed> $payload */
    #[DataProvider('guardedRoutes')]
    public function test_superadmin_is_not_blocked(string $verb, string $route, array $payload): void
    {
        $this->as($this->person('superadmin', 'owner-guard'), $verb);

        $status = $this->{$verb}(route($route), $payload)->getStatusCode();

        self::assertContains($status, [200, 201, 302], $route.' vraća '.$status);
    }

    public function test_receivable_settings_request_does_not_authorize_a_plain_manager(): void
    {
        $sub = $this->person('user', 'sub-recv');
        DB::table('user_group_permissions')->insert(['group_id' => 1, 'permission_id' => DB::table('permissions')->where('slug', 'receivables.manage')->value('id')]);
        $sub->forceFill(['user_group_id' => 1])->save();
        self::assertTrue($sub->can('receivables.manage'), 'kontrola: dozvola je zaista dodeljena');
        $before = app(SettingsService::class)->all();

        Sanctum::actingAs($sub, ['*']);
        $this->putJson(route('api.v1.admin.receivables.settings.update'), ['receivables_due_soon_days' => 3, 'receivables_reminder_stages' => '0', 'receivables_attach_document' => 'none'])->assertForbidden();

        self::assertSame($before, app(SettingsService::class)->all());
    }
}
