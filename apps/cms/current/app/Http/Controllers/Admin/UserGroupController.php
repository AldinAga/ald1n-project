<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminUserGroupRequest;
use App\Models\Category;
use App\Models\Permission;
use App\Models\UserGroup;
use App\Services\UserGroupAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class UserGroupController extends Controller
{
    public function index(Request $request, UserGroupAdminService $service): View
    {
        return view('admin.user-groups.index', [
            'groups' => UserGroup::query()->with(['permissions', 'categories'])->withCount('users')->orderBy('sort_order')->orderBy('name')->get(),
            // Only permissions the actor may hand out; groups he may not edit are shown read-only by the view.
            'permissions' => Permission::query()->orderBy('sort_order')->orderBy('name')->get()
                ->filter(static fn (Permission $permission): bool => $service->mayGrantPermission($request->user(), (string) $permission->slug))
                ->values(),
            'groupService' => $service,
            'categories' => Category::query()->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(AdminUserGroupRequest $request, UserGroupAdminService $groups): RedirectResponse
    {
        $groups->create($request->payload(), $request->user());

        return back()->with('status', 'Grupa korisnika je dodata.');
    }

    public function update(
        AdminUserGroupRequest $request,
        UserGroup $userGroup,
        UserGroupAdminService $groups,
    ): RedirectResponse {
        $groups->update($userGroup, $request->payload(), $request->user());

        return back()->with('status', 'Grupa korisnika je izmenjena.');
    }

    public function destroy(Request $request, UserGroup $userGroup, UserGroupAdminService $groups): RedirectResponse
    {
        abort_unless($request->user()?->can('system.manage_users'), 403);
        $groups->delete($userGroup, $request->user());

        return back()->with('status', 'Grupa korisnika je obrisana.');
    }
}
