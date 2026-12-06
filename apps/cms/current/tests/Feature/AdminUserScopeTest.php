<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserGroup;
use App\Models\UserLoginSession;
use App\Notifications\CustomerPortalInvitationNotification;
use App\Notifications\ResetPasswordNotification;
use App\Services\CustomerActivationService;
use App\Services\PasswordResetService;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * User management scope: Administrator accounts and the Administrator role belong to the SuperAdmin; everyone else
 * with system.manage_users manages accounts with the role user/customer and their own profile.
 * Every case goes through HTTP (web + API twin) with a fully valid payload, so a 403 comes from the guard itself.
 * Author: Ald1n <https://ald1n.com>
 */
final class AdminUserScopeTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_PASSWORD = 'A-long-password-123';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        // Web answers a saved form with a redirect, the API with 200/201; a validation bounce is not a success.
        TestResponse::macro('assertSuccessfulOrRedirect', function (): TestResponse {
            /** @var TestResponse $this */
            TestCase::assertContains($this->getStatusCode(), [200, 201, 302], (string) $this->getContent());
            if ($this->getStatusCode() === 302) {
                $this->assertSessionHasNoErrors();
            }

            return $this;
        });
    }

    /** @return array<string,array{string}> */
    public static function transports(): array
    {
        return ['web' => ['web'], 'api' => ['api']];
    }

    /**
     * One change per row. Every row except "demote" keeps role_id, so only the target rule (canManage) can refuse
     * it; "demote" asks for an assignable role, so the role rule cannot refuse it either.
     *
     * @return array<string,array{string,string}>
     */
    public static function changesToAnotherAdministrator(): array
    {
        $rows = [];
        foreach (['web', 'api'] as $transport) {
            foreach (['demote', 'block', 'email', 'password', 'group'] as $change) {
                $rows[$transport.' '.$change] = [$transport, $change];
            }
        }

        return $rows;
    }

    #[DataProvider('changesToAnotherAdministrator')]
    public function test_an_administrator_cannot_change_another_administrator(string $transport, string $change): void
    {
        $actor = $this->user('scope-admin', 'admin');
        $other = $this->user('scope-other', 'admin');
        $before = $this->snapshot($other);
        $override = [
            'demote' => ['role_id' => $this->roleId('user'), 'user_group_id' => 1],
            'block' => ['status' => 'blocked'],
            'email' => ['email' => 'changed@example.test'],
            'password' => ['password' => self::NEW_PASSWORD],
            'group' => ['user_group_id' => 1],
        ][$change];

        $this->send($transport, $actor, $other, $this->payload($other, $override))->assertForbidden();
        $this->assertSame($before, $this->snapshot($other));
    }

    #[DataProvider('transports')]
    public function test_an_administrator_cannot_promote_a_subagent_or_a_buyer_to_administrator(string $transport): void
    {
        $actor = $this->user('scope-admin', 'admin');

        foreach (['user', 'customer'] as $role) {
            $target = $this->user('scope-target-'.$role, $role);
            $before = $this->snapshot($target);

            $this->send($transport, $actor, $target, $this->payload($target, ['role_id' => $this->roleId('admin'), 'user_group_id' => null]))
                ->assertForbidden();
            $this->assertSame($before, $this->snapshot($target), $role);
        }
    }

    #[DataProvider('transports')]
    public function test_a_subagent_with_group_granted_user_management_follows_the_same_rules(string $transport): void
    {
        $managers = UserGroup::query()->create([
            'name' => 'Scope managers', 'slug' => 'scope-managers', 'status' => 'active',
            'category_access_mode' => 'all', 'include_uncategorized' => true, 'sort_order' => 50,
        ]);
        // Everything the seeded subagent group carries plus user management, so the subagent below is within reach.
        $managers->permissions()->sync([
            ...UserGroup::query()->findOrFail(1)->permissions()->pluck('permissions.id')->all(),
            ...Permission::query()->where('slug', 'system.manage_users')->pluck('id')->all(),
        ]);
        $actor = $this->user('scope-manager', 'user');
        $actor->forceFill(['user_group_id' => $managers->id])->save();
        $admin = $this->user('scope-admin', 'admin');
        $agent = $this->user('scope-agent', 'user');

        // Control: the permission is live, so the refusals below come from the scope rules.
        $this->send($transport, $actor, $agent, $this->payload($agent, ['first_name' => 'Izmenjeno']))->assertSuccessfulOrRedirect();
        $this->assertSame('Izmenjeno', $agent->fresh()->first_name);

        $before = $this->snapshot($admin);
        $this->send($transport, $actor, $admin, $this->payload($admin, ['role_id' => $this->roleId('user'), 'user_group_id' => 1]))
            ->assertForbidden();
        $this->assertSame($before, $this->snapshot($admin));

        $this->send($transport, $actor, null, $this->newAccount('scope-new-admin', 'admin'))->assertForbidden();
        $this->assertSame(0, User::query()->where('username', 'scope-new-admin')->count());

        $own = $this->snapshot($actor);
        $this->send($transport, $actor, $actor, $this->payload($actor, ['role_id' => $this->roleId('admin'), 'user_group_id' => null]))
            ->assertForbidden();
        $this->assertSame($own, $this->snapshot($actor));
    }

    #[DataProvider('transports')]
    public function test_an_administrator_cannot_create_an_administrator_but_can_create_subagents_and_buyers(string $transport): void
    {
        $actor = $this->user('scope-admin', 'admin');

        $this->send($transport, $actor, null, $this->newAccount('scope-new-admin', 'admin'))->assertForbidden();
        $this->assertSame(0, User::query()->where('username', 'scope-new-admin')->count());

        foreach (['user', 'customer'] as $role) {
            $this->send($transport, $actor, null, $this->newAccount('scope-new-'.$role, $role))->assertSuccessfulOrRedirect();
            $this->assertSame($role, User::query()->where('username', 'scope-new-'.$role)->firstOrFail()->role->slug);
        }
    }

    #[DataProvider('transports')]
    public function test_an_administrator_can_still_edit_and_block_subagents_and_buyers(string $transport): void
    {
        $actor = $this->user('scope-admin', 'admin');

        foreach (['user', 'customer'] as $role) {
            $target = $this->user('scope-target-'.$role, $role);
            $this->send($transport, $actor, $target, $this->payload($target, ['first_name' => 'Izmenjeno', 'status' => 'blocked']))
                ->assertSuccessfulOrRedirect();
            $fresh = $target->fresh();
            $this->assertSame('Izmenjeno', $fresh->first_name);
            $this->assertSame('blocked', $fresh->status);
            $this->assertSame($role, $fresh->role->slug);
        }
    }

    #[DataProvider('transports')]
    public function test_an_administrator_can_edit_his_own_profile_but_not_his_own_role_or_status(string $transport): void
    {
        $actor = $this->user('scope-admin', 'admin');

        $this->send($transport, $actor, $actor, $this->payload($actor, ['first_name' => 'Novo ime', 'phone' => '0601234567']))
            ->assertSuccessfulOrRedirect();
        $this->assertSame('Novo ime', $actor->fresh()->first_name);
        $before = $this->snapshot($actor);

        $this->send($transport, $actor, $actor, $this->payload($actor, ['status' => 'blocked']))->assertForbidden();
        $this->assertSame($before, $this->snapshot($actor), 'own status');
        $this->send($transport, $actor, $actor, $this->payload($actor, ['role_id' => $this->roleId('user'), 'user_group_id' => 1]))
            ->assertForbidden();
        $this->assertSame($before, $this->snapshot($actor), 'own role');
        $this->send($transport, $actor, $actor, $this->payload($actor, ['user_group_id' => 1]))->assertForbidden();
        $this->assertSame($before, $this->snapshot($actor), 'own group');
    }

    #[DataProvider('transports')]
    public function test_a_super_administrator_can_change_his_own_role_and_status_while_another_one_stays_active(string $transport): void
    {
        $this->user('scope-super-stays', 'superadmin');
        $demoted = $this->user('scope-super-demoted', 'superadmin');
        $blocked = $this->user('scope-super-blocked', 'superadmin');

        $this->send($transport, $demoted, $demoted, $this->payload($demoted, ['role_id' => $this->roleId('admin')]))
            ->assertSuccessfulOrRedirect();
        $this->assertSame('admin', $demoted->fresh()->role->slug);

        $this->send($transport, $blocked, $blocked, $this->payload($blocked, ['status' => 'blocked']))->assertSuccessfulOrRedirect();
        $this->assertSame('blocked', $blocked->fresh()->status);
    }

    #[DataProvider('transports')]
    public function test_a_super_administrator_keeps_full_control_over_administrators(string $transport): void
    {
        $super = $this->user('scope-super', 'superadmin');
        $admin = $this->user('scope-admin', 'admin');
        $agent = $this->user('scope-agent', 'user');

        $this->send($transport, $super, $admin, $this->payload($admin, ['email' => 'renamed@example.test', 'status' => 'blocked']))
            ->assertSuccessfulOrRedirect();
        $this->assertSame(['renamed@example.test', 'blocked'], [$admin->fresh()->email, $admin->fresh()->status]);

        $this->send($transport, $super, $agent, $this->payload($agent, ['role_id' => $this->roleId('admin'), 'user_group_id' => null]))
            ->assertSuccessfulOrRedirect();
        $this->assertSame('admin', $agent->fresh()->role->slug);

        $this->send($transport, $super, null, $this->newAccount('scope-new-admin', 'admin'))->assertSuccessfulOrRedirect();
        $this->assertSame('admin', User::query()->where('username', 'scope-new-admin')->firstOrFail()->role->slug);
    }

    #[DataProvider('transports')]
    public function test_a_password_change_by_an_administrator_signs_the_account_out_everywhere(string $transport): void
    {
        $super = $this->user('scope-admin', 'admin');
        $agent = $this->user('scope-agent', 'user');
        $agent->forceFill(['remember_token' => 'old-remember-token'])->save();
        $token = $agent->createToken('old-api-token');
        $session = UserLoginSession::query()->create([
            'user_id' => $agent->id, 'session_hash' => hash('sha256', 'scope-browser'),
            'logged_in_at' => now(), 'last_seen_at' => now(), 'remembered' => true,
        ]);
        $device = $this->mobileDevice($agent, (int) $token->accessToken->id);
        $this->restoreCredential($agent);
        $this->pendingTokens($agent);
        // History stays: a used reset link and an accepted invitation are records, not open doors.
        DB::table('password_reset_tokens')->insert([
            'user_id' => $agent->id, 'token_hash' => hash('sha256', 'used-reset'), 'expires_at' => now()->addHour(), 'used_at' => now(),
        ]);
        DB::table('user_activation_tokens')->insert([
            'user_id' => $agent->id, 'token_hash' => hash('sha256', 'accepted-invite'), 'expires_at' => now()->addHour(), 'accepted_at' => now(),
        ]);
        // A second account with the same kinds of rows: nothing of it may be touched.
        $bystander = $this->user('scope-bystander', 'user');
        $bystanderDevice = $this->mobileDevice($bystander, (int) $bystander->createToken('bystander')->accessToken->id, 'b79c7e9b-d248-4f64-8c80-4cf964be313f');
        $this->restoreCredential($bystander);
        $this->pendingTokens($bystander);

        // Control: an edit without a new password signs nobody out.
        $this->send($transport, $super, $agent, $this->payload($agent, ['first_name' => 'Bez lozinke']))->assertSuccessfulOrRedirect();
        $this->assertNull($session->fresh()->revoked_at);
        $this->assertSame('old-remember-token', $agent->fresh()->remember_token);
        $this->assertSame(1, $agent->tokens()->count());
        $this->assertNull(DB::table('mobile_devices')->where('id', $device)->value('revoked_at'));
        $this->assertSame(1, DB::table('restore_credentials')->where('user_id', $agent->id)->count());

        $this->send($transport, $super, $agent, $this->payload($agent, ['password' => self::NEW_PASSWORD]))->assertSuccessfulOrRedirect();
        $fresh = $agent->fresh();
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, (string) $fresh->password_hash));
        $this->assertNotNull($session->fresh()->revoked_at, 'tracked web session must be revoked');
        $this->assertSame((int) $super->id, (int) $session->fresh()->revoked_by);
        $this->assertNotSame('old-remember-token', $fresh->remember_token);
        $this->assertSame(60, strlen((string) $fresh->remember_token));
        $this->assertSame(0, $agent->tokens()->count());
        $phone = DB::table('mobile_devices')->where('id', $device)->first();
        $this->assertNotNull($phone->revoked_at, 'the phone must not stay linked');
        $this->assertNull($phone->push_token);
        $this->assertNull($phone->push_token_hash);
        $this->assertNull($phone->personal_access_token_id);
        $this->assertSame(0, (int) $phone->notifications_enabled);
        $this->assertSame(0, DB::table('restore_credentials')->where('user_id', $agent->id)->count());
        $this->assertSame(0, DB::table('password_reset_tokens')->where('user_id', $agent->id)->whereNull('used_at')->count(), 'open reset links end with the old password');
        $this->assertSame(0, DB::table('user_activation_tokens')->where('user_id', $agent->id)->whereNull('accepted_at')->count(), 'open invitations end with the old password');
        $this->assertSame(1, DB::table('password_reset_tokens')->where('user_id', $agent->id)->count(), 'the used reset link stays as history');
        $this->assertSame(1, DB::table('user_activation_tokens')->where('user_id', $agent->id)->count(), 'the accepted invitation stays as history');

        $this->assertNull(DB::table('mobile_devices')->where('id', $bystanderDevice)->value('revoked_at'));
        $this->assertSame(1, $bystander->tokens()->count());
        $this->assertSame(1, DB::table('restore_credentials')->where('user_id', $bystander->id)->count());
        $this->assertSame(1, DB::table('password_reset_tokens')->where('user_id', $bystander->id)->count());
        $this->assertSame(1, DB::table('user_activation_tokens')->where('user_id', $bystander->id)->count());
    }

    public function test_activating_an_invitation_unlinks_the_phones_of_that_account_only(): void
    {
        Notification::fake();
        $super = $this->user('scope-super', 'superadmin');
        $agent = $this->user('scope-agent', 'user');
        $device = $this->mobileDevice($agent, (int) $agent->createToken('old-api-token')->accessToken->id);
        $this->restoreCredential($agent);
        $bystander = $this->user('scope-bystander', 'user');
        $bystanderDevice = $this->mobileDevice($bystander, (int) $bystander->createToken('bystander')->accessToken->id, 'b79c7e9b-d248-4f64-8c80-4cf964be313f');
        $this->restoreCredential($bystander);

        app(CustomerActivationService::class)->invite($agent, $super);
        $token = '';
        Notification::assertSentTo($agent, CustomerPortalInvitationNotification::class, static function (CustomerPortalInvitationNotification $notice) use (&$token): bool {
            $token = $notice->token;

            return true;
        });
        $this->assertNotNull(app(CustomerActivationService::class)->activate($token, self::NEW_PASSWORD));

        $phone = DB::table('mobile_devices')->where('id', $device)->first();
        $this->assertNotNull($phone->revoked_at);
        $this->assertNull($phone->push_token);
        $this->assertNull($phone->personal_access_token_id);
        $this->assertSame(0, DB::table('restore_credentials')->where('user_id', $agent->id)->count());
        $this->assertNull(DB::table('mobile_devices')->where('id', $bystanderDevice)->value('revoked_at'));
        $this->assertSame(1, DB::table('restore_credentials')->where('user_id', $bystander->id)->count());
    }

    public function test_a_password_reset_also_removes_restore_credentials(): void
    {
        Notification::fake();
        $agent = $this->user('scope-agent', 'user');
        $this->restoreCredential($agent);
        $other = $this->user('scope-other-agent', 'user');
        $this->restoreCredential($other);

        app(PasswordResetService::class)->sendResetLink((string) $agent->email);
        $token = '';
        Notification::assertSentTo($agent, ResetPasswordNotification::class, static function (ResetPasswordNotification $notice) use (&$token): bool {
            $token = $notice->token;

            return true;
        });
        $this->assertTrue(app(PasswordResetService::class)->resetPassword($token, self::NEW_PASSWORD));

        $this->assertSame(0, DB::table('restore_credentials')->where('user_id', $agent->id)->count());
        $this->assertSame(1, DB::table('restore_credentials')->where('user_id', $other->id)->count(), 'other accounts keep theirs');
    }

    public function test_api_locks_other_administrators_and_offers_an_administrator_only_delegated_roles(): void
    {
        $admin = $this->user('scope-admin', 'admin');
        $other = $this->user('scope-other', 'admin');
        $agent = $this->user('scope-agent', 'user');
        $buyer = $this->user('scope-buyer', 'customer');

        Sanctum::actingAs($admin, ['*']);
        $list = $this->getJson('/api/v1/admin/users?per_page=100')->assertOk();
        $manageable = collect($list->json('data'))->pluck('can_manage', 'id')->all();
        $this->assertEquals(
            [$admin->id => true, $other->id => false, $agent->id => true, $buyer->id => true],
            array_intersect_key($manageable, [$admin->id => 1, $other->id => 1, $agent->id => 1, $buyer->id => 1]),
        );
        $this->assertEqualsCanonicalizing(['user', 'customer'], collect($list->json('filter_options.roles'))->pluck('slug')->all());
        $this->assertEqualsCanonicalizing(
            ['user', 'customer'],
            collect($this->getJson('/api/v1/admin/users/options')->assertOk()->json('data.roles'))->pluck('slug')->all(),
        );
        $this->assertFalse($this->getJson('/api/v1/admin/users/'.$other->id)->assertOk()->json('data.can_manage'));

        Sanctum::actingAs($this->user('scope-super', 'superadmin'), ['*']);
        $this->assertTrue($this->getJson('/api/v1/admin/users/'.$other->id)->assertOk()->json('data.can_manage'));
        $this->assertEqualsCanonicalizing(
            ['superadmin', 'admin', 'user', 'customer'],
            collect($this->getJson('/api/v1/admin/users/options')->assertOk()->json('data.roles'))->pluck('slug')->all(),
        );
    }

    public function test_web_list_hides_the_editor_of_other_administrators_and_roles_an_administrator_may_not_assign(): void
    {
        $admin = $this->user('scope-admin', 'admin');
        $other = $this->user('scope-other', 'admin');
        $agent = $this->user('scope-agent', 'user');
        $adminRole = $this->roleId('admin');
        // Matched by label: group and role ids overlap, so an option value alone would not identify the role.
        $adminOption = '>'.Role::query()->whereKey($adminRole)->value('name').'</option>';

        $this->actingAs($admin)->get('/admin/users')->assertOk()
            ->assertSee('action="'.route('admin.users.update', $agent).'"', false)
            ->assertSee('action="'.route('admin.users.update', $admin).'"', false)
            ->assertDontSee('action="'.route('admin.users.update', $other).'"', false)
            ->assertDontSee($adminOption, false)
            // Own role and status travel as fixed values, so saving one's own profile is not a role change.
            ->assertSee('<input type="hidden" name="role_id" value="'.$adminRole.'">', false)
            ->assertSee('<input type="hidden" name="status" value="active">', false);

        $this->actingAs($this->user('scope-super', 'superadmin'))->get('/admin/users')->assertOk()
            ->assertSee('action="'.route('admin.users.update', $other).'"', false)
            ->assertSee($adminOption, false);
    }

    private function send(string $transport, User $actor, ?User $target, array $payload): TestResponse
    {
        if ($transport === 'api') {
            Sanctum::actingAs($actor, ['*']);

            return $target === null
                ? $this->postJson('/api/v1/admin/users', $payload)
                : $this->putJson('/api/v1/admin/users/'.$target->id, $payload);
        }

        return $target === null
            ? $this->actingAs($actor)->post('/admin/users', $payload)
            : $this->actingAs($actor)->put('/admin/users/'.$target->id, $payload);
    }

    private function user(string $username, string $role): User
    {
        return User::query()->create([
            'role_id' => $this->roleId($role),
            'user_group_id' => $role === 'user' ? 1 : null,
            'username' => $username,
            'email' => $username.'@example.test',
            'first_name' => ucfirst($username),
            'password_hash' => Hash::make('Secret123!'),
            'status' => 'active',
        ]);
    }

    private function mobileDevice(User $user, int $tokenId, string $installation = 'a79c7e9b-d248-4f64-8c80-4cf964be313f'): int
    {
        return (int) DB::table('mobile_devices')->insertGetId([
            'user_id' => $user->id, 'personal_access_token_id' => $tokenId,
            'installation_id' => $installation,
            'platform' => 'android', 'push_provider' => 'expo',
            'push_token' => 'test-push-'.$user->id, 'push_token_hash' => hash('sha256', 'test-push-'.$user->id),
            'notifications_enabled' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** One unused password-reset link and one unaccepted invitation. */
    private function pendingTokens(User $user): void
    {
        DB::table('password_reset_tokens')->insert([
            'user_id' => $user->id, 'token_hash' => hash('sha256', 'reset-'.$user->id), 'expires_at' => now()->addHour(),
        ]);
        DB::table('user_activation_tokens')->insert([
            'user_id' => $user->id, 'token_hash' => hash('sha256', 'invite-'.$user->id), 'expires_at' => now()->addHour(),
        ]);
    }

    private function restoreCredential(User $user): void
    {
        DB::table('restore_credentials')->insert([
            'user_id' => $user->id, 'name' => 'Test phone', 'credential_id' => 'scope-credential-'.$user->id,
            'credential' => '{}', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function roleId(string $slug): int
    {
        return (int) Role::query()->where('slug', $slug)->valueOrFail('id');
    }

    /** @return array<string,mixed> */
    private function payload(User $user, array $override = []): array
    {
        return array_merge([
            'role_id' => (int) $user->role_id,
            'user_group_id' => $user->user_group_id,
            'username' => $user->username,
            'email' => $user->email,
            'first_name' => $user->first_name,
            'status' => $user->status,
        ], $override);
    }

    /** @return array<string,mixed> */
    private function newAccount(string $username, string $role): array
    {
        return [
            'role_id' => $this->roleId($role),
            'user_group_id' => $role === 'user' ? 1 : null,
            'username' => $username,
            'email' => $username.'@example.test',
            'status' => 'active',
            'password' => self::NEW_PASSWORD,
        ];
    }

    /** @return array<string,mixed> */
    private function snapshot(User $user): array
    {
        return User::query()->findOrFail($user->id)
            ->only(['role_id', 'user_group_id', 'username', 'email', 'first_name', 'status', 'password_hash']);
    }
}
