<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Services\Authorization\AccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly AccessService $access) {}

    public function index(): View
    {
        $users = User::query()
            ->with(['levels', 'roleAssignment.role'])
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(20);

        return view('users.index', [
            'users' => $users,
        ]);
    }

    public function create(): View
    {
        return view('users.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::query()->create($data);

        $this->access->saveUserAccess($request->user(), $user, [UserLevel::DEFAULT_ID]);

        return redirect()->route('list.users')->with('status', 'User created.');
    }

    public function edit(User $user): View
    {
        $user->load(['levels', 'roleAssignment.role']);

        return view('users.edit', [
            'user' => $user,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if (($data['password'] ?? null) === null) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('edit.users', $user)->with('status', 'User updated.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($this->isLastAdministrator($user)) {
            return back()->with('error', 'You cannot delete the last administrator account. Assign the Administrator level to another user first.');
        }

        $user->delete();

        return redirect()->route('list.users')->with('status', 'User deleted.');
    }

    private function isLastAdministrator(User $user): bool
    {
        $holdsAdmin = UserLevelAssignment::query()
            ->where('user_id', $user->getKey())
            ->where('user_level_id', UserLevel::ADMIN_ID)
            ->exists();

        if (! $holdsAdmin) {
            return false;
        }

        return UserLevelAssignment::query()
            ->where('user_level_id', UserLevel::ADMIN_ID)
            ->distinct()
            ->count('user_id') === 1;
    }
}
