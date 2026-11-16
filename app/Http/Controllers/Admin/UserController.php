<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeactivateUserRequest;
use App\Models\User;
use App\Services\Admin\AdminUserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly AdminUserService $users) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        return view('admin.users.index', [
            'users' => $this->users->paginate(
                Str::trim($this->queryString($request, 'search')),
                Str::trim($this->queryString($request, 'role')),
                Str::trim($this->queryString($request, 'status')),
            ),
        ]);
    }

    public function show(User $user): View
    {
        Gate::authorize('view', $user);

        return view('admin.users.show', ['user' => $user]);
    }

    public function deactivate(DeactivateUserRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('deactivate', $user);

        $this->users->deactivate($request->user(), $user, $request->validated('reason'));

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', 'Owner account deactivated.');
    }

    public function activate(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('activate', $user);

        $this->users->activate($request->user(), $user);

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', 'Owner account reactivated.');
    }
}
