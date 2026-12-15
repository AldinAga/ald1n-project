<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Safe first-stage user retirement. Never physically deletes a user or business record.
 *
 * Preview and write paths share this service. Release remains gated on MySQL
 * integration tests and complete relationship classification before merge.
 */
final class UserRetirementService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly UserRetirementRelationPolicy $relations,
        private readonly UserRetirementWorkTransferService $work,
    ) {
    }

    /**
     * Read-only impact preview. Counts are computed again inside the write transaction.
     *
     * @return array<string,int>
     */
    public function impact(User $target, User $actor): array
    {
        abort_unless($actor->status === 'active' && $actor->retired_at === null && $actor->hasRole('superadmin'), 403);
        abort_if((int) $actor->getKey() === (int) $target->getKey(), 422);
        abort_if($target->hasRole('superadmin'), 422);

        return $this->counts($target);
    }

    /**
     * Password re-check for the acting SuperAdministrator, shared by the web and API retirement routes.
     * Five failures lock the check for ten minutes.
     */
    public function confirmActorPassword(User $actor, string $given): void
    {
        $key = 'user-retirement-reauth:'.$actor->getKey();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['current_password' => 'Previše neuspešnih potvrda lozinke. Pokušajte ponovo za '.max(1, (int) ceil(RateLimiter::availableIn($key) / 60)).' min.']);
        }
        $hash = (string) ($actor->password_hash ?? '');
        if ($hash === '' || !password_verify($given, $hash)) {
            RateLimiter::hit($key, 600);
            throw ValidationException::withMessages(['current_password' => 'Lozinka nije ispravna.']);
        }
        RateLimiter::clear($key);
    }

    /**
     * @return array<string,int|string>
     */
    public function retire(User $target, User $actor, ?string $reason = null): array
    {
        abort_unless($actor->status === 'active' && $actor->retired_at === null && $actor->hasRole('superadmin'), 403);
        abort_if((int) $actor->getKey() === (int) $target->getKey(), 422, 'Ne možete obrisati sopstveni nalog.');

        // Povlačenje i zakazivanje anonimizacije ličnih podataka su jedna celina: bez reda zahteva
        // nalog bi ostao povučen, a ime i e-pošta bi ostali u bazi.
        return DB::transaction(function () use ($target, $actor, $reason): array {
            $result = $this->execute($target, $actor, false, $reason);
            app(UserDeletionService::class)->scheduleAdminAnonymization($target, $actor);

            return $result + ['anonymization_after_days' => UserDeletionService::graceDays()];
        }, 5);
    }

    /**
     * Undo a retirement while its anonymization has not run yet. Restores the status the account had before
     * retirement (read from the user.retired audit record; blocked when unknown) and cancels the pending
     * anonymization request. Orders and work already handed to the retiring SuperAdministrator stay there;
     * revoked sessions, tokens, devices and one-use credentials are not recreated.
     *
     * @return array<string,int|string>
     */
    public function restore(User $target, User $actor, string $reason): array
    {
        abort_unless($actor->status === 'active' && $actor->retired_at === null && $actor->hasRole('superadmin'), 403);

        return DB::transaction(function () use ($target, $actor, $reason): array {
            // Same lock order as UserDeletionService::complete(): request row first, then the user.
            $request = UserDeletionService::available()
                ? DB::table('account_deletion_requests')->where('user_id', (int) $target->getKey())->orderByDesc('id')->lockForUpdate()->first()
                : null;
            $locked = User::query()->lockForUpdate()->findOrFail((int) $target->getKey());
            abort_if($locked->retired_at === null, 422, 'Nalog nije povučen.');
            abort_if($request !== null && $request->status === 'completed', 422, 'Nalog je već anonimizovan i ne može se vratiti.');

            $log = AuditLog::query()->where('action', 'user.retired')
                ->where('auditable_type', $locked->getMorphClass())->where('auditable_id', $locked->getKey())
                ->orderByDesc('id')->first(['before_json']);
            $before = (string) ($log?->before_json['status'] ?? '');
            $status = in_array($before, ['active', 'pending'], true) ? $before : 'blocked';

            $locked->forceFill(['status' => $status, 'retired_at' => null])->save();
            $cancelled = 0;
            if ($request !== null && in_array($request->status, ['pending', 'waiting_obligations'], true)) {
                $cancelled = DB::table('account_deletion_requests')->where('id', $request->id)->update([
                    'status' => 'cancelled', 'cancel_token_hash' => null, 'confirm_token_hash' => null, 'updated_at' => now(),
                ]);
            }

            $this->audit->log(
                'user.retirement_reverted',
                'Korisnik',
                $locked,
                ['status' => 'blocked', 'retired' => true],
                ['status' => $status, 'retired' => false],
                ['reason' => $reason, 'anonymization_cancelled' => $cancelled > 0],
                user: $actor,
            );

            return ['status' => $status, 'anonymization_cancelled' => (int) ($cancelled > 0)];
        }, 5);
    }

    /**
     * Retirement step of the account-deletion flow (UserDeletionService). The
     * system acts as the successor: the account may be blocked already (grace
     * period) and may be a SuperAdministrator, but only when a different active
     * SuperAdministrator receives the work. Orders owned by a customer stay on
     * the account (they become the anonymised user); orders owned by staff move
     * to the successor like in retire(). Without a successor nothing may need
     * transferring.
     *
     * @return array<string,int|string>
     */
    public function retireForAccountDeletion(User $target, ?User $successor): array
    {
        abort_if($successor !== null && (int) $successor->getKey() === (int) $target->getKey(), 422);

        return $this->execute($target, $successor, true);
    }

    /** @return array<string,int> */
    private function counts(User $target): array
    {
        // Verify EVERY known foreign key and non-FK actor field, never rely
        // on a partial preview or a stale production schema.
        $schema = $this->relations->verifySchema();
        $id = (int) $target->getKey();

        return [
            'orders' => (int) DB::table('orders')->where('user_id', $id)->count(),
            'commissions' => (int) DB::table('order_commissions')->where('user_id', $id)->count(),
            'warranties' => (int) DB::table('product_warranties')->where('user_id', $id)->count(),
            'conversations' => (int) DB::table('portal_conversations')->where('user_id', $id)->count(),
            'assignments' => (int) DB::table('order_assignments')->where('new_supplier_user_id', $id)->count(),
            // History above remains linked to the original user permanently.
            ...$this->work->counts($id),
            'foreign_keys' => $schema['foreign_keys'],
            'unconstrained_history' => $schema['unconstrained_history'],
        ];
    }

    /**
     * @return array<string,int|string>
     */
    private function execute(User $target, ?User $actor, bool $accountDeletion, ?string $reason = null): array
    {
        return DB::transaction(function () use ($target, $actor, $accountDeletion, $reason): array {
            $recipient = null;
            if ($actor !== null) {
                $recipient = User::query()
                    ->whereKey((int) $actor->getKey())
                    ->where('status', 'active')
                    ->whereNull('retired_at')
                    ->lockForUpdate()
                    ->firstOrFail();
                abort_unless($recipient->hasRole('superadmin'), 403);
            }

            $locked = User::query()->lockForUpdate()->findOrFail((int) $target->getKey());
            if (!$accountDeletion) {
                abort_if($locked->hasRole('superadmin'), 422, 'SuperAdministrator nalog se ne briše ovim postupkom.');
            }
            abort_if($locked->retired_at !== null, 422, 'Nalog je već trajno deaktiviran.');
            if (!$accountDeletion) {
                abort_if($locked->status === 'blocked', 422, 'Nalog je već blokiran. Potrebna je zasebna provera.');
            }

            // 121 FK + 7 unconstrained columns are classified and schema-checked.
            // Commission ownership, warranties, conversations, assignments and
            // audit actors are historical. They remain on this retained user row.
            $impact = $this->counts($locked);

            // Account deletion without a successor is only possible when there is nothing to hand over.
            $transferOrders = !$accountDeletion || $locked->hasRole('admin', 'superadmin');
            if ($recipient === null) {
                abort_if(
                    ($transferOrders && $impact['orders'] > 0) || array_sum($this->work->counts((int) $locked->getKey())) > 0,
                    422,
                    'Nalog ima aktivna zaduženja, a nasledni SuperAdministrator ne postoji.',
                );
            }

            // A business entity is never deleted by cascading FK effects because
            // the user record survives. Keep original attribution in an append-only
            // owner-link history before reassigning the operational order owner.
            // Lock each source order; rollback includes histories if a later step fails.
            $orders = 0;
            if ($transferOrders && $recipient !== null) {
                $orderIds = DB::table('orders')
                    ->where('user_id', (int) $locked->getKey())
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->pluck('id');

                $orders = $orderIds->count();
                abort_if($orders !== $impact['orders'], 409, 'Lista porudžbina se promenila. Ponovite pregled.');

                if ($orders > 0) {
                    $at = now();
                    foreach ($orderIds->chunk(300) as $chunk) {
                        $rows = [];
                        foreach ($chunk as $orderId) {
                            $rows[] = [
                                'order_id' => (int) $orderId,
                                'from_user_id' => (int) $locked->getKey(),
                                'to_user_id' => (int) $recipient->getKey(),
                                'changed_by' => (int) $recipient->getKey(),
                                'reason' => 'Bezbedno povlačenje korisničkog naloga (user.retired)',
                                'created_at' => $at,
                            ];
                        }

                        DB::table('portal_order_link_history')->insert($rows);
                    }

                    // DB uniqueness/FK failures MUST abort the entire transaction.
                    try {
                        $affected = DB::table('orders')
                            ->where('user_id', (int) $locked->getKey())
                            ->whereIn('id', $orderIds->all())
                            ->update(['user_id' => (int) $recipient->getKey()]);
                    } catch (\Illuminate\Database\UniqueConstraintViolationException $exception) {
                        abort(409, 'Prenos nije bezbedan zbog konflikta ključa porudžbine. Nijedan podatak nije izmenjen.');
                    }
                    abort_if($affected !== $orders, 409, 'Prenos porudžbina nije potpun.');
                }
            }

            // Move ONLY active operational assignments and append durable audit
            // records in this same transaction; terminal assignment history stays.
            $transfers = $recipient !== null ? $this->work->transfer($locked, $recipient, $impact) : [];

            // Block login immediately while retaining the original user row,
            // financial ownership, warranties, CRM and historical actor IDs.
            $locked->forceFill(['status' => 'blocked', 'retired_at' => now(), 'remember_token' => null])->save();
            DB::table('user_login_sessions')
                ->where('user_id', (int) $locked->getKey())
                ->whereNull('revoked_at')
                ->whereNull('logged_out_at')
                ->update(['revoked_at' => now(), 'revoked_by' => $recipient?->getKey()]);
            // Preserve device records for security history; neutralize every push
            // destination and revoke device access before deleting bearer tokens.
            DB::table('mobile_devices')
                ->where('user_id', (int) $locked->getKey())
                ->update([
                    'revoked_at' => now(),
                    'notifications_enabled' => false,
                    'push_token' => null,
                    'push_token_hash' => null,
                    'updated_at' => now(),
                ]);
            $locked->tokens()->delete();

            // Revoke outstanding one-use recovery/activation credentials.
            // Accepted invitations remain historic evidence.
            DB::table('user_activation_tokens')->where('user_id', (int) $locked->getKey())
                ->whereNull('accepted_at')->delete();
            DB::table('password_reset_tokens')->where('user_id', (int) $locked->getKey())
                ->whereNull('used_at')->delete();
            DB::table('restore_credentials')->where('user_id', (int) $locked->getKey())->delete();

            // Prevent queued pushes to the retired identity. Retain outbox
            // rows as evidence of an attempted notification.
            DB::table('mobile_push_outbox')
                ->where('user_id', (int) $locked->getKey())
                ->where('status', 'pending')
                ->update([
                    'status' => 'failed',
                    'failed_at' => now(),
                    'last_error' => 'Nalog je trajno deaktiviran; push nije poslat.',
                    'updated_at' => now(),
                ]);

            $this->audit->log(
                'user.retired',
                'Korisnik',
                $locked,
                ['status' => $target->status],
                ['status' => 'blocked'],
                [
                    'mode' => $accountDeletion ? 'account_deletion_retirement' : 'non_destructive_retirement',
                    'transferred_orders' => $orders,
                    'recipient_user_id' => $recipient?->getKey(),
                    'reason' => $reason,
                    'preserved_commissions' => $impact['commissions'],
                    'preserved_warranties' => $impact['warranties'],
                    'preserved_conversations' => $impact['conversations'],
                    'preserved_order_assignments' => $impact['assignments'],
                    'schema_foreign_keys' => $impact['foreign_keys'],
                    'schema_unconstrained_history' => $impact['unconstrained_history'],
                    'active_work_transfers' => $transfers,
                ],
                user: $recipient ?? $actor,
            );

            return [
                'orders' => $orders,
                'recipient_id' => $recipient?->getKey() === null ? 0 : (int) $recipient->getKey(),
                'mode' => $accountDeletion ? 'account_deletion_retirement' : 'non_destructive_retirement',
                ...$transfers,
            ];
        }, 5);
    }
}
