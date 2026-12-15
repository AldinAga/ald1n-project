<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Services\UserDeletionService;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Web retirement flow: one vocabulary, a reason and a password re-check before anything is written.
 * The successful write needs the disposable MariaDB schema and is covered in UserRetirementMySqlIntegrationTest.
 * Author: Ald1n <https://ald1n.com>
 */
final class UserRetirementReauthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        RateLimiter::clear('user-retirement-reauth:1');
    }

    private function person(string $role, string $name): User
    {
        return User::query()->create([
            'role_id' => Role::query()->where('slug', $role)->valueOrFail('id'),
            'username' => $name, 'email' => $name.'@example.test',
            'password_hash' => Hash::make('Secret123!'), 'status' => 'active',
        ]);
    }

    public function test_preview_uses_one_name_and_states_instant_and_irreversible_with_anonymization_date(): void
    {
        $root = $this->person('superadmin', 'ret-root');
        $target = $this->person('user', 'ret-target');
        $days = UserDeletionService::graceDays();

        $this->actingAs($root)->get(route('admin.users.retirement.preview', $target))
            ->assertOk()
            ->assertSeeText('Povuci nalog')
            ->assertSeeText('odmah na snazi')
            ->assertDontSeeText('nepovratno')
            ->assertSeeText('Anonimizacija nakon '.$days.' dana')
            ->assertSeeText(now()->addDays($days)->format('d.m.Y.'))
            ->assertSee('name="reason"', false)
            ->assertSee('name="current_password"', false)
            ->assertDontSeeText('OBRISI')
            ->assertDontSeeText('Deaktiviraj nalog');

        $this->actingAs($root)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSeeText('Povuci nalog')
            ->assertDontSeeText('Ukloni korisnika');
    }

    public function test_missing_reason_or_password_and_wrong_password_do_not_retire(): void
    {
        $root = $this->person('superadmin', 'ret-root2');
        $target = $this->person('user', 'ret-target2');
        $url = route('admin.users.retirement.store', $target);

        $this->actingAs($root)->post($url, ['current_password' => 'Secret123!'])
            ->assertSessionHasErrors('reason');
        $this->actingAs($root)->post($url, ['reason' => 'Odlazak iz firme'])
            ->assertSessionHasErrors('current_password');
        $this->actingAs($root)->post($url, ['reason' => 'Odlazak iz firme', 'current_password' => 'pogresna'])
            ->assertSessionHasErrors('current_password');
        // The old confirmation word alone is no longer enough.
        $this->actingAs($root)->post($url, ['confirmation' => 'OBRISI'])
            ->assertSessionHasErrors(['reason', 'current_password']);

        $target->refresh();
        $this->assertSame('active', $target->status);
        $this->assertNull($target->retired_at);
    }

    public function test_only_superadmin_may_submit(): void
    {
        $admin = $this->person('admin', 'ret-admin');
        $target = $this->person('user', 'ret-target3');

        $this->actingAs($admin)->post(route('admin.users.retirement.store', $target), [
            'reason' => 'Odlazak iz firme', 'current_password' => 'Secret123!',
        ])->assertForbidden();
        $this->assertNull($target->fresh()->retired_at);
    }
}
