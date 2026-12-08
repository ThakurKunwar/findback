<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Identity\Enums\UserRole;
use App\Domain\Identity\Models\User;
use App\Domain\Moderation\Actions\ChangeUserRole;
use App\Domain\Moderation\Actions\RestoreUser;
use App\Domain\Moderation\Actions\SuspendUser;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class UsersController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $role = UserRole::tryFrom((string) $request->query('role', ''));
        $onlySuspended = $request->query('state') === 'suspended';

        $users = User::query()
            ->withCount(['reports', 'claims'])
            ->when($search !== '', function ($q) use ($search): void {
                $like = '%' . addcslashes($search, '%_\\') . '%';
                $q->where(fn($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->when($role, fn($q) => $q->where('role', $role->value))
            ->when($onlySuspended, fn($q) => $q->whereNotNull('suspended_at'))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users', ['users' => $users, 'search' => $search, 'role' => $role, 'onlySuspended' => $onlySuspended]);
    }

    public function suspend(Request $request, User $user, SuspendUser $suspend): RedirectResponse
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:250']]);

        $suspend($request->user(), $user, $validated['reason']);

        return back()->with('status', 'Account suspended.');
    }

    public function restore(Request $request, User $user, RestoreUser $restore): RedirectResponse
    {
        $restore($request->user(), $user);

        return back()->with('status', 'Account restored.');
    }

    public function role(Request $request, User $user, ChangeUserRole $change): RedirectResponse
    {
        $validated = $request->validate(['role' => ['required', UserRole::rule()]]);

        $change($request->user(), $user, UserRole::from($validated['role']));

        return back()->with('status', 'Role updated.');
    }
}
