<?php

namespace App\Http\Controllers;

use App\Models\UserLevel;
use App\Models\UserRole;
use App\Services\Authorization\AccessMatrix;
use App\Services\Authorization\AccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoleAccessController extends Controller
{
    public function __construct(
        private readonly AccessService $access,
        private readonly AccessMatrix $matrix,
    ) {}

    public function index(): View
    {
        $roles = UserRole::query()
            ->with('levels')
            ->withCount('assignments')
            ->orderBy('role_name')
            ->get();

        return view('access.roles.index', [
            'roles' => $roles,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'role_name' => ['required', 'string', 'max:100'],
            'role_description' => ['nullable', 'string'],
        ]);

        $role = UserRole::query()->create($data);

        if (UserLevel::query()->whereKey(UserLevel::DEFAULT_ID)->exists()) {
            $role->levels()->sync([UserLevel::DEFAULT_ID]);
        }

        return redirect()->route('edit.RoleAccess.php', $role)->with('status', 'Role created.');
    }

    public function edit(UserRole $role): View
    {
        $role->load('levels');

        return view('access.roles.edit', [
            'role' => $role,
            'matrix' => $this->matrix->build($role->levels->pluck('user_level_id')->all()),
        ]);
    }

    public function update(Request $request, UserRole $role): RedirectResponse
    {
        $data = $request->validate([
            'role_name' => ['required', 'string', 'max:100'],
            'role_description' => ['nullable', 'string'],
        ]);

        $role->update($data);

        return redirect()->route('edit.RoleAccess.php', $role)->with('status', 'Role updated.');
    }

    public function destroy(UserRole $role): RedirectResponse
    {
        $role->delete();

        return redirect()->route('list.RoleAccess.php')->with('status', 'Role deleted.');
    }

    public function saveAccess(Request $request, UserRole $role): RedirectResponse
    {
        $data = $request->validate([
            'level_ids' => ['nullable', 'array'],
            'level_ids.*' => ['integer'],
        ]);

        $this->access->saveRoleAccess($request->user(), $role, $data['level_ids'] ?? []);

        return redirect()->route('edit.RoleAccess.php', $role)
            ->with('status', 'Role access saved and propagated to assigned users.');
    }
}
