<?php

namespace App\Http\Controllers;

use App\Models\UserLevel;
use App\Models\UserRole;
use App\Services\Authorization\AccessMatrix;
use App\Services\Authorization\AccessService;
use App\Services\Theme\LayoutService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoleAccessController extends Controller
{
    /**
     * Rows per page offered by the roles directory.
     *
     * @var array<int, int>
     */
    private const PER_PAGE_OPTIONS = [20, 40, 60];

    public function __construct(
        private readonly AccessService $access,
        private readonly AccessMatrix $matrix,
        private readonly LayoutService $layout,
    ) {}

    public function index(Request $request): View
    {
        $requestedSearch = $request->query('search');
        $search = is_string($requestedSearch) ? trim($requestedSearch) : '';

        $requestedPerPage = $request->query('per_page');
        $fallbackPerPage = $this->layout->tablePerPage($request->user());
        $candidatePerPage = $requestedPerPage !== null
            ? (int) $requestedPerPage
            : $fallbackPerPage;
        $perPage = in_array($candidatePerPage, self::PER_PAGE_OPTIONS, true)
            ? $candidatePerPage
            : $fallbackPerPage;

        $roles = UserRole::query()
            ->with('levels')
            ->withCount('assignments')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.mb_strtolower($search).'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query
                        ->whereRaw('LOWER(role_name) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(role_description) LIKE ?', [$term]);
                });
            })
            ->orderBy('role_name')
            ->orderBy('role_id')
            ->paginate($perPage)
            ->withQueryString();

        return view('access.roles.index', [
            'roles' => $roles,
            'search' => $search,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
        ]);
    }

    public function create(): View
    {
        return view('access.roles.create');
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
