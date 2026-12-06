<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Permission;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class UserGroupAdminService
{
    /** Permissions only a SuperAdmin hands out; a group carrying one is managed by the SuperAdmin alone. */
    public const RESERVED_PERMISSIONS = ['system.manage_users', 'system.manage_settings', ...User::SUPERADMIN_ONLY_ABILITIES];

    private const RESERVED_ONLY = 'Grupi možete dati samo dozvole koje i sami imate; dozvole za korisnike, sistemska podešavanja, backup i automatizaciju dodeljuje SuperAdministrator.';

    public function __construct(private readonly AuditLogger $audit)
    {
    }

    /** @param array<string,mixed> $data */
    public function create(array $data, User $actor): UserGroup
    {
        $this->authorize($actor);
        $this->guardRequestedPermissions($actor, $data);

        $group = DB::transaction(function () use ($data): UserGroup {
            $group = UserGroup::query()->create($this->groupPayload($data));
            $group->permissions()->sync($data['permissions'] ?? []);
            $group->categories()->sync($data['categories'] ?? []);

            return $group;
        }, 3);

        $this->audit->log(
            'user_group.created',
            'Grupa korisnika',
            $group,
            null,
            $group->load(['permissions', 'categories'])->toArray(),
            user: $actor,
        );

        return $group->fresh()->load(['permissions', 'categories'])->loadCount('users');
    }

    /** @param array<string,mixed> $data */
    public function update(UserGroup $group, array $data, User $actor): UserGroup
    {
        $this->authorize($actor);
        abort_unless($this->canManage($actor, $group), 403, self::RESERVED_ONLY);
        $this->guardRequestedPermissions($actor, $data);
        $before = $group->load(['permissions', 'categories'])->toArray();

        DB::transaction(function () use ($group, $data): void {
            $group->update($this->groupPayload($data));
            $group->permissions()->sync($data['permissions'] ?? []);
            $group->categories()->sync($data['categories'] ?? []);
        }, 3);

        $fresh = $group->fresh()->load(['permissions', 'categories'])->loadCount('users');
        $this->audit->log('user_group.updated', 'Grupa korisnika', $fresh, $before, $fresh->toArray(), user: $actor);

        return $fresh;
    }

    public function delete(UserGroup $group, User $actor): void
    {
        $this->authorize($actor);
        abort_unless($this->canManage($actor, $group), 403, self::RESERVED_ONLY);
        abort_if($group->users()->exists(), 422, 'Grupa se ne može obrisati dok ima korisnike.');
        $before = $group->load(['permissions', 'categories'])->toArray();
        $group->delete();
        $this->audit->log('user_group.deleted', 'Grupa korisnika', null, $before, null, user: $actor);
    }

    /**
     * May the actor edit, delete or hand out this group? Only when he may grant every permission it carries.
     * Reads the permissions from the database, not a loaded relation.
     */
    public function canManage(User $actor, UserGroup $group): bool
    {
        $grantable = $this->grantable($actor);

        return $grantable === null || !$group->permissions()->whereNotIn('slug', $grantable)->exists();
    }

    public function mayGrantPermission(User $actor, string $permissionSlug): bool
    {
        $grantable = $this->grantable($actor);

        return $grantable === null || in_array($permissionSlug, $grantable, true);
    }

    /**
     * Does the actor hold everything this group gives its members? Unlike canManage() this counts the reserved
     * permissions the actor holds himself: it answers "is this account above me", not "may I hand this out".
     */
    public function holdsEverythingIn(User $actor, ?UserGroup $group): bool
    {
        return $group === null
            || $actor->hasRole('superadmin')
            // An Administrator holds every permission except the SuperAdministrator-only ones, which permissionSlugs() leaves out.
            || !$group->permissions()->whereNotIn('slug', $actor->permissionSlugs())->exists();
    }

    /**
     * Ceiling: nobody hands out more than he holds, and the reserved permissions are handed out by the SuperAdmin.
     *
     * @return list<string>|null null = every permission (SuperAdmin)
     */
    private function grantable(User $actor): ?array
    {
        if ($actor->hasRole('superadmin')) {
            return null;
        }
        // An Administrator holds every permission through the role, a subagent only what his group gives him.
        $held = $actor->hasRole('admin')
            ? Permission::query()->pluck('slug')->map(static fn ($slug): string => (string) $slug)->all()
            : $actor->permissionSlugs();

        return array_values(array_diff($held, self::RESERVED_PERMISSIONS));
    }

    /** @param array<string,mixed> $data */
    private function guardRequestedPermissions(User $actor, array $data): void
    {
        $grantable = $this->grantable($actor);
        abort_if(
            $grantable !== null
                && Permission::query()->whereKey($data['permissions'] ?? [])->whereNotIn('slug', $grantable)->exists(),
            403,
            self::RESERVED_ONLY,
        );
    }

    private function authorize(User $actor): void
    {
        abort_unless($actor->can('system.manage_users'), 403);
    }

    /** @param array<string,mixed> $data @return array<string,mixed> */
    private function groupPayload(array $data): array
    {
        return [
            'name' => trim((string) $data['name']),
            'slug' => trim((string) ($data['slug'] ?? '')) ?: Str::slug((string) $data['name']),
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            'status' => (string) $data['status'],
            'category_access_mode' => (string) $data['category_access_mode'],
            'include_uncategorized' => (bool) ($data['include_uncategorized'] ?? false),
            'sort_order' => (int) $data['sort_order'],
        ];
    }
}
