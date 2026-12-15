<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * API retirement route: a reason and the acting SuperAdministrator's password are required before anything is written.
 * The successful write needs the disposable MariaDB schema and is covered in UserRetirementMySqlIntegrationTest.
 * Author: Ald1n <https://ald1n.com>
 */
final class ApiUserRetirementReauthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
    }

    private function person(string $role, string $name): User
    {
        return User::query()->create([
            'role_id' => Role::query()->where('slug', $role)->valueOrFail('id'),
            'username' => $name, 'email' => $name.'@example.test',
            'password_hash' => Hash::make('Secret123!'), 'status' => 'active',
        ]);
    }

    private function url(User $target): string
    {
        return '/api/v1/admin/users/'.$target->id.'/retirement';
    }

    public function test_missing_reason_or_password_and_old_confirmation_word_do_not_retire(): void
    {
        $root = $this->person('superadmin', 'api-ret-root');
        $target = $this->person('user', 'api-ret-target');
        Sanctum::actingAs($root, ['*']);

        $this->postJson($this->url($target), ['current_password' => 'Secret123!'])
            ->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->postJson($this->url($target), ['reason' => 'Odlazak iz firme'])
            ->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->postJson($this->url($target), ['reason' => 'abc', 'current_password' => 'Secret123!'])
            ->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->postJson($this->url($target), ['reason' => str_repeat('x', 501), 'current_password' => 'Secret123!'])
            ->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->postJson($this->url($target), ['confirmation' => 'OBRISI'])
            ->assertUnprocessable()->assertJsonValidationErrors(['reason', 'current_password']);
        $this->postJson($this->url($target), ['confirmation' => 'OBRISI', 'reason' => 'Odlazak iz firme'])
            ->assertUnprocessable()->assertJsonValidationErrors('current_password');

        $target->refresh();
        $this->assertSame('active', $target->status);
        $this->assertNull($target->retired_at);
    }

    public function test_wrong_password_is_rejected_with_the_web_message_and_does_not_retire(): void
    {
        $root = $this->person('superadmin', 'api-ret-root2');
        $target = $this->person('user', 'api-ret-target2');
        RateLimiter::clear('user-retirement-reauth:'.$root->getKey());
        Sanctum::actingAs($root, ['*']);

        $this->postJson($this->url($target), ['reason' => 'Odlazak iz firme', 'current_password' => 'pogresna'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.current_password.0', 'Lozinka nije ispravna.');

        $target->refresh();
        $this->assertSame('active', $target->status);
        $this->assertNull($target->retired_at);
    }

    public function test_attempts_are_limited_and_the_lockout_also_blocks_the_correct_password(): void
    {
        $root = $this->person('superadmin', 'api-ret-root3');
        $target = $this->person('user', 'api-ret-target3');
        $key = 'user-retirement-reauth:'.$root->getKey();
        RateLimiter::clear($key);
        Sanctum::actingAs($root, ['*']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson($this->url($target), ['reason' => 'Odlazak iz firme', 'current_password' => 'pogresna'])
                ->assertUnprocessable()
                ->assertJsonPath('errors.current_password.0', 'Lozinka nije ispravna.');
        }
        $locked = $this->postJson($this->url($target), ['reason' => 'Odlazak iz firme', 'current_password' => 'Secret123!'])
            ->assertUnprocessable();
        $this->assertStringStartsWith('Previše neuspešnih potvrda lozinke.', (string) $locked->json('errors.current_password.0'));

        $this->assertNull($target->fresh()->retired_at);
        RateLimiter::clear($key);
    }

    public function test_only_superadmin_may_submit(): void
    {
        $admin = $this->person('admin', 'api-ret-admin');
        $target = $this->person('user', 'api-ret-target4');
        Sanctum::actingAs($admin, ['*']);

        $this->postJson($this->url($target), ['reason' => 'Odlazak iz firme', 'current_password' => 'Secret123!'])
            ->assertForbidden();
        $this->assertNull($target->fresh()->retired_at);
    }
}
