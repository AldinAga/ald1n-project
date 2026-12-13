<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminUserRequest;
use App\Models\Role;
use App\Models\User;
use App\Models\UserGroup;
use App\Services\AdminUserService;
use App\Services\UserDeletionService;
use App\Services\UserGroupAdminService;
use App\Services\UserRetirementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// MOBILE_V0_8_COMPLETE_USER_MANAGEMENT_BATCH12
final class UserController extends Controller
{
    public function index(Request $request, AdminUserService $service, UserGroupAdminService $groupService): View
    {
        $groups = UserGroup::query()->orderBy('sort_order')->orderBy('name')->get();
        $query = User::query()->whereNull('retired_at')->with(['role', 'group'])->latest('id');
        if ($search = trim((string) $request->query('q'))) {
            $query->where(static function ($q) use ($search): void {
                $q->where('username', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('first_name', 'like', '%'.$search.'%')
                    ->orWhere('last_name', 'like', '%'.$search.'%');
            });
        }
        if (in_array($request->query('status'), ['pending', 'active', 'blocked'], true)) {
            $query->where('status', $request->query('status'));
        }

        return view('admin.users.index', [
            'users' => $query->paginate(30)->withQueryString(),
            // Only roles the actor may assign; the view keeps the actor's own role as a fixed value.
            'roles' => Role::query()->orderBy('id')->get()
                ->filter(static fn (Role $role): bool => $service->mayAssignRole($request->user(), (string) $role->slug))
                ->values(),
            'roleCount' => Role::query()->count(),
            'userService' => $service,
            'groups' => $groups,
            // Groups the actor may hand out; an account keeps showing the group it is already in.
            'assignableGroupIds' => $groups
                ->filter(static fn (UserGroup $group): bool => $groupService->canManage($request->user(), $group))
                ->modelKeys(),
        ]);
    }

    public function store(AdminUserRequest $request, AdminUserService $users): RedirectResponse
    {
        $users->create($request->validated(), $request->user());

        return back()->with('status', 'Korisnik je dodat.');
    }

    public function update(
        AdminUserRequest $request,
        User $user,
        AdminUserService $users,
    ): RedirectResponse {
        $users->update($user, $request->validated(), $request->user());

        return back()->with('status', 'Korisnik je izmenjen.');
    }
    public function retirementPreview(Request $request, User $user, UserRetirementService $retirement): View
    {
        return view('admin.users.retirement-preview', [
            'target' => $user,
            'impact' => $retirement->impact($user, $request->user()),
        ]);
    }

    public function retire(Request $request, User $user, UserRetirementService $retirement): RedirectResponse
    {
        $validated = $request->validate(['confirmation' => ['required', 'in:OBRISI']]);
        $retirement->retire($user, $request->user());
        return redirect()->route('admin.users.index')
            ->with('status', 'Nalog je deaktiviran; porudžbine su prenete na SuperAdministratora. Lični podaci se brišu posle '.UserDeletionService::graceDays().' dana.');
    }
}
