<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserRole;
use App\Services\Authorization\AccessMatrix;
use App\Services\Authorization\AccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserAccessController extends Controller
{
    public function __construct(
        private readonly AccessService $access,
        private readonly AccessMatrix $matrix,
    ) {}

    public function index(): View
    {
        $users = User::query()
            ->with(['levels', 'roleAssignment.role'])
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(20);

        return view('access.users.index', [
            'users' => $users,
        ]);
    }

    public function edit(User $user): View
    {
        $user->load(['levels', 'roleAssignment.role']);

        return view('access.users.edit', [
            'user' => $user,
            'matrix' => $this->matrix->build($user->levels->pluck('user_level_id')->all()),
            'roles' => UserRole::query()->orderBy('role_name')->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'level_ids' => ['nullable', 'array'],
            'level_ids.*' => ['integer'],
        ]);

        $this->access->saveUserAccess(
            $request->user(),
            $user,
            $data['level_ids'] ?? [],
        );

        return redirect()->route('edit.UserAccess.php', $user)->with('status', 'User access saved.');
    }

    public function applyRole(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role_id' => ['required', 'integer', 'exists:user_roles,role_id'],
        ]);

        $role = UserRole::query()->findOrFail($data['role_id']);
        $changed = $this->access->applyRolePreset($request->user(), $user, $role);

        $message = $changed
            ? "Role \"{$role->role_name}\" applied."
            : "Role \"{$role->role_name}\" applied; the user's levels were already identical.";

        return redirect()->route('edit.UserAccess.php', $user)->with('status', $message);
    }
}
