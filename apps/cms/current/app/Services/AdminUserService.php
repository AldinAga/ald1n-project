<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

// MOBILE_V0_8_COMPLETE_USER_MANAGEMENT_BATCH12
final class AdminUserService
{
    private const DELEGATED_ONLY = 'Naloge Administratora i ulogu Administratora može da menja samo SuperAdministrator.';
    private const ABOVE_CEILING = 'Ovaj nalog ima dozvole koje vi nemate, pa ga ne možete menjati.';
    public const RESERVED_GROUP ='Članstvo u ovoj grupi menja samo SuperAdministrator.';

    public function __construct(private readonly AuditLogger $audit)
    {
    }

    /** @param array<string,mixed> $data */
    public function create(array $data, User $actor): User
    {
        $this->authorize($actor);

        $this->guardSuperAdminRole($actor, (int) $data['role_id']);
        $roleSlug = (string) Role::query()->whereKey((int) $data['role_id'])->value('slug');
        abort_unless($this->mayAssignRole($actor, $roleSlug), 403, self::DELEGATED_ONLY);
        abort_unless(
            $this->mayAssignGroup($actor, $roleSlug === 'customer' ? null : $this->groupId($data)),
            403,
            self::RESERVED_GROUP,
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
            $roleChanges = (int) $newRole->getKey() !== (int) $locked->role_id;
            $currentGroupId = $locked->user_group_id !== null ? (int) $locked->user_group_id : null;
            $nextGroupId = $newRole->slug === 'customer' ? null : $this->groupId($data);
            if ((int) $locked->getKey() === (int) $actor->getAuthIdentifier()) {
                abort_if(
                    !$actor->hasRole('superadmin')
                        && ($roleChanges || $nextStatus !== (string) $locked->status || $nextGroupId !== $currentGroupId),
                    403,
                    'Sopstvenu ulogu, grupu i status može da promeni samo SuperAdministrator.',
                );
            } else {
                // Each rule is asked only about what actually changes, so an unchanged role or group never refuses an edit.
                abort_unless($this->canManage($actor, $locked), 403, $this->denial($locked));
                abort_unless(!$roleChanges || $this->mayAssignRole($actor, (string) $newRole->slug), 403, self::DELEGATED_ONLY);
                // Membership of a group the actor may not hand out is fixed both ways: he neither puts an account
                // in nor takes it out, and a new status counts as taking it out. (A role change open to him is the
                // one to customer, which empties the group and is caught as a group change.)
                $membershipFixed = !$this->mayAssignGroup($actor, $currentGroupId);
                abort_if(
                    $membershipFixed && ($nextStatus !== (string) $locked->status || $nextGroupId !== $currentGroupId),
                    403,
                    self::RESERVED_GROUP,
                );
                abort_unless(
                    $nextGroupId === $currentGroupId || $this->mayAssignGroup($actor, $nextGroupId),
                    403,
                    self::RESERVED_GROUP,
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
                app(PortalSessionService::class)->unlinkDevices($locked);
                // Open reset links and invitations were issued for the old password; they end with it.
                DB::table('password_reset_tokens')->where('user_id', (int) $locked->getKey())->whereNull('used_at')->delete();
                if (Schema::hasTable('user_activation_tokens')) {
                    DB::table('user_activation_tokens')->where('user_id', (int) $locked->getKey())->whereNull('accepted_at')->delete();
                }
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

    /** May the actor place an account into this group? Groups with reserved permissions are handed out by the SuperAdmin. */
    public function mayAssignGroup(User $actor, ?int $groupId): bool
    {
        $group = $groupId !== null ? UserGroup::query()->find($groupId) : null;

        return $group === null || app(UserGroupAdminService::class)->canManage($actor, $group);
    }

    /** @param array<string,mixed> $data */
    private function groupId(array $data): ?int
    {
        return ($data['user_group_id'] ?? null) !== null ? (int) $data['user_group_id'] : null;
    }

    /** May the actor edit this account at all? Own account: yes (role and status stay fixed, see update()). */
    public function canManage(User $actor, User $target): bool
    {
        if ($actor->hasRole('superadmin') || (int) $target->getKey() === (int) $actor->getKey()) {
            return true;
        }
        if (!$target->hasRole('user', 'customer')) {
            return false;
        }

        // Ceiling: an account whose group gives it more than the actor holds is not his to change.
        return $target->hasRole('customer') || $target->user_group_id === null
            || app(UserGroupAdminService::class)->holdsEverythingIn($actor, $target->group);
    }

    /** Why canManage() said no: an Administrator account, or an account whose group gives it more than the actor holds. */
    public function denial(User $target): string
    {
        return $target->hasRole('user', 'customer') ? self::ABOVE_CEILING : self::DELEGATED_ONLY;
    }

    /**
     * A new status can open an account (an invitation activates it); for a member of a group the actor may not hand out
     * that is the status change update() refuses. An active account is not opened by anything.
     */
    public function mayActivate(User $actor, User $target): bool
    {
        return $target->status === 'active' || $this->mayAssignGroup($actor, $target->user_group_id !== null ? (int) $target->user_group_id : null);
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
