<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserGroup;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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
