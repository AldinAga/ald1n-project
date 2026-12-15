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
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * SuperAdministrator may undo a retirement until its anonymization has run.
 * Author: Ald1n <https://ald1n.com>
 */
final class UserRetirementRestoreTest extends TestCase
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

    /** Retired account in the state the retirement leaves behind, with its audit record and request. */
    private function retired(string $name, string $requestStatus = 'pending', string $before = 'active'): User
    {
        $user = $this->person('user', $name);
        $user->forceFill(['status' => 'blocked', 'retired_at' => now()->subDay()])->save();
        AuditLog::query()->create([
            'action' => 'user.retired', 'level' => 'info', 'subject' => 'Korisnik',
            'auditable_type' => $user->getMorphClass(), 'auditable_id' => $user->id,
            'before_json' => ['status' => $before], 'after_json' => ['status' => 'blocked'],
            'metadata_json' => ['reason' => 'Odlazak iz firme'], 'created_at' => now(),
        ]);
        DB::table('account_deletion_requests')->insert([
            'user_id' => $user->id, 'requested_at' => now()->subDay(), 'status' => $requestStatus, 'source' => 'admin',
            'grace_until' => now()->addDays(29), 'completed_at' => $requestStatus === 'completed' ? now() : null,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return $user;
    }

    /** @return array<string,string> */
    private function form(string $password = 'Secret123!'): array
    {
        return ['reason' => 'Povlačenje je greškom pokrenuto', 'current_password' => $password];
    }

    public function test_superadmin_restores_account_cancels_anonymization_and_audits_on_web_channel(): void
    {
        $root = $this->person('superadmin', 'rst-root');
        $target = $this->retired('rst-target', 'pending', 'pending');

        $this->actingAs($root)->get(route('admin.users.retired'))
            ->assertOk()->assertSeeText('Vrati nalog');
        $this->actingAs($root)->post(route('admin.users.restore', $target), $this->form())
            ->assertRedirect(route('admin.users.retired'))
            ->assertSessionHasNoErrors();

        $target->refresh();
        $this->assertNull($target->retired_at);
        $this->assertSame('pending', $target->status);
        $this->assertSame('cancelled', DB::table('account_deletion_requests')->where('user_id', $target->id)->value('status'));
        $log = AuditLog::query()->where('action', 'user.retirement_reverted')->where('auditable_id', $target->id)->firstOrFail();
        $this->assertSame($root->id, (int) $log->user_id);
        $this->assertSame('web', $log->channel);
        $this->assertSame('Povlačenje je greškom pokrenuto', $log->metadata_json['reason']);
        $this->actingAs($root)->get(route('admin.users.index'))->assertSee('rst-target');
    }

    public function test_unknown_previous_status_keeps_account_blocked(): void
    {
        $root = $this->person('superadmin', 'rst-root2');
        $target = $this->retired('rst-target2');
        AuditLog::query()->where('action', 'user.retired')->delete();

        $this->actingAs($root)->post(route('admin.users.restore', $target), $this->form())->assertRedirect();

        $this->assertSame('blocked', $target->fresh()->status);
        $this->assertNull($target->fresh()->retired_at);
    }

    public function test_wrong_password_and_missing_fields_change_nothing(): void
    {
        $root = $this->person('superadmin', 'rst-root3');
        $target = $this->retired('rst-target3');
        RateLimiter::clear('user-retirement-reauth:'.$root->id);
        $url = route('admin.users.restore', $target);

        $this->actingAs($root)->post($url, $this->form('pogresna'))->assertSessionHasErrors('current_password');
        $this->actingAs($root)->post($url, ['current_password' => 'Secret123!'])->assertSessionHasErrors('reason');
        $this->actingAs($root)->post($url, ['reason' => 'Povlačenje je greškom pokrenuto'])->assertSessionHasErrors('current_password');

        $this->assertNotNull($target->fresh()->retired_at);
        $this->assertSame('pending', DB::table('account_deletion_requests')->where('user_id', $target->id)->value('status'));
    }

    public function test_five_wrong_passwords_lock_the_check_even_for_the_right_one(): void
    {
        $root = $this->person('superadmin', 'rst-root4');
        $target = $this->retired('rst-target4');
        RateLimiter::clear('user-retirement-reauth:'.$root->id);
        $url = route('admin.users.restore', $target);

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($root)->post($url, $this->form('pogresna'))->assertSessionHasErrors('current_password');
        }
        $this->actingAs($root)->post($url, $this->form())->assertSessionHasErrors('current_password');

        $this->assertNotNull($target->fresh()->retired_at);
        RateLimiter::clear('user-retirement-reauth:'.$root->id);
    }

    public function test_administrator_is_forbidden(): void
    {
        $admin = $this->person('admin', 'rst-admin');
        $target = $this->retired('rst-target5');

        $this->actingAs($admin)->post(route('admin.users.restore', $target), $this->form())->assertForbidden();
        $this->assertNotNull($target->fresh()->retired_at);
    }

    public function test_already_anonymized_account_is_refused_and_has_no_button(): void
    {
        $root = $this->person('superadmin', 'rst-root6');
        $target = $this->retired('rst-target6', 'completed');
        RateLimiter::clear('user-retirement-reauth:'.$root->id);

        $this->actingAs($root)->get(route('admin.users.retired'))
            ->assertOk()->assertDontSeeText('Vrati nalog');
        $this->actingAs($root)->post(route('admin.users.restore', $target), $this->form())->assertStatus(422);

        $target->refresh();
        $this->assertNotNull($target->retired_at);
        $this->assertSame('blocked', $target->status);
        $this->assertSame('completed', DB::table('account_deletion_requests')->where('user_id', $target->id)->value('status'));
    }

    public function test_active_account_cannot_be_restored(): void
    {
        $root = $this->person('superadmin', 'rst-root7');
        $target = $this->person('user', 'rst-target7');
        RateLimiter::clear('user-retirement-reauth:'.$root->id);

        $this->actingAs($root)->post(route('admin.users.restore', $target), $this->form())->assertStatus(422);
    }
}
