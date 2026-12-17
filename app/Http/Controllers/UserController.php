<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserRole;
use App\Services\Authorization\AccessService;
use App\Services\Notifications\AccountSecurityNotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Rows per page offered by the users directory.
     *
     * @var array<int, int>
     */
    private const PER_PAGE_OPTIONS = [20, 40, 60];

    /**
     * Columns the directory can sort by. Levels are excluded.
     *
     * @var array<int, string>
     */
    private const SORT_COLUMNS = ['name', 'email', 'role'];

    public function __construct(
        private readonly AccessService $access,
        private readonly AccountSecurityNotificationService $notifications,
    ) {}

    public function index(Request $request): View
    {
        $requestedSearch = $request->query('search');
        $search = is_string($requestedSearch) ? $requestedSearch : null;

        $requestedSort = $request->query('sort');
        $sort = in_array($requestedSort, self::SORT_COLUMNS, true)
            ? $requestedSort
            : null;

        $requestedDirection = $request->query('direction');
        $direction = in_array($requestedDirection, ['asc', 'desc'], true)
            ? $requestedDirection
            : null;

        $requestedPerPage = (int) $request->query('per_page', self::PER_PAGE_OPTIONS[0]);
        $perPage = in_array($requestedPerPage, self::PER_PAGE_OPTIONS, true)
            ? $requestedPerPage
            : self::PER_PAGE_OPTIONS[0];

        $levelOptions = UserLevel::query()
            ->orderBy('level_name')
            ->get();

        $requestedLevel = $request->query('level');
        $level = null;

        if (is_string($requestedLevel) && $requestedLevel !== '') {
            $levelOption = $levelOptions->first(
                static fn (UserLevel $option): bool => (string) $option->user_level_id === $requestedLevel
            );

            $level = $levelOption?->user_level_id;
        }

        $roleOptions = UserRole::query()
            ->orderBy('role_name')
            ->get();

        $requestedRole = $request->query('role');
        $role = null;

        if (is_string($requestedRole) && $requestedRole !== '') {
            $roleOption = $roleOptions->first(
                static fn (UserRole $option): bool => (string) $option->role_id === $requestedRole
            );

            $role = $roleOption?->role_id;
        }

        $usersQuery = User::query()
            ->with(['levels', 'roleAssignment.role']);

        if ($sort === 'role' && $direction !== null) {
            $roleName = UserRole::query()
                ->select('user_roles.role_name')
                ->join('user_role_assignments', 'user_role_assignments.role_id', '=', 'user_roles.role_id')
                ->whereColumn('user_role_assignments.user_id', 'users.id')
                ->limit(1);

            $usersQuery->orderBy($roleName, $direction)->orderBy('users.id');
        } elseif (($sort === 'name' || $sort === 'email') && $direction !== null) {
            $usersQuery->orderBy('users.'.$sort, $direction)->orderBy('users.id');
        } else {
            $usersQuery->orderBy('users.name')->orderBy('users.id');
        }

        $users = $usersQuery
            ->when($search !== null && $search !== '', function (Builder $query) use ($search): void {
                $term = '%'.mb_strtolower($search).'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query
                        ->whereRaw('LOWER(users.name) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(users.email) LIKE ?', [$term]);
                });
            })
            ->when(
                $level !== null,
                fn (Builder $query) => $query->whereHas(
                    'levels',
                    fn (Builder $levelsQuery) => $levelsQuery->where('user_levels.user_level_id', $level)
                )
            )
            ->when(
                $role !== null,
                fn (Builder $query) => $query->whereHas(
                    'roleAssignment',
                    fn (Builder $roleQuery) => $roleQuery->where('user_role_assignments.role_id', $role)
                )
            )
            ->paginate($perPage)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'search' => $search,
            'level' => $level,
            'levelOptions' => $levelOptions,
            'role' => $role,
            'roleOptions' => $roleOptions,
            'sort' => $sort,
            'direction' => $direction,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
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

        $passwordChanged = array_key_exists('password', $data);
        $user->update($data);

        if ($passwordChanged) {
            $this->notifications->sendPasswordChanged($user);
        }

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
