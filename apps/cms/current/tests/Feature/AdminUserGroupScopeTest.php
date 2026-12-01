<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserGroup;
use App\Services\AdminUserService;
use App\Services\UserGroupAdminService;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Access groups: the permissions for user management, system settings, backups and automation are handed out by the
 * SuperAdmin only. Everyone else with system.manage_users works with the remaining permissions and with groups that
 * do not carry those four. Every case goes through HTTP (web + API twin) with a fully valid payload.
 * Author: Ald1n <https://ald1n.com>
 */
final class AdminUserGroupScopeTest extends TestCase
{
    use RefreshDatabase;

    private const RESERVED = ['system.manage_users', 'system.manage_settings', 'backups.manage', 'automation.manage'];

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

    /** @return array<string,array{string,string}> */
    public static function reservedPermissions(): array
    {
        $rows = [];
        foreach (['web', 'api'] as $transport) {
            foreach (self::RESERVED as $slug) {
                $rows[$transport.' '.$slug] = [$transport, $slug];
            }
        }

        return $rows;
    }

    /** @return array<string,array{string}> */
    public static function transports(): array
    {
        return ['web' => ['web'], 'api' => ['api']];
    }

    public function test_the_seed_contains_every_reserved_permission(): void
    {
        // Floor for the cases below: a missing row would turn "403" into a validation error.
        $this->assertSame(count(self::RESERVED), Permission::query()->whereIn('slug', self::RESERVED)->count());
    }

    #[DataProvider('reservedPermissions')]
    public function test_an_administrator_cannot_create_a_group_with_a_reserved_permission(string $transport, string $slug): void
    {
        $actor = $this->user('group-admin', 'admin');

        $this->sendGroup($transport, $actor, 'post', null, $this->groupPayload('Nova grupa', ['catalog.view', $slug]))->assertForbidden();
        $this->assertSame(0, UserGroup::query()->where('name', 'Nova grupa')->count());
    }

    #[DataProvider('reservedPermissions')]
    public function test_an_administrator_cannot_add_a_reserved_permission_to_a_group(string $transport, string $slug): void
    {
        $actor = $this->user('group-admin', 'admin');
        $group = $this->group('group-plain', ['catalog.view']);

        $this->sendGroup($transport, $actor, 'put', $group, $this->groupPayload('group-plain', ['catalog.view', $slug]))->assertForbidden();
        $this->assertSame(['catalog.view'], $group->fresh()->permissions->pluck('slug')->all());
    }

    #[DataProvider('reservedPermissions')]
    public function test_an_administrator_cannot_change_or_delete_a_group_that_carries_a_reserved_permission(string $transport, string $slug): void
    {
        $actor = $this->user('group-admin', 'admin');
        $group = $this->group('group-reserved', ['catalog.view', $slug]);

        $this->sendGroup($transport, $actor, 'put', $group, $this->groupPayload('Preimenovana', ['catalog.view']))->assertForbidden();
        $this->sendGroup($transport, $actor, 'delete', $group, [])->assertForbidden();

        $fresh = UserGroup::query()->findOrFail($group->id);
        $this->assertSame('group-reserved', $fresh->name);
        $this->assertEqualsCanonicalizing(['catalog.view', $slug], $fresh->permissions->pluck('slug')->all());
    }

    #[DataProvider('transports')]
    public function test_an_administrator_still_manages_ordinary_groups(string $transport): void
    {
        $actor = $this->user('group-admin', 'admin');

        $this->sendGroup($transport, $actor, 'post', null, $this->groupPayload('Obicna grupa', ['catalog.view']))->assertSuccessfulOrRedirect();
        $group = UserGroup::query()->where('name', 'Obicna grupa')->firstOrFail();

        $this->sendGroup($transport, $actor, 'put', $group, $this->groupPayload('Obicna grupa 2', ['catalog.view', 'catalog.view_prices']))
            ->assertSuccessfulOrRedirect();
        $this->assertEqualsCanonicalizing(['catalog.view', 'catalog.view_prices'], $group->fresh()->permissions->pluck('slug')->all());

        $this->sendGroup($transport, $actor, 'delete', $group, [])->assertSuccessfulOrRedirect();
        $this->assertNull(UserGroup::query()->find($group->id));
    }

    #[DataProvider('transports')]
    public function test_a_super_administrator_manages_groups_with_reserved_permissions(string $transport): void
    {
        $actor = $this->user('group-super', 'superadmin');

        $this->sendGroup($transport, $actor, 'post', null, $this->groupPayload('Menadzeri', self::RESERVED))->assertSuccessfulOrRedirect();
        $group = UserGroup::query()->where('name', 'Menadzeri')->firstOrFail();
        $this->assertEqualsCanonicalizing(self::RESERVED, $group->permissions->pluck('slug')->all());

        $this->sendGroup($transport, $actor, 'put', $group, $this->groupPayload('Menadzeri 2', ['system.manage_users']))->assertSuccessfulOrRedirect();
        $this->assertSame('Menadzeri 2', $group->fresh()->name);
    }

    #[DataProvider('reservedPermissions')]
    public function test_an_administrator_cannot_place_an_account_into_a_group_with_a_reserved_permission(string $transport, string $slug): void
    {
        $actor = $this->user('group-admin', 'admin');
        $reserved = $this->group('group-reserved', [$slug]);
        $agent = $this->user('group-agent', 'user');

        $this->sendUser($transport, $actor, $agent, $this->userPayload($agent, ['user_group_id' => $reserved->id]))->assertForbidden();
        $this->assertSame(1, (int) $agent->fresh()->user_group_id);

        $this->sendUser($transport, $actor, null, $this->userPayload(null, ['user_group_id' => $reserved->id]))->assertForbidden();
        $this->assertSame(0, User::query()->where('username', 'group-new-agent')->count());
    }

    #[DataProvider('transports')]
    public function test_ordinary_group_assignment_and_existing_membership_keep_working(string $transport): void
    {
        $actor = $this->user('group-admin', 'admin');
        $plain = $this->group('group-plain', ['catalog.view']);
        $reserved = $this->group('group-reserved', ['system.manage_users']);
        $agent = $this->user('group-agent', 'user');

        $this->sendUser($transport, $actor, $agent, $this->userPayload($agent, ['user_group_id' => $plain->id]))->assertSuccessfulOrRedirect();
        $this->assertSame((int) $plain->id, (int) $agent->fresh()->user_group_id);

        // A member placed by the SuperAdmin stays editable as long as the group is not what changes.
        $member = $this->user('group-member', 'user');
        $member->forceFill(['user_group_id' => $reserved->id])->save();
        $this->sendUser($transport, $actor, $member, $this->userPayload($member->fresh(), ['first_name' => 'Izmenjeno']))->assertSuccessfulOrRedirect();
        $this->assertSame(['Izmenjeno', (int) $reserved->id], [$member->fresh()->first_name, (int) $member->fresh()->user_group_id]);

        $super = $this->user('group-super', 'superadmin');
        $this->sendUser($transport, $super, $agent, $this->userPayload($agent->fresh(), ['user_group_id' => $reserved->id]))->assertSuccessfulOrRedirect();
        $this->assertSame((int) $reserved->id, (int) $agent->fresh()->user_group_id);
    }

    public function test_lists_offer_an_administrator_only_what_he_may_assign(): void
    {
        $admin = $this->user('group-admin', 'admin');
        $plain = $this->group('group-plain', ['catalog.view']);
        $reserved = $this->group('group-reserved', ['system.manage_users']);

        Sanctum::actingAs($admin, ['*']);
        $offered = collect($this->getJson('/api/v1/admin/user-groups')->assertOk()->json('options.permissions'))->pluck('slug');
        $this->assertSame([], $offered->intersect(self::RESERVED)->values()->all());
        $this->assertContains('catalog.view', $offered->all());
        $groups = collect($this->getJson('/api/v1/admin/users/options')->assertOk()->json('data.groups'))->pluck('id')->all();
        $this->assertContains($plain->id, $groups);
        $this->assertNotContains($reserved->id, $groups);

        Sanctum::actingAs($this->user('group-super', 'superadmin'), ['*']);
        $offered = collect($this->getJson('/api/v1/admin/user-groups')->assertOk()->json('options.permissions'))->pluck('slug');
        $this->assertEqualsCanonicalizing(self::RESERVED, $offered->intersect(self::RESERVED)->values()->all());
        $this->assertContains($reserved->id, collect($this->getJson('/api/v1/admin/users/options')->json('data.groups'))->pluck('id')->all());
    }

    // ---- ceiling: nobody hands out, or takes over, more than he holds himself ----

    #[DataProvider('transports')]
    public function test_a_delegated_manager_grants_only_permissions_he_holds(string $transport): void
    {
        $actor = $this->manager();
        $narrow = $this->group('group-narrow', ['catalog.view']);
        $wide = $this->group('group-wide', ['catalog.view', 'catalog.view_prices']);

        // Controls: within his own permissions he creates and edits groups.
        $this->sendGroup($transport, $actor, 'post', null, $this->groupPayload('Uska grupa', ['catalog.view']))->assertSuccessfulOrRedirect();
        $this->assertSame(1, UserGroup::query()->where('name', 'Uska grupa')->count());
        $this->sendGroup($transport, $actor, 'put', $narrow, $this->groupPayload('group-narrow-2', ['catalog.view']))->assertSuccessfulOrRedirect();
        $this->assertSame('group-narrow-2', $narrow->fresh()->name);

        $this->sendGroup($transport, $actor, 'post', null, $this->groupPayload('Sira grupa', ['catalog.view', 'catalog.view_prices']))->assertForbidden();
        $this->assertSame(0, UserGroup::query()->where('name', 'Sira grupa')->count());

        $this->sendGroup($transport, $actor, 'put', $narrow, $this->groupPayload('group-narrow-2', ['catalog.view', 'catalog.view_prices']))->assertForbidden();
        $this->assertSame(['catalog.view'], $narrow->fresh()->permissions->pluck('slug')->all());

        // A group that carries more than he holds is not his to edit, even without touching its permissions.
        $this->sendGroup($transport, $actor, 'put', $wide, $this->groupPayload('Preimenovana', ['catalog.view']))->assertForbidden();
        $this->sendGroup($transport, $actor, 'delete', $wide, [])->assertForbidden();
        $this->assertSame('group-wide', UserGroup::query()->findOrFail($wide->id)->name);
        $this->assertCount(2, $wide->fresh()->permissions);

        $standard = UserGroup::query()->findOrFail(1);
        $standardPermissions = $standard->permissions->pluck('slug')->sort()->values()->all();
        $this->assertGreaterThan(1, count($standardPermissions), 'the seeded group must carry more than the manager holds');
        $this->sendGroup($transport, $actor, 'put', $standard, $this->groupPayload('Preimenovana', ['catalog.view']))->assertForbidden();
        $this->assertSame($standardPermissions, $standard->fresh()->permissions->pluck('slug')->sort()->values()->all());
    }

    /** @return array<string,array{string,string}> */
    public static function takeoverActions(): array
    {
        $rows = [];
        foreach (['web', 'api'] as $transport) {
            foreach (['password', 'email', 'status', 'invite', 'sessions'] as $action) {
                $rows[$transport.' '.$action] = [$transport, $action];
            }
        }

        return $rows;
    }

    #[DataProvider('takeoverActions')]
    public function test_a_delegated_manager_cannot_act_on_an_account_that_holds_more_than_he_does(string $transport, string $action): void
    {
        Notification::fake();
        $actor = $this->manager();
        $target = $this->member('group-settings-member', $this->group('group-settings', ['catalog.view', 'system.manage_settings']));
        $session = $this->trackedSession($target);
        $before = $this->userSnapshot($target);

        $this->act($transport, $actor, $target, $action)->assertForbidden();

        $this->assertSame($before, $this->userSnapshot($target));
        $this->assertSame(0, DB::table('user_activation_tokens')->where('user_id', $target->id)->count());
        $this->assertNull(DB::table('user_login_sessions')->where('id', $session)->value('revoked_at'));
        Notification::assertNothingSent();
    }

    #[DataProvider('takeoverActions')]
    public function test_a_delegated_manager_acts_on_an_account_within_his_own_permissions(string $transport, string $action): void
    {
        Notification::fake();
        $actor = $this->manager();
        $target = $this->member('group-narrow-member', $this->group('group-narrow', ['catalog.view']));
        $session = $this->trackedSession($target);

        $this->act($transport, $actor, $target, $action)->assertSuccessfulOrRedirect();

        $fresh = $target->fresh();
        match ($action) {
            'password' => $this->assertTrue(Hash::check('A-long-password-123', (string) $fresh->password_hash)),
            'email' => $this->assertSame('changed@example.test', $fresh->email),
            'status' => $this->assertSame('blocked', $fresh->status),
            'invite' => $this->assertSame(1, DB::table('user_activation_tokens')->where('user_id', $target->id)->count()),
            'sessions' => $this->assertNotNull(DB::table('user_login_sessions')->where('id', $session)->value('revoked_at')),
        };
    }

    /** @return array<string,array{string,string}> */
    public static function exitsFromAReservedGroup(): array
    {
        $rows = [];
        foreach (['web', 'api'] as $transport) {
            foreach (['other group', 'no group', 'buyer role', 'blocked'] as $change) {
                $rows[$transport.' '.$change] = [$transport, $change];
            }
        }

        return $rows;
    }

    #[DataProvider('exitsFromAReservedGroup')]
    public function test_an_administrator_cannot_take_an_account_out_of_a_group_with_a_reserved_permission(string $transport, string $change): void
    {
        $actor = $this->user('group-admin', 'admin');
        $plain = $this->group('group-plain', ['catalog.view']);
        $target = $this->member('group-reserved-member', $this->group('group-reserved', ['system.manage_users']));
        $before = $this->userSnapshot($target);
        $override = [
            'other group' => ['user_group_id' => $plain->id],
            'no group' => ['user_group_id' => null],
            'buyer role' => ['role_id' => (int) Role::query()->where('slug', 'customer')->valueOrFail('id'), 'user_group_id' => null],
            'blocked' => ['status' => 'blocked'],
        ][$change];

        $this->sendUser($transport, $actor, $target, $this->userPayload($target, $override))->assertForbidden();
        $this->assertSame($before, $this->userSnapshot($target));

        // Control: the rest of the profile stays editable for an Administrator.
        $this->sendUser($transport, $actor, $target, $this->userPayload($target, ['email' => 'changed@example.test']))->assertSuccessfulOrRedirect();
        $this->assertSame('changed@example.test', $target->fresh()->email);
    }

    public function test_services_refuse_an_actor_without_user_management_even_when_called_directly(): void
    {
        $actor = $this->user('group-plain-agent', 'user');
        $this->assertFalse($actor->can('system.manage_users'));
        $group = $this->group('group-plain', ['catalog.view']);
        $target = $this->user('group-agent', 'user');
        $groups = app(UserGroupAdminService::class);
        $users = app(AdminUserService::class);

        $calls = [
            'group create' => static fn () => $groups->create(['name' => 'Direktno', 'status' => 'active', 'category_access_mode' => 'all', 'sort_order' => 1], $actor),
            'group update' => static fn () => $groups->update($group, ['name' => 'Direktno', 'status' => 'active', 'category_access_mode' => 'all', 'sort_order' => 1], $actor),
            'group delete' => static fn () => $groups->delete($group, $actor),
            'user create' => fn () => $users->create($this->userPayload(null), $actor),
            'user update' => fn () => $users->update($target, $this->userPayload($target, ['first_name' => 'Direktno']), $actor),
        ];
        foreach ($calls as $label => $call) {
            try {
                $call();
                $this->fail($label.' must be refused');
            } catch (HttpException $e) {
                $this->assertSame(403, $e->getStatusCode(), $label);
            }
        }
        $this->assertSame(0, UserGroup::query()->where('name', 'Direktno')->count());
        $this->assertNotNull(UserGroup::query()->find($group->id));
        $this->assertSame(0, User::query()->where('username', 'group-new-agent')->count());
        $this->assertNotSame('Direktno', $target->fresh()->first_name);
    }

    public function test_api_marks_a_group_deletable_only_for_an_actor_who_may_manage_it(): void
    {
        $plain = $this->group('group-plain', ['catalog.view']);
        $reserved = $this->group('group-reserved', ['system.manage_users']);

        Sanctum::actingAs($this->user('group-admin', 'admin'), ['*']);
        $deletable = collect($this->getJson('/api/v1/admin/user-groups')->assertOk()->json('data'))->pluck('can_delete', 'id');
        $this->assertTrue($deletable[$plain->id]);
        $this->assertFalse($deletable[$reserved->id]);

        Sanctum::actingAs($this->user('group-super', 'superadmin'), ['*']);
        $deletable = collect($this->getJson('/api/v1/admin/user-groups')->assertOk()->json('data'))->pluck('can_delete', 'id');
        $this->assertTrue($deletable[$reserved->id]);
    }

    public function test_web_pages_offer_an_administrator_only_what_he_may_assign(): void
    {
        $admin = $this->user('group-admin', 'admin');
        $super = $this->user('group-super', 'superadmin');
        $plain = $this->group('group-plain', ['catalog.view']);
        $reserved = $this->group('group-reserved', ['system.manage_users']);

        $this->actingAs($admin)->get('/admin/user-groups')->assertOk()
            ->assertSee('<code>catalog.view</code>', false)
            ->assertDontSee('<code>system.manage_users</code>', false)
            ->assertDontSee('<code>system.manage_settings</code>', false)
            ->assertSee('action="'.route('admin.user-groups.update', $plain).'"', false)
            ->assertDontSee('action="'.route('admin.user-groups.update', $reserved).'"', false)
            ->assertDontSee('action="'.route('admin.user-groups.destroy', $reserved).'"', false)
            ->assertSee('data-group-readonly', false);
        $this->actingAs($admin)->get('/admin/users')->assertOk()
            ->assertSee('>group-plain</option>', false)
            ->assertDontSee('>group-reserved</option>', false);

        $this->actingAs($super)->get('/admin/user-groups')->assertOk()
            ->assertSee('<code>system.manage_users</code>', false)
            ->assertSee('action="'.route('admin.user-groups.update', $reserved).'"', false)
            ->assertDontSee('data-group-readonly', false);
        $this->actingAs($super)->get('/admin/users')->assertOk()->assertSee('>group-reserved</option>', false);
    }

    public function test_the_seeded_standard_group_carries_no_reserved_permission(): void
    {
        // New portal and Google accounts land in this group without an actor to ask.
        $standard = UserGroup::query()->where('slug', 'standardni-korisnik')->firstOrFail();
        $this->assertNotEmpty($standard->permissions);
        $this->assertSame([], $standard->permissions->pluck('slug')->intersect(UserGroupAdminService::RESERVED_PERMISSIONS)->values()->all());
    }

    #[DataProvider('transports')]
    public function test_a_new_portal_account_is_not_placed_into_a_group_the_actor_may_not_hand_out(string $transport): void
    {
        Notification::fake();
        $actor = $this->user('group-admin', 'admin');
        $payload = ['email' => 'portal-new@example.test', 'first_name' => 'Portal'];

        // Control: with the seeded group the account is created.
        $this->request($transport, $actor, 'POST', '/customer-portal/users', ['email' => 'portal-ok@example.test', 'first_name' => 'Portal'])
            ->assertSuccessfulOrRedirect();
        $this->assertSame(1, User::query()->where('email', 'portal-ok@example.test')->count());

        UserGroup::query()->where('slug', 'standardni-korisnik')->firstOrFail()
            ->permissions()->attach($this->permissionIds(['system.manage_settings']));
        $this->request($transport, $actor, 'POST', '/customer-portal/users', $payload)->assertForbidden();
        $this->assertSame(0, User::query()->where('email', 'portal-new@example.test')->count());
    }

    private function act(string $transport, User $actor, User $target, string $action): TestResponse
    {
        return match ($action) {
            'password' => $this->sendUser($transport, $actor, $target, $this->userPayload($target, ['password' => 'A-long-password-123'])),
            'email' => $this->sendUser($transport, $actor, $target, $this->userPayload($target, ['email' => 'changed@example.test'])),
            'status' => $this->sendUser($transport, $actor, $target, $this->userPayload($target, ['status' => 'blocked'])),
            'invite' => $this->request($transport, $actor, 'POST', '/customer-portal/users/'.$target->id.'/invite', []),
            'sessions' => $this->request($transport, $actor, 'DELETE', '/customer-portal/users/'.$target->id.'/sessions', []),
        };
    }

    /** A subagent whose group grants user management plus one ordinary permission. */
    private function manager(): User
    {
        return $this->member('group-manager', $this->group('group-managers', ['system.manage_users', 'catalog.view']));
    }

    private function member(string $username, UserGroup $group): User
    {
        $user = $this->user($username, 'user');
        $user->forceFill(['user_group_id' => $group->id])->save();

        return $user->fresh();
    }

    private function trackedSession(User $user): int
    {
        return (int) DB::table('user_login_sessions')->insertGetId([
            'user_id' => $user->id, 'session_hash' => hash('sha256', 'group-scope-'.$user->id),
            'logged_in_at' => now(), 'last_seen_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** @return array<string,mixed> */
    private function userSnapshot(User $user): array
    {
        return User::query()->findOrFail($user->id)
            ->only(['role_id', 'user_group_id', 'username', 'email', 'first_name', 'status', 'password_hash']);
    }

    private function request(string $transport, User $actor, string $method, string $path, array $payload): TestResponse
    {
        if ($transport === 'api') {
            Sanctum::actingAs($actor, ['*']);

            return $this->json($method, '/api/v1/admin'.$path, $payload);
        }

        return $this->actingAs($actor)->call($method, '/admin'.$path, $payload);
    }

    private function sendGroup(string $transport, User $actor, string $method, ?UserGroup $group, array $payload): TestResponse
    {
        $path = '/user-groups'.($group !== null ? '/'.$group->id : '');
        if ($transport === 'api') {
            Sanctum::actingAs($actor, ['*']);

            return $this->json(strtoupper($method), '/api/v1/admin'.$path, $payload);
        }

        return $this->actingAs($actor)->call(strtoupper($method), '/admin'.$path, $payload);
    }

    private function sendUser(string $transport, User $actor, ?User $target, array $payload): TestResponse
    {
        $path = '/users'.($target !== null ? '/'.$target->id : '');
        $method = $target !== null ? 'PUT' : 'POST';
        if ($transport === 'api') {
            Sanctum::actingAs($actor, ['*']);

            return $this->json($method, '/api/v1/admin'.$path, $payload);
        }

        return $this->actingAs($actor)->call($method, '/admin'.$path, $payload);
    }

    /** @param list<string> $permissionSlugs */
    private function group(string $name, array $permissionSlugs): UserGroup
    {
        $group = UserGroup::query()->create([
            'name' => $name, 'slug' => $name, 'status' => 'active',
            'category_access_mode' => 'all', 'include_uncategorized' => true, 'sort_order' => 50,
        ]);
        $group->permissions()->sync($this->permissionIds($permissionSlugs));

        return $group;
    }

    /** @param list<string> $permissionSlugs @return array<string,mixed> */
    private function groupPayload(string $name, array $permissionSlugs): array
    {
        return [
            'name' => $name, 'status' => 'active', 'category_access_mode' => 'all',
            'include_uncategorized' => 1, 'sort_order' => 50,
            'permissions' => $this->permissionIds($permissionSlugs),
        ];
    }

    /** @param list<string> $slugs @return list<int> */
    private function permissionIds(array $slugs): array
    {
        $ids = Permission::query()->whereIn('slug', $slugs)->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $this->assertCount(count($slugs), $ids, 'every permission in the fixture must exist');

        return $ids;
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

    /** @return array<string,mixed> */
    private function userPayload(?User $user, array $override = []): array
    {
        return array_merge($user !== null ? [
            'role_id' => (int) $user->role_id, 'user_group_id' => $user->user_group_id, 'username' => $user->username,
            'email' => $user->email, 'first_name' => $user->first_name, 'status' => $user->status,
        ] : [
            'role_id' => (int) Role::query()->where('slug', 'user')->valueOrFail('id'), 'username' => 'group-new-agent',
            'email' => 'group-new-agent@example.test', 'status' => 'active', 'password' => 'A-long-password-123',
        ], $override);
    }
}
