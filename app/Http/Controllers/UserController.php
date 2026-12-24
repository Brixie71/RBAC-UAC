<?php

namespace App\Http\Controllers;

use App\Actions\IssueUserInvitationAction;
use App\Models\User;
use App\Models\UserEmailAddress;
use App\Models\UserInvitation;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserRole;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\InvitationRateLimitException;
use App\Services\Authorization\AccessService;
use App\Services\Notifications\AccountSecurityNotificationService;
use App\Services\Notifications\AdminAccountActivityNotificationService;
use App\Services\Notifications\InvitationDeliveryService;
use App\Services\Settings\EmailVerificationGate;
use App\Services\Theme\LayoutService;
use App\Services\Users\UserLifecycleAuthorizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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
        private readonly EmailVerificationGate $gate,
        private readonly IssueUserInvitationAction $issueInvitationAction,
        private readonly InvitationDeliveryService $delivery,
        private readonly UserLifecycleAuthorizer $authorizer,
        private readonly AuditLogger $auditLogger,
        private readonly AdminAccountActivityNotificationService $activityNotifications,
        private readonly LayoutService $layout,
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

        $requestedPerPage = $request->query('per_page');
        $fallbackPerPage = $this->layout->tablePerPage($request->user());
        $candidatePerPage = $requestedPerPage !== null
            ? (int) $requestedPerPage
            : $fallbackPerPage;
        $perPage = in_array($candidatePerPage, self::PER_PAGE_OPTIONS, true)
            ? $candidatePerPage
            : $fallbackPerPage;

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
            ->with([
                'levels',
                'roleAssignment.role',
                'invitations' => fn ($query) => $query->latest('id'),
                'emailAddresses',
            ]);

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
            'emailVerificationEnabled' => $this->gate->isEnabled(),
        ]);
    }

    public function create(): View
    {
        return view('users.create', [
            'emailVerificationEnabled' => $this->gate->isEnabled(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($this->gate->isEnabled()) {
            return $this->storeInvitation($request);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $actor = $request->user();

        $user = DB::transaction(function () use ($data, $actor): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            $verifiedAt = now();

            $user->forceFill([
                'account_status' => 'active',
                'email_verified_at' => $verifiedAt,
                'added_by' => $actor->getKey(),
            ])->save();

            $user->emailAddresses()->create([
                'email' => $user->email,
                'status' => UserEmailAddress::STATUS_CURRENT,
                'verified_at' => $verifiedAt,
            ]);

            return $user;
        });

        $this->access->saveUserAccess($request->user(), $user, [UserLevel::DEFAULT_ID]);

        $this->activityNotifications->userAdded($user);

        return redirect()->route('list.users')->with('status', 'User created.');
    }

    public function edit(User $user): View
    {
        $user->load([
            'levels',
            'roleAssignment.role',
            'invitations' => fn ($query) => $query->latest('id'),
            'emailAddresses',
        ]);

        return view('users.edit', [
            'user' => $user,
            'emailVerificationEnabled' => $this->gate->isEnabled(),
            'pendingEmailChange' => UserEmailAddress::query()
                ->where('user_id', $user->getKey())
                ->where('status', UserEmailAddress::STATUS_PENDING)
                ->first(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        if ($this->gate->isEnabled()) {
            return $this->updateProfile($request, $user);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if (($data['password'] ?? null) === null) {
            unset($data['password']);
        }

        $passwordChanged = array_key_exists('password', $data);
        $oldEmail = $user->email;
        $emailChanged = array_key_exists('email', $data) && strcasecmp($data['email'], $oldEmail) !== 0;

        DB::transaction(function () use ($user, $data, $passwordChanged, $emailChanged, $oldEmail): void {
            $user->update(array_intersect_key($data, array_flip(['name', 'email', 'password'])));

            if ($passwordChanged) {
                $user->forceFill(['password_reset_required' => false])->save();
            }

            if ($emailChanged) {
                $verifiedAt = now();

                $user->forceFill(['email_verified_at' => $verifiedAt])->save();

                $user->emailAddresses()
                    ->where('status', UserEmailAddress::STATUS_CURRENT)
                    ->where('email', $oldEmail)
                    ->update(['status' => UserEmailAddress::STATUS_PREVIOUS]);

                $user->emailAddresses()->updateOrCreate(
                    ['user_id' => $user->getKey(), 'email' => $user->email],
                    ['status' => UserEmailAddress::STATUS_CURRENT, 'verified_at' => $verifiedAt],
                );
            }
        });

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

    private function storeInvitation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'method' => [
                'required',
                Rule::in([
                    UserInvitation::METHOD_INVITATION_LINK,
                    UserInvitation::METHOD_DIRECT_ACCOUNT_SETUP,
                ]),
            ],
            'acceptance_flow' => [
                'nullable',
                Rule::in([
                    UserInvitation::ACCEPTANCE_FLOW_PASSWORD_SETUP_ONLY,
                    UserInvitation::ACCEPTANCE_FLOW_REVIEW_THEN_PASSWORD,
                ]),
            ],
        ]);

        $method = $validated['method'];
        $acceptanceFlow = $validated['acceptance_flow']
            ?? UserInvitation::ACCEPTANCE_FLOW_PASSWORD_SETUP_ONLY;

        try {
            $issued = $this->issueInvitationAction->execute(
                $request->user(),
                $validated['email'],
                $method,
                $acceptanceFlow,
                $validated['name'] ?? null,
                $request->ip(),
            );
        } catch (InvitationRateLimitException $exception) {
            throw ValidationException::withMessages([
                'email' => $exception->getMessage(),
            ]);
        }

        $invitedUser = $issued['invitation']->user;

        if ($invitedUser !== null && $invitedUser->levelAssignments()->doesntExist()) {
            $this->access->saveUserAccess($request->user(), $invitedUser, [UserLevel::DEFAULT_ID]);
        }

        if ($method === UserInvitation::METHOD_DIRECT_ACCOUNT_SETUP) {
            $this->delivery->sendDirectAccountSetupLink($issued['linkRequest'], $issued['token']);
        } else {
            $this->delivery->sendInvitationLink(
                $issued['linkRequest'],
                $issued['token'],
                $issued['recoveryCode'],
            );
        }

        $email = strtolower(trim($validated['email']));

        return redirect()
            ->route('list.users')
            ->with('status', "Account offer issued. The credentials were emailed to {$email}.");
    }

    private function updateProfile(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();

        if ($actor->is($user)) {
            abort(403, 'Use your profile page to edit your own details.');
        }

        $this->authorizer->assertCanUpdateProfile($actor, $user);

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
        ]);

        $name = $validated['name'] ?? null;

        if (is_string($name)) {
            $name = trim($name);
            $name = $name === '' ? null : $name;
        }

        DB::transaction(function () use ($actor, $user, $name): void {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $oldName = $lockedUser->name;

            if ($oldName === $name) {
                return;
            }

            $lockedUser->forceFill(['name' => $name])->save();

            $this->auditLogger->log(
                $actor,
                $lockedUser,
                'user.profile_updated',
                ['name' => $oldName],
                ['name' => $name],
            );
        });

        return redirect()->route('edit.users', $user)->with('status', 'User updated.');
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
