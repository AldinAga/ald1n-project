<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ReportDelivery;
use App\Models\ReportSchedule;
use App\Models\Role;
use App\Models\User;
use App\Services\ReportScheduleService;
use Database\Seeders\CoreAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * A report schedule belongs to its creator: the report is built in the creator's data scope and mailed to the
 * schedule's recipients. Another Administrator must not reach it through the API, and a creator who lost access
 * must never be replaced by a SuperAdministrator at delivery time. Author: Ald1n <https://ald1n.com>
 */
final class ReportScheduleOwnershipSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const CREATOR_ERROR = 'Kreator rasporeda';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreAccessSeeder::class);
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
    }

    private function user(string $username, string $role): User
    {
        return User::query()->create([
            'role_id' => (int) Role::query()->where('slug', $role)->valueOrFail('id'),
            'username' => $username,
            'email' => $username.'@example.test',
            'password_hash' => Hash::make('Synthetic-Only123!'),
            'status' => 'active',
        ]);
    }

    private function schedule(?User $creator, string $name, string $recipient): ReportSchedule
    {
        return ReportSchedule::query()->create([
            'name' => $name, 'report_type' => 'management_summary', 'frequency' => 'daily', 'send_time' => '08:00',
            'timezone' => 'Europe/Belgrade', 'recipients_json' => [['email' => $recipient, 'name' => null]],
            'formats_json' => ['csv'], 'filters_json' => [], 'is_active' => true,
            'next_run_at' => now()->subHour(), 'created_by' => $creator?->id, 'updated_by' => $creator?->id,
        ]);
    }

    private function delivery(?ReportSchedule $schedule, string $recipient): ReportDelivery
    {
        return ReportDelivery::query()->create([
            'report_schedule_id' => $schedule?->id, 'report_type' => 'management_summary',
            'recipient_email' => $recipient, 'filters_json' => [], 'formats_json' => ['csv'],
            'period_from' => now()->subDay()->format('Y-m-d'), 'period_to' => now()->format('Y-m-d'),
            'status' => 'pending', 'scheduled_for' => now()->subMinute(), 'dedupe_key' => hash('sha256', $recipient),
        ]);
    }

    /** @return array<string,mixed> */
    private function payload(string $recipients): array
    {
        return [
            'name' => 'Izmenjen raspored', 'report_type' => 'management_summary', 'frequency' => 'daily',
            'send_time' => '09:30', 'timezone' => 'Europe/Belgrade', 'recipients' => $recipients,
            'formats' => ['pdf'], 'is_active' => true,
        ];
    }

    /** @return list<string> */
    private function mailedTo(): array
    {
        $to = [];
        foreach (Mail::mailer()->getSymfonyTransport()->messages() as $message) {
            foreach ($message->getOriginalMessage()->getTo() as $address) $to[] = $address->getAddress();
        }
        sort($to);

        return $to;
    }

    public function test_api_admin_cannot_touch_a_schedule_created_by_someone_else(): void
    {
        $owner = $this->user('sched-super', 'superadmin');
        $attacker = $this->user('sched-attacker', 'admin');
        $schedule = $this->schedule($owner, 'Direktorski', 'direktor@example.test');
        $delivery = $this->delivery($schedule, 'direktor@example.test');
        $delivery->forceFill(['status' => 'failed'])->save();
        $orphan = $this->delivery(null, 'orphan@example.test');
        $orphan->forceFill(['status' => 'failed'])->save();
        $base = '/api/v1/admin/report-schedules/'.$schedule->id;

        $this->actingAs($attacker, 'sanctum');
        $this->patchJson($base, $this->payload('attacker@example.test'))->assertNotFound();
        $this->patchJson($base.'/toggle')->assertNotFound();
        $this->postJson($base.'/run')->assertNotFound();
        $this->postJson('/api/v1/admin/report-deliveries/'.$delivery->id.'/retry')->assertNotFound();
        $this->postJson('/api/v1/admin/report-deliveries/'.$orphan->id.'/retry')->assertNotFound();
        $this->deleteJson($base)->assertNotFound();

        $fresh = $schedule->fresh();
        self::assertNotNull($fresh, 'Tuđi raspored ne sme biti obrisan.');
        self::assertSame('Direktorski', $fresh->name);
        self::assertSame([['email' => 'direktor@example.test', 'name' => null]], $fresh->recipients_json);
        self::assertTrue($fresh->is_active);
        self::assertSame(2, ReportDelivery::query()->count(), 'Ručno slanje tuđeg rasporeda ne sme napraviti isporuku.');
        self::assertSame('failed', $delivery->fresh()->status);
        self::assertSame('failed', $orphan->fresh()->status);
    }

    public function test_api_owner_and_superadmin_keep_full_control(): void
    {
        $super = $this->user('sched-super', 'superadmin');
        $admin = $this->user('sched-admin', 'admin');
        $schedule = $this->schedule($admin, 'Moj raspored', 'ja@example.test');
        $delivery = $this->delivery($schedule, 'ja@example.test');
        $delivery->forceFill(['status' => 'failed'])->save();
        $orphan = $this->delivery(null, 'orphan@example.test');
        $orphan->forceFill(['status' => 'failed'])->save();
        $base = '/api/v1/admin/report-schedules/'.$schedule->id;

        $this->actingAs($admin, 'sanctum');
        $this->patchJson($base, $this->payload('novi@example.test'))->assertOk();
        self::assertSame('novi@example.test', $schedule->fresh()->recipients_json[0]['email']);
        $this->patchJson($base.'/toggle')->assertOk();
        self::assertFalse($schedule->fresh()->is_active);
        $this->postJson($base.'/run')->assertStatus(202)->assertJsonPath('data.queued', 1);
        $this->postJson('/api/v1/admin/report-deliveries/'.$delivery->id.'/retry')->assertStatus(202);
        self::assertSame('retry', $delivery->fresh()->status);

        $this->actingAs($super, 'sanctum');
        $this->patchJson($base.'/toggle')->assertOk();
        self::assertTrue($schedule->fresh()->is_active);
        $this->postJson('/api/v1/admin/report-deliveries/'.$orphan->id.'/retry')->assertStatus(202);
        self::assertSame('retry', $orphan->fresh()->status);
        $this->deleteJson($base)->assertOk();
        self::assertNull($schedule->fresh());
    }

    public function test_api_index_lists_only_own_schedules_and_deliveries_unless_superadmin(): void
    {
        $super = $this->user('sched-super', 'superadmin');
        $adminA = $this->user('sched-admin-a', 'admin');
        $adminB = $this->user('sched-admin-b', 'admin');
        $own = $this->schedule($adminA, 'Raspored A', 'a@example.test');
        $foreign = $this->schedule($adminB, 'Raspored B', 'b@example.test');
        $top = $this->schedule($super, 'Raspored S', 's@example.test');
        $ownDelivery = $this->delivery($own, 'a@example.test');
        $this->delivery($foreign, 'b@example.test');
        $this->delivery($top, 's@example.test');
        $this->delivery(null, 'orphan@example.test');

        $forAdmin = $this->actingAs($adminA, 'sanctum')->getJson('/api/v1/admin/report-schedules')->assertOk();
        self::assertSame([(int) $own->id], array_column($forAdmin->json('data'), 'id'));
        self::assertSame([(int) $ownDelivery->id], array_column($forAdmin->json('deliveries'), 'id'));

        $forSuper = $this->actingAs($super, 'sanctum')->getJson('/api/v1/admin/report-schedules')->assertOk();
        self::assertCount(3, $forSuper->json('data'));
        self::assertCount(4, $forSuper->json('deliveries'));
    }

    public function test_dispatch_never_delivers_as_superadmin_when_the_creator_lost_access(): void
    {
        $this->user('sched-super', 'superadmin'); // the old fallback actor; must never be used
        $active = $this->user('sched-active', 'admin');
        $blocked = $this->user('sched-blocked', 'admin');
        $demoted = $this->user('sched-demoted', 'admin');

        $control = $this->delivery($this->schedule($active, 'Aktivan', 'control@example.test'), 'control@example.test');
        $refused = [
            'blocked creator' => $this->delivery($this->schedule($blocked, 'Blokiran', 'blocked@example.test'), 'blocked@example.test'),
            'demoted creator' => $this->delivery($this->schedule($demoted, 'Razrešen', 'demoted@example.test'), 'demoted@example.test'),
            'missing creator' => $this->delivery($this->schedule(null, 'Bez kreatora', 'nocreator@example.test'), 'nocreator@example.test'),
            'deleted schedule' => $this->delivery(null, 'noschedule@example.test'),
        ];
        $blocked->forceFill(['status' => 'blocked'])->save();
        $demoted->forceFill(['role_id' => (int) Role::query()->where('slug', 'user')->valueOrFail('id')])->save();
        // dispatch() enqueues due schedules first; keep this test on the already pending deliveries only.
        ReportSchedule::query()->update(['next_run_at' => now()->addDay()]);

        $result = app(ReportScheduleService::class)->dispatch();

        self::assertSame('sent', $control->fresh()->status, (string) $control->fresh()->last_error);
        self::assertSame(['control@example.test'], $this->mailedTo());
        foreach ($refused as $case => $delivery) {
            $fresh = $delivery->fresh();
            self::assertSame('failed', $fresh->status, $case);
            self::assertStringContainsString(self::CREATOR_ERROR, (string) $fresh->last_error, $case);
            self::assertNull($fresh->sent_at, $case);
        }
        self::assertSame(1, $result['sent']);
        self::assertSame(4, $result['failed']);
    }

    public function test_enqueue_due_skips_schedules_of_creators_without_access(): void
    {
        $this->user('sched-super', 'superadmin');
        $active = $this->user('sched-active', 'admin');
        $blocked = $this->user('sched-blocked', 'admin');
        $good = $this->schedule($active, 'Aktivan', 'control@example.test');
        $bad = $this->schedule($blocked, 'Blokiran', 'blocked@example.test');
        $orphan = $this->schedule(null, 'Bez kreatora', 'nocreator@example.test');
        $blocked->forceFill(['status' => 'blocked'])->save();

        $result = app(ReportScheduleService::class)->enqueueDue();

        self::assertSame(1, $result['queued']);
        self::assertSame([(int) $good->id], ReportDelivery::query()->pluck('report_schedule_id')->map(static fn ($id): int => (int) $id)->all());
        foreach ([$bad, $orphan] as $skipped) {
            $fresh = $skipped->fresh();
            self::assertTrue($fresh->is_active, 'Preskočen raspored ostaje uključen za slučaj da se kreator vrati.');
            self::assertTrue($fresh->next_run_at->isFuture(), 'Preskočen raspored ne sme ostati na čelu reda.');
        }
    }
}
