<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\UserLoginSession;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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

    #[DataProvider('transports')]
    public function test_an_administrator_cannot_edit_block_demote_or_reset_another_administrator(string $transport): void
    {
        $actor = $this->user('scope-admin', 'admin');
        $victim = $this->user('scope-victim', 'admin');
        $before = $this->snapshot($victim);

        $attempts = [
            'email takeover' => ['email' => 'attacker@example.test'],
            'password reset' => ['password' => self::NEW_PASSWORD],
            'block' => ['status' => 'blocked'],
            'demote' => ['role_id' => $this->roleId('user'), 'user_group_id' => 1],
        ];
        foreach ($attempts as $label => $override) {
            $this->send($transport, $actor, $victim, $this->payload($victim, $override))->assertForbidden();
            $this->assertSame($before, $this->snapshot($victim), $label.' must leave the other Administrator untouched');
        }
    }

    #[DataProvider('transports')]
    public function test_an_administrator_cannot_promote_a_subagent_to_administrator(string $transport): void
    {
        $actor = $this->user('scope-admin', 'admin');
        $agent = $this->user('scope-agent', 'user');
        $before = $this->snapshot($agent);

        $this->send($transport, $actor, $agent, $this->payload($agent, ['role_id' => $this->roleId('admin'), 'user_group_id' => null]))
            ->assertForbidden();
        $this->assertSame($before, $this->snapshot($agent));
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
    public function test_a_password_change_revokes_web_sessions_remember_cookie_and_api_tokens(string $transport): void
    {
        $super = $this->user('scope-super', 'superadmin');
        $agent = $this->user('scope-agent', 'user');
        $agent->forceFill(['remember_token' => 'old-remember-token'])->save();
        $agent->createToken('old-api-token');
        $session = UserLoginSession::query()->create([
            'user_id' => $agent->id, 'session_hash' => hash('sha256', 'scope-browser'),
            'logged_in_at' => now(), 'last_seen_at' => now(), 'remembered' => true,
        ]);

        // Control: an edit without a new password signs nobody out.
        $this->send($transport, $super, $agent, $this->payload($agent, ['first_name' => 'Bez lozinke']))->assertSuccessfulOrRedirect();
        $this->assertNull($session->fresh()->revoked_at);
        $this->assertSame('old-remember-token', $agent->fresh()->remember_token);
        $this->assertSame(1, $agent->tokens()->count());

        $this->send($transport, $super, $agent, $this->payload($agent, ['password' => self::NEW_PASSWORD]))->assertSuccessfulOrRedirect();
        $fresh = $agent->fresh();
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, (string) $fresh->password_hash));
        $this->assertNotNull($session->fresh()->revoked_at, 'tracked web session must be revoked');
        $this->assertSame((int) $super->id, (int) $session->fresh()->revoked_by);
        $this->assertNotSame('old-remember-token', $fresh->remember_token);
        $this->assertSame(60, strlen((string) $fresh->remember_token));
        $this->assertSame(0, $agent->tokens()->count());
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
