<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserGroup;
use App\Services\AdminUserService;
use App\Services\GoogleAuthService;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Follow-up to the user and group scope rules: invitations, the status lock, the ceiling for the SuperAdministrator-only
 * permissions, the group record for the mobile editor, the web list and the phones of an account whose password changes.
 * Author: Ald1n <https://ald1n.com>
 */
final class AdminUserScopeFollowupTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_PASSWORD = 'Synthetic-New-Password456';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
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

    /** @return array<string,array{string,string}> */
    public static function inactiveStatuses(): array
    {
        $rows = [];
        foreach (['web', 'api'] as $transport) {
            foreach (['pending', 'blocked'] as $status) {
                $rows[$transport.' '.$status] = [$transport, $status];
            }
        }

        return $rows;
    }

    /** @return array<string,array{string,string}> */
    public static function superAdminOnlyPermissions(): array
    {
        $rows = [];
        foreach (['web', 'api'] as $transport) {
            foreach (['backups.manage', 'automation.manage'] as $slug) {
                $rows[$transport.' '.$slug] = [$transport, $slug];
            }
        }

        return $rows;
    }

    // ---- invitation: the status lock ----

    #[DataProvider('inactiveStatuses')]
    public function test_an_invitation_does_not_open_an_inactive_member_of_a_group_the_actor_may_not_hand_out(string $transport, string $status): void
    {
        Notification::fake();
        $actor = $this->user('fu-admin', 'admin');
        $target = $this->member('fu-reserved-member', $this->group('fu-reserved', ['system.manage_users']), $status);

        $this->request($transport, $actor, 'POST', '/customer-portal/users/'.$target->id.'/invite')->assertForbidden();

        $this->assertSame(0, DB::table('user_activation_tokens')->where('user_id', $target->id)->count());
        $this->assertSame($status, $target->fresh()->status);
        Notification::assertNothingSent();
    }

    #[DataProvider('transports')]
    public function test_an_invitation_still_goes_out_where_the_status_lock_does_not_apply(string $transport): void
    {
        Notification::fake();
        $admin = $this->user('fu-admin', 'admin');
        $reserved = $this->group('fu-reserved', ['system.manage_users']);

        // An active member is not opened by anything; a pending member of an ordinary group is the actor's to invite.
        $active = $this->member('fu-active-member', $reserved, 'active');
        $plain = $this->member('fu-pending-plain', $this->group('fu-plain', ['catalog.view']), 'pending');
        // The SuperAdministrator hands out every group.
        $pending = $this->member('fu-pending-reserved', $reserved, 'pending');

        $this->request($transport, $admin, 'POST', '/customer-portal/users/'.$active->id.'/invite')->assertSuccessfulOrRedirect();
        $this->request($transport, $admin, 'POST', '/customer-portal/users/'.$plain->id.'/invite')->assertSuccessfulOrRedirect();
        $this->request($transport, $this->user('fu-super', 'superadmin'), 'POST', '/customer-portal/users/'.$pending->id.'/invite')->assertSuccessfulOrRedirect();

        foreach ([$active, $plain, $pending] as $invited) {
            $this->assertSame(1, DB::table('user_activation_tokens')->where('user_id', $invited->id)->count(), $invited->username);
        }
    }

    public function test_a_failed_invitation_for_a_retired_account_keeps_its_message_instead_of_a_bare_422(): void
    {
        Notification::fake();
        $admin = $this->user('fu-admin', 'admin');
        $retired = $this->user('fu-retired', 'user');
        $retired->forceFill(['retired_at' => now()])->save();

        $response = $this->actingAs($admin)->post('/admin/customer-portal/users/'.$retired->id.'/invite');

        $response->assertRedirect();
        $this->assertStringStartsWith('Poziv nije poslat', (string) session('errors')->first('invitation'));
        $this->assertSame(0, DB::table('user_activation_tokens')->where('user_id', $retired->id)->count());
    }

    // ---- ceiling and the status lock on update ----

    #[DataProvider('superAdminOnlyPermissions')]
    public function test_an_administrator_does_not_hold_the_superadmin_only_permissions_of_a_group(string $transport, string $slug): void
    {
        $admin = $this->user('fu-admin', 'admin');
        $target = $this->member('fu-member', $this->group('fu-superonly', ['catalog.view', $slug]));
        $before = $this->snapshot($target);

        $this->sendUser($transport, $admin, $target, $this->payload($target, ['email' => 'changed@example.test']))->assertForbidden();
        $this->sendUser($transport, $admin, $target, $this->payload($target, ['password' => self::NEW_PASSWORD]))->assertForbidden();
        $this->assertSame($before, $this->snapshot($target));

        if ($transport === 'api') {
            $this->assertFalse($this->getJson('/api/v1/admin/users/'.$target->id)->assertOk()->json('data.can_manage'));
        }

        // Control: the SuperAdministrator holds them.
        $this->sendUser($transport, $this->user('fu-super', 'superadmin'), $target, $this->payload($target, ['email' => 'changed@example.test']))
            ->assertSuccessfulOrRedirect();
        $this->assertSame('changed@example.test', $target->fresh()->email);
    }

    /** @return array<string,array{string,string,string}> */
    public static function statusDirections(): array
    {
        $rows = [];
        foreach (['web', 'api'] as $transport) {
            foreach (['blocked', 'pending'] as $from) {
                $rows[$transport.' '.$from.' to active'] = [$transport, $from, 'active'];
            }
            $rows[$transport.' active to blocked'] = [$transport, 'active', 'blocked'];
        }

        return $rows;
    }

    #[DataProvider('statusDirections')]
    public function test_an_administrator_cannot_change_the_status_of_a_member_of_a_reserved_group_in_either_direction(string $transport, string $from, string $to): void
    {
        $admin = $this->user('fu-admin', 'admin');
        $target = $this->member('fu-member', $this->group('fu-reserved', ['system.manage_users']), $from);
        $before = $this->snapshot($target);

        $this->sendUser($transport, $admin, $target, $this->payload($target, ['status' => $to]))->assertForbidden();
        $this->assertSame($before, $this->snapshot($target));

        // Control: the same account stays editable while the status is what it was.
        $this->sendUser($transport, $admin, $target, $this->payload($target, ['first_name' => 'Izmenjeno']))->assertSuccessfulOrRedirect();
        $this->assertSame('Izmenjeno', $target->fresh()->first_name);
    }

    #[DataProvider('transports')]
    public function test_a_group_that_is_inactive_still_counts_as_reserved_for_the_account_inside_it(string $transport): void
    {
        $admin = $this->user('fu-admin', 'admin');
        $reserved = $this->group('fu-reserved', ['system.manage_users'], 'inactive');
        $plain = $this->group('fu-plain', ['catalog.view']);
        $member = $this->member('fu-member', $reserved);
        $agent = $this->user('fu-agent', 'user');

        $this->sendUser($transport, $admin, $member, $this->payload($member, ['user_group_id' => $plain->id]))->assertForbidden();
        $this->assertSame((int) $reserved->id, (int) $member->fresh()->user_group_id);
        $this->sendUser($transport, $admin, $agent, $this->payload($agent, ['user_group_id' => $reserved->id]))->assertForbidden();
        $this->assertSame(1, (int) $agent->fresh()->user_group_id);
    }

    #[DataProvider('transports')]
    public function test_an_actor_whose_own_group_is_inactive_has_no_user_management(string $transport): void
    {
        $managers = $this->group('fu-managers', ['system.manage_users', 'catalog.view']);
        $actor = $this->member('fu-manager', $managers);
        $agent = $this->member('fu-agent', $this->group('fu-plain', ['catalog.view']));

        // Control: while the group is active the manager edits a member within his own permissions.
        $this->sendUser($transport, $actor, $agent, $this->payload($agent, ['first_name' => 'Prvo']))->assertSuccessfulOrRedirect();
        $this->assertSame('Prvo', $agent->fresh()->first_name);

        $managers->forceFill(['status' => 'inactive'])->save();
        $this->sendUser($transport, $actor->fresh(), $agent, $this->payload($agent, ['first_name' => 'Drugo']))->assertForbidden();
        $this->assertSame('Prvo', $agent->fresh()->first_name);
    }

    public function test_the_refusal_names_what_actually_stopped_the_actor(): void
    {
        $users = app(AdminUserService::class);
        $admin = $this->user('fu-admin', 'admin');
        $otherAdmin = $this->user('fu-other-admin', 'admin');
        $aboveAdmin = $this->member('fu-above-admin', $this->group('fu-backups', ['backups.manage']));
        $manager = $this->member('fu-manager', $this->group('fu-managers', ['system.manage_users', 'catalog.view']));
        $aboveManager = $this->member('fu-above-manager', $this->group('fu-settings', ['catalog.view', 'system.manage_settings']));

        $refusal = function (User $actor, User $target) use ($users): string {
            try {
                $users->update($target, $this->payload($target, ['first_name' => 'Direktno']), $actor);
            } catch (HttpException $exception) {
                $this->assertSame(403, $exception->getStatusCode());

                return $exception->getMessage();
            }
            $this->fail('the change must be refused');
        };

        // Another Administrator is the SuperAdministrator's to change; that sentence is true there.
        $this->assertStringContainsString('SuperAdministrator', $refusal($admin, $otherAdmin));
        // An account above the actor's ceiling is refused for that reason, not for the role of the actor.
        foreach ([$refusal($admin, $aboveAdmin), $refusal($manager, $aboveManager)] as $message) {
            $this->assertStringNotContainsString('SuperAdministrator', $message);
            $this->assertStringContainsString('dozvole', $message);
        }
    }

    // ---- web list ----

    public function test_the_web_list_shows_role_group_and_status_read_only_for_a_member_of_a_group_the_actor_may_not_hand_out(): void
    {
        $admin = $this->user('fu-admin', 'admin');
        $this->member('fu-reserved-member', $this->group('fu-reserved', ['system.manage_users']));
        $locked = 'Članstvo u ovoj grupi, ulogu i status menja samo SuperAdministrator.';

        $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee($locked);
        // The SuperAdministrator hands out every group, so nothing is read-only for him.
        $this->actingAs($this->user('fu-super', 'superadmin'))->get('/admin/users')->assertOk()->assertDontSee($locked);
    }

    public function test_the_web_list_keeps_the_editor_for_a_member_of_an_ordinary_group(): void
    {
        $admin = $this->user('fu-admin', 'admin');
        $this->member('fu-plain-member', $this->group('fu-plain', ['catalog.view']));

        $this->actingAs($admin)->get('/admin/users')->assertOk()
            ->assertDontSee('Članstvo u ovoj grupi, ulogu i status menja samo SuperAdministrator.');
    }

    // ---- group record for the mobile editor ----

    public function test_the_group_record_tells_whether_the_actor_may_manage_it(): void
    {
        $plain = $this->group('fu-plain', ['catalog.view']);
        $reserved = $this->group('fu-reserved', ['system.manage_users']);
        $backups = $this->group('fu-backups', ['backups.manage']);

        Sanctum::actingAs($this->user('fu-admin', 'admin'), ['*']);
        $manage = collect($this->getJson('/api/v1/admin/user-groups')->assertOk()->json('data'))->pluck('can_manage', 'id');
        $this->assertTrue($manage[$plain->id]);
        $this->assertFalse($manage[$reserved->id]);
        $this->assertFalse($manage[$backups->id]);

        // Emptiness is a separate fact: an empty reserved group is still not his to delete.
        $delete = collect($this->getJson('/api/v1/admin/user-groups')->json('data'))->pluck('can_delete', 'id');
        $this->assertTrue($delete[$plain->id]);
        $this->assertFalse($delete[$reserved->id]);

        Sanctum::actingAs($this->user('fu-super', 'superadmin'), ['*']);
        $manage = collect($this->getJson('/api/v1/admin/user-groups')->assertOk()->json('data'))->pluck('can_manage', 'id');
        $this->assertTrue($manage[$reserved->id]);
        $this->assertTrue($manage[$backups->id]);
    }

    // ---- self-registration through Google ----

    public function test_a_google_registration_lands_in_the_standard_group_only_while_it_carries_nothing_reserved(): void
    {
        config(['mobile.google_auth.registration_enabled' => true, 'mobile.google_auth.auto_activate_registration' => false]);
        $standard = UserGroup::query()->where('slug', 'standardni-korisnik')->firstOrFail();
        $google = app(GoogleAuthService::class);
        $register = fn (string $name): User => $google->resolve([
            'sub' => 'fu-sub-'.$name, 'email' => 'fu-'.$name.'@example.test', 'email_verified' => true,
            'hd' => null, 'name' => 'Google '.$name, 'given_name' => null, 'family_name' => null,
        ])['user'];

        $this->assertSame((int) $standard->id, (int) $register('plain')->user_group_id);

        foreach (['system.manage_users', 'system.manage_settings', 'backups.manage', 'automation.manage'] as $slug) {
            $standard->permissions()->attach($this->permissionIds([$slug]));
            $this->assertNull($register('reserved-'.$slug)->user_group_id, $slug);
            $standard->permissions()->detach($this->permissionIds([$slug]));
        }

        $standard->forceFill(['status' => 'inactive'])->save();
        $this->assertNull($register('inactive')->user_group_id);
    }

    // ---- phones of an account whose password is replaced or whose sessions are revoked ----

    public function test_an_api_password_change_unlinks_the_phones_and_restore_credentials_of_that_user_only(): void
    {
        $user = $this->user('fu-self', 'user');
        RateLimiter::clear('account-password|'.$user->id);
        $token = $user->createToken('fu-old');
        $device = $this->mobileDevice($user, (int) $token->accessToken->id);
        $this->restoreCredential($user);
        $bystander = $this->user('fu-bystander', 'user');
        $bystanderDevice = $this->mobileDevice($bystander, (int) $bystander->createToken('fu-bystander')->accessToken->id, 'b79c7e9b-d248-4f64-8c80-4cf964be313f');
        $this->restoreCredential($bystander);

        $this->withToken($token->plainTextToken)->putJson('/api/v1/me/password', [
            'current_password' => 'Secret123!', 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD,
        ])->assertOk();

        $phone = DB::table('mobile_devices')->where('id', $device)->first();
        $this->assertNotNull($phone->revoked_at);
        $this->assertNull($phone->push_token);
        $this->assertNull($phone->personal_access_token_id);
        $this->assertSame(0, DB::table('restore_credentials')->where('user_id', $user->id)->count());
        $this->assertNull(DB::table('mobile_devices')->where('id', $bystanderDevice)->value('revoked_at'));
        $this->assertSame(1, DB::table('restore_credentials')->where('user_id', $bystander->id)->count());
        $this->assertSame(1, $bystander->tokens()->count());
    }

    #[DataProvider('transports')]
    public function test_revoking_the_sessions_of_an_account_also_unlinks_every_phone_and_restore_credential_of_it(string $transport): void
    {
        $admin = $this->user('fu-admin', 'admin');
        $target = $this->user('fu-target', 'user');
        $linked = $this->mobileDevice($target, (int) $target->createToken('fu-linked')->accessToken->id);
        // A phone that holds no token any more still carries a push destination.
        $unlinked = $this->mobileDevice($target, null, 'c79c7e9b-d248-4f64-8c80-4cf964be313f', 'second');
        $this->restoreCredential($target);
        $bystander = $this->user('fu-bystander', 'user');
        $bystanderDevice = $this->mobileDevice($bystander, (int) $bystander->createToken('fu-bystander')->accessToken->id, 'b79c7e9b-d248-4f64-8c80-4cf964be313f');
        $this->restoreCredential($bystander);

        $this->request($transport, $admin, 'DELETE', '/customer-portal/users/'.$target->id.'/sessions')->assertSuccessfulOrRedirect();

        foreach ([$linked, $unlinked] as $id) {
            $phone = DB::table('mobile_devices')->where('id', $id)->first();
            $this->assertNotNull($phone->revoked_at, 'device '.$id);
            $this->assertNull($phone->push_token, 'device '.$id);
            $this->assertNull($phone->personal_access_token_id, 'device '.$id);
        }
        $this->assertSame(0, DB::table('restore_credentials')->where('user_id', $target->id)->count());
        $this->assertNull(DB::table('mobile_devices')->where('id', $bystanderDevice)->value('revoked_at'));
        $this->assertSame(1, DB::table('restore_credentials')->where('user_id', $bystander->id)->count());
        $this->assertSame(1, $bystander->tokens()->count());
    }

    // ---- helpers ----

    private function request(string $transport, User $actor, string $method, string $path, array $payload = []): TestResponse
    {
        if ($transport === 'api') {
            Sanctum::actingAs($actor, ['*']);

            return $this->json($method, '/api/v1/admin'.$path, $payload);
        }

        return $this->actingAs($actor)->call($method, '/admin'.$path, $payload);
    }

    private function sendUser(string $transport, User $actor, User $target, array $payload): TestResponse
    {
        return $this->request($transport, $actor, 'PUT', '/users/'.$target->id, $payload);
    }

    /** @param list<string> $permissionSlugs */
    private function group(string $name, array $permissionSlugs, string $status = 'active'): UserGroup
    {
        $group = UserGroup::query()->create([
            'name' => $name, 'slug' => $name, 'status' => $status,
            'category_access_mode' => 'all', 'include_uncategorized' => true, 'sort_order' => 50,
        ]);
        $group->permissions()->sync($this->permissionIds($permissionSlugs));

        return $group;
    }

    /** @param list<string> $slugs @return list<int> */
    private function permissionIds(array $slugs): array
    {
        $ids = Permission::query()->whereIn('slug', $slugs)->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $this->assertCount(count($slugs), $ids, 'every permission in the fixture must exist');

        return $ids;
    }

    private function member(string $username, UserGroup $group, string $status = 'active'): User
    {
        $user = $this->user($username, 'user');
        $user->forceFill(['user_group_id' => $group->id, 'status' => $status])->save();

        return $user->fresh();
    }

    private function user(string $username, string $role): User
    {
        return User::query()->create([
            'role_id' => (int) Role::query()->where('slug', $role)->valueOrFail('id'),
            'user_group_id' => $role === 'user' ? 1 : null,
            'username' => $username,
            'email' => $username.'@example.test',
            'first_name' => ucfirst($username),
            'password_hash' => Hash::make('Secret123!'),
            'status' => 'active',
        ]);
    }

    private function mobileDevice(User $user, ?int $tokenId, string $installation = 'a79c7e9b-d248-4f64-8c80-4cf964be313f', string $suffix = ''): int
    {
        $push = 'test-push-'.$user->id.$suffix;

        return (int) DB::table('mobile_devices')->insertGetId([
            'user_id' => $user->id, 'personal_access_token_id' => $tokenId,
            'installation_id' => $installation,
            'platform' => 'android', 'push_provider' => 'expo',
            'push_token' => $push, 'push_token_hash' => hash('sha256', $push),
            'notifications_enabled' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function restoreCredential(User $user): void
    {
        DB::table('restore_credentials')->insert([
            'user_id' => $user->id, 'name' => 'Test phone', 'credential_id' => 'fu-credential-'.$user->id,
            'credential' => '{}', 'created_at' => now(), 'updated_at' => now(),
        ]);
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
    private function snapshot(User $user): array
    {
        return User::query()->findOrFail($user->id)
            ->only(['role_id', 'user_group_id', 'username', 'email', 'first_name', 'status', 'password_hash']);
    }
}
