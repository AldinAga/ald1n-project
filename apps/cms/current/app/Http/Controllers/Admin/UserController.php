<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminUserRequest;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Models\UserGroup;
use App\Services\AdminUserService;
use App\Services\UserDeletionService;
use App\Services\UserGroupAdminService;
use App\Services\UserRetirementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

    /**
     * Pregled povučenih naloga (samo SuperAdministrator). Bez ličnih podataka: ime i e-pošta se anonimizuju
     * po isteku roka, pa se ne prikazuju. SuperAdministrator može poništiti povlačenje dok anonimizacija nije
     * izvršena (restore); nalog bez linka za poništavanje se vraća samo ovdje.
     */
    public function retired(Request $request): View
    {
        abort_unless($request->user()->hasRole('superadmin'), 403);

        $users = User::query()->whereNotNull('retired_at')->with('role')->orderByDesc('retired_at')->orderByDesc('id')
            ->paginate(30)->withQueryString();
        $ids = $users->getCollection()->map(static fn (User $u): int => (int) $u->getKey())->all();

        $requests = [];
        if ($ids !== [] && UserDeletionService::available()) {
            foreach (DB::table('account_deletion_requests')->whereIn('user_id', $ids)->orderBy('id')->get() as $row) {
                $requests[(int) $row->user_id] = $row; // the newest row per user wins
            }
        }
        $reasons = [];
        if ($ids !== []) {
            foreach (AuditLog::query()->where('action', 'user.retired')
                ->where('auditable_type', (new User())->getMorphClass())->whereIn('auditable_id', $ids)
                ->orderBy('id')->get(['auditable_id', 'metadata_json']) as $log) {
                $reasons[(int) $log->auditable_id] = trim((string) ($log->metadata_json['reason'] ?? ''));
            }
        }

        return view('admin.users.retired', [
            'users' => $users,
            'requests' => $requests,
            'reasons' => $reasons,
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
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
            'current_password' => ['required', 'string', 'max:255'],
        ], [
            'reason.required' => 'Upišite razlog povlačenja naloga.',
            'reason.min' => 'Razlog mora imati najmanje 5 znakova.',
            'reason.max' => 'Razlog može imati najviše 500 znakova.',
            'current_password.required' => 'Unesite vašu lozinku da potvrdite povlačenje.',
        ]);
        $actor = $request->user();
        $retirement->confirmActorPassword($actor, $validated['current_password']);
        $retirement->retire($user, $actor, trim($validated['reason']));
        $days = UserDeletionService::graceDays();

        return redirect()->route('admin.users.index')
            ->with('status', 'Nalog je povučen i zaduženja su prenesena na vas. Do anonimizacije nakon '.$days.' dana ('.now()->addDays($days)->format('d.m.Y.').') povlačenje možete poništiti na stranici Povučeni nalozi.');
    }

    public function restore(Request $request, User $user, UserRetirementService $retirement): RedirectResponse
    {
        $actor = $request->user();
        // Non-SuperAdministrators get 403 before any validation or password attempt is counted.
        abort_unless($actor->hasRole('superadmin'), 403);
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
            'current_password' => ['required', 'string', 'max:255'],
        ], [
            'reason.required' => 'Upišite razlog vraćanja naloga.',
            'reason.min' => 'Razlog mora imati najmanje 5 znakova.',
            'reason.max' => 'Razlog može imati najviše 500 znakova.',
            'current_password.required' => 'Unesite vašu lozinku da potvrdite vraćanje.',
        ]);
        $retirement->confirmActorPassword($actor, $validated['current_password']);
        $result = $retirement->restore($user, $actor, trim($validated['reason']));

        return redirect()->route('admin.users.retired')->with('status', $result['status'] === 'blocked'
            ? 'Povlačenje je poništeno, ali nalog ostaje blokiran jer prethodno stanje nije evidentirano. Odblokirajte ga u listi korisnika.'
            : 'Povlačenje je poništeno i anonimizacija je otkazana. Prenete porudžbine ostaju kod SuperAdministratora koji je nalog povukao; pristupi i uređaji se ne vraćaju.');
    }
}
