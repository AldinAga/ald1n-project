<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * SuperAdministrator list of retired accounts: dates and reason, no personal data, no undo.
 * Author: Ald1n <https://ald1n.com>
 */
final class RetiredAccountsListTest extends TestCase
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
            'username' => $name, 'email' => $name.'@example.test', 'first_name' => 'Ime'.$name,
            'password_hash' => Hash::make('Secret123!'), 'status' => 'active',
        ]);
    }

    private function retire(User $user, string $status, string $reason): void
    {
        $user->forceFill(['status' => 'blocked', 'retired_at' => now()->subDays(3)])->save();
        DB::table('account_deletion_requests')->insert([
            'user_id' => $user->id, 'requested_at' => now()->subDays(3), 'status' => $status, 'source' => 'admin',
            'grace_until' => now()->addDays(27), 'completed_at' => $status === 'completed' ? now()->subDay() : null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        AuditLog::query()->create([
            'action' => 'user.retired', 'level' => 'info', 'subject' => 'Korisnik',
            'auditable_type' => $user->getMorphClass(), 'auditable_id' => $user->id,
            'metadata_json' => ['reason' => $reason], 'created_at' => now(),
        ]);
    }

    public function test_list_shows_dates_and_reason_but_no_personal_data_and_main_list_stays_clean(): void
    {
        $root = $this->person('superadmin', 'retl-root');
        $pending = $this->person('user', 'retl-pending');
        $done = $this->person('user', 'retl-done');
        $this->retire($pending, 'pending', 'Odlazak iz firme');
        $this->retire($done, 'completed', 'Tajni razlog');

        $this->actingAs($root)->get(route('admin.users.retired'))
            ->assertOk()
            ->assertSeeText('Povučeni nalozi')
            ->assertSeeText('Nalog #'.$pending->id)
            ->assertSeeText('Čeka anonimizaciju')
            ->assertSeeText('nakon '.now()->addDays(27)->format('d.m.Y.'))
            ->assertSeeText(now()->subDays(3)->format('d.m.Y.'))
            ->assertSeeText('Odlazak iz firme')
            ->assertSeeText('Anonimizovan')
            ->assertDontSeeText('Tajni razlog')
            ->assertDontSeeText('retl-pending')
            ->assertDontSeeText('retl-done@example.test')
            ->assertDontSeeText('Poništi povlačenje');

        $this->actingAs($root)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSeeText('Povučeni nalozi')
            ->assertDontSee('retl-pending');
    }

    public function test_only_superadmin_may_open_the_list(): void
    {
        $admin = $this->person('admin', 'retl-admin');

        $this->actingAs($admin)->get(route('admin.users.retired'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.users.index'))->assertDontSeeText('Povučeni nalozi');
    }
}
