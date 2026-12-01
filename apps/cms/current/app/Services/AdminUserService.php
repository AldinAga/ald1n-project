<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

// MOBILE_V0_8_COMPLETE_USER_MANAGEMENT_BATCH12
final class AdminUserService
{
    private const DELEGATED_ONLY = 'Naloge Administratora i ulogu Administratora može da menja samo SuperAdministrator.';

    public function __construct(private readonly AuditLogger $audit)
    {
    }

    /** @param array<string,mixed> $data */
    public function create(array $data, User $actor): User
    {
        $this->authorize($actor);

        $this->guardSuperAdminRole($actor, (int) $data['role_id']);
        abort_unless(
            $this->mayAssignRole($actor, (string) Role::query()->whereKey((int) $data['role_id'])->value('slug')),
            403,
            self::DELEGATED_ONLY,
        );

        return DB::transaction(function () use ($data, $actor): User {
            $password = (string) ($data['password'] ?? '');
            unset($data['password']);

            if (Role::query()->whereKey((int)$data['role_id'])->value('slug') === 'customer') {
                $data['user_group_id'] = null;
            }
            $data['password_hash'] = Hash::make($password);
            // Invarijanta: poznata lozinka => password_changed_at nije null (UserDeletionService::needsPassword).
            $data['password_changed_at'] = now();
            if ((string) $data['status'] === 'active') {
                $data['approved_by'] = (int) $actor->getAuthIdentifier();
                $data['approved_at'] = now();
            }

            $user = User::query()->create($data);
            $user->load(['role', 'group']);

            $this->audit->log(
                'user.created',
                'Korisnik',
                $user,
                null,
                $user->toArray(),
                user: $actor,
            );

            return $user;
        }, 5);
    }

    /**
     * @param array<string,mixed> $data
     * @return array{user:User,password_changed:bool,reauthenticate:bool}
     */
    public function update(User $target, array $data, User $actor): array
    {
        $this->authorize($actor);

        return DB::transaction(function () use ($target, $data, $actor): array {
            $locked = User::query()
                ->with(['role', 'group'])
                ->lockForUpdate()
                ->findOrFail((int) $target->getKey());

            abort_if($locked->retired_at !== null, 422, 'Trajno uklonjen nalog ne može ponovo da se aktivira niti uređuje.');
            $before = $locked->toArray();
            $newRole = Role::query()->findOrFail((int) $data['role_id']);
            // Only a SuperAdmin may touch a SuperAdmin account or hand out the SuperAdmin role.
            abort_if(
                $locked->hasRole('superadmin') && !$actor->hasRole('superadmin'),
                403,
                'Nalog SuperAdministratora može da menja samo SuperAdministrator.',
            );
            $this->guardSuperAdminRole($actor, (int) $newRole->getKey());
            $nextStatus = (string) $data['status'];
            // system.manage_users is role-wide (every Administrator has it), so the target decides, not the permission.
            if ((int) $locked->getKey() === (int) $actor->getAuthIdentifier()) {
                abort_if(
                    !$actor->hasRole('superadmin')
                        && ((int) $newRole->getKey() !== (int) $locked->role_id || $nextStatus !== (string) $locked->status),
                    403,
                    'Sopstvenu ulogu i status može da promeni samo SuperAdministrator.',
                );
            } else {
                abort_unless(
                    $this->canManage($actor, $locked) && $this->mayAssignRole($actor, (string) $newRole->slug),
                    403,
                    self::DELEGATED_ONLY,
                );
            }
            if ($newRole->slug === 'customer') $data['user_group_id'] = null;

            if ($locked->hasRole('superadmin')) {
                $removesEffectiveSuperAdmin = (string) $newRole->slug !== 'superadmin' || $nextStatus !== 'active';
                $isCurrentlyActive = (string) $locked->status === 'active';
                if ($removesEffectiveSuperAdmin && $isCurrentlyActive) {
                    $activeSuperAdminIds = User::query()
                        ->select('users.id')
                        ->where('status', 'active')
                        ->whereHas('role', static fn ($query) => $query->where('slug', 'superadmin'))
                        ->lockForUpdate()
                        ->pluck('users.id');

                    abort_if(
                        $activeSuperAdminIds->count() <= 1,
                        422,
                        'Poslednji aktivni SuperAdmin ne može biti degradiran ili blokiran.',
                    );
                }
            }

            $password = (string) ($data['password'] ?? '');
            $passwordChanged = $password !== '';
            unset($data['password']);

            if ($passwordChanged) {
                $data['password_hash'] = Hash::make($password);
                $data['password_changed_at'] = now();
            }

            if ((string) $locked->status !== 'active' && $nextStatus === 'active') {
                $data['approved_by'] = (int) $actor->getAuthIdentifier();
                $data['approved_at'] = now();
            }

            $previousStatus = (string) $locked->status;
            $locked->update($data);
            // Zahtjev za brisanje naloga u roku mirovanja: odblokiranje ga zatvara, blokada ga preuzima.
            if ($previousStatus !== $nextStatus && UserDeletionService::available()) {
                app(UserDeletionService::class)->adminChangedStatus($locked, $previousStatus, $nextStatus);
            }
            if ($passwordChanged) {
                $locked->tokens()->delete();
                // Same as PasswordResetService: a new password also ends web sessions and the remember cookie.
                $locked->forceFill(['remember_token' => Str::random(60)])->save();
                app(PortalSessionService::class)->revokeAll($locked, $actor);
            }

            $locked->clearResolvedAccessCache();
            $fresh = $locked->fresh(['role', 'group']) ?? $locked;

            $this->audit->log(
                'user.updated',
                'Korisnik',
                $fresh,
                $before,
                $fresh->toArray(),
                [
                    'password_changed' => $passwordChanged,
                    'tokens_revoked' => $passwordChanged,
                ],
                user: $actor,
            );

            return [
                'user' => $fresh,
                'password_changed' => $passwordChanged,
                'reauthenticate' => $passwordChanged
                    && (int) $fresh->getKey() === (int) $actor->getAuthIdentifier(),
            ];
        }, 5);
    }

    /**
     * May the actor hand out this role? Only a SuperAdmin manages Administrators; everyone else with
     * system.manage_users is limited to subagents (user) and buyers (customer).
     */
    public function mayAssignRole(User $actor, string $roleSlug): bool
    {
        return $actor->hasRole('superadmin') || in_array($roleSlug, ['user', 'customer'], true);
    }

    /** May the actor edit this account at all? Own account: yes (role and status stay fixed, see update()). */
    public function canManage(User $actor, User $target): bool
    {
        return $actor->hasRole('superadmin')
            || (int) $target->getKey() === (int) $actor->getKey()
            || $target->hasRole('user', 'customer');
    }

    private function guardSuperAdminRole(User $actor, int $roleId): void
    {
        abort_if(
            !$actor->hasRole('superadmin') && Role::query()->whereKey($roleId)->value('slug') === 'superadmin',
            403,
            'Ulogu SuperAdministratora može da dodeli samo SuperAdministrator.',
        );
    }

    private function authorize(User $actor): void
    {
        abort_unless($actor->can('system.manage_users'), 403);
    }
}
