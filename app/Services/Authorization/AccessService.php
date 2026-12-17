<?php

namespace App\Services\Authorization;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserRole;
use App\Models\UserRoleAssignment;
use App\Services\Notifications\AccountSecurityNotificationService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccessService
{
    public function __construct(
        private readonly ForceLogout $forceLogout,
        private readonly AccountSecurityNotificationService $notifications,
    ) {}

    /**
     * Replace a user's hand-ticked levels, detach any role preset, audit, and revoke sessions on change.
     *
     * @param  array<int|string>  $levelIds
     */
    public function saveUserAccess(User $actor, User $target, array $levelIds): void
    {
        $ids = $this->normalizedLevelIds($levelIds);
        $levels = $this->resolveLevels($ids);
        $oldIds = $this->assignmentLevelIds($target);

        DB::transaction(function () use ($actor, $target, $ids, $levels, $oldIds): void {
            UserLevelAssignment::query()->where('user_id', $target->getKey())->delete();
            UserRoleAssignment::query()->where('user_id', $target->getKey())->delete();

            foreach ($ids as $id) {
                UserLevelAssignment::query()->create([
                    'system_id' => $levels[$id]->system_id,
                    'user_id' => $target->getKey(),
                    'user_level_id' => $id,
                    'assigned_by' => $actor->getKey(),
                ]);
            }

            $this->audit(
                $actor,
                'access.user_levels',
                'User Levels',
                $target,
                ['levels' => $oldIds, 'names' => $this->levelNames($oldIds)],
                ['levels' => $ids, 'names' => $this->levelNames($ids)],
            );
        });

        if ($oldIds !== $ids) {
            $this->forceLogout->force($target);
            $this->notifications->sendAccessChanged(
                $target,
                $this->levelNames($oldIds),
                $this->levelNames($ids),
            );
        }
    }

    /**
     * Save a role's levels and propagate them to every user currently assigned to the role.
     *
     * @param  array<int|string>  $levelIds
     */
    public function saveRoleAccess(User $actor, UserRole $role, array $levelIds): void
    {
        $ids = $this->normalizedLevelIds($levelIds);
        $levels = $this->resolveLevels($ids);
        $oldIds = $this->roleLevelIds($role);

        $assignedUsers = User::query()
            ->whereIn('id', UserRoleAssignment::query()->where('role_id', $role->role_id)->select('user_id'))
            ->orderBy('id')
            ->get();

        $oldByUser = [];

        foreach ($assignedUsers as $user) {
            $oldByUser[$user->id] = $this->assignmentLevelIds($user);
        }

        DB::transaction(function () use ($actor, $role, $ids, $levels, $oldIds, $assignedUsers): void {
            $role->levels()->sync($ids);

            foreach ($assignedUsers as $user) {
                $this->replaceUserAssignments($actor, $user, $ids, $levels, $role->role_id);
            }

            $this->audit(
                $actor,
                'access.role_levels',
                'User Levels',
                $role,
                ['levels' => $oldIds, 'names' => $this->levelNames($oldIds)],
                ['levels' => $ids, 'names' => $this->levelNames($ids)],
            );

            $this->audit(
                $actor,
                'access.role_applied_to_users',
                'Applied To Users',
                $role,
                [],
                ['users' => $assignedUsers->pluck('name')->values()->all()],
            );
        });

        $newNames = $this->levelNames($ids);

        foreach ($assignedUsers as $user) {
            if ($oldByUser[$user->id] !== $ids) {
                $this->forceLogout->force($user);
                $this->notifications->sendAccessChanged(
                    $user,
                    $this->levelNames($oldByUser[$user->id]),
                    $newNames,
                    $role->role_name,
                );
            }
        }
    }

    /**
     * Apply a role preset to one user. Returns true when the effective level set changed.
     */
    public function applyRolePreset(User $actor, User $target, UserRole $role): bool
    {
        $ids = $this->normalizedLevelIds($this->roleLevelIds($role));
        $levels = $this->resolveLevels($ids);
        $oldIds = $this->assignmentLevelIds($target);

        DB::transaction(function () use ($actor, $target, $role, $ids, $levels, $oldIds): void {
            $this->replaceUserAssignments($actor, $target, $ids, $levels, $role->role_id);

            $this->audit(
                $actor,
                'access.role_applied',
                'Role Applied',
                $target,
                ['levels' => $oldIds, 'names' => $this->levelNames($oldIds)],
                [
                    'levels' => $ids,
                    'names' => $this->levelNames($ids),
                    'role_id' => $role->role_id,
                    'role_name' => $role->role_name,
                ],
            );
        });

        $changed = $oldIds !== $ids;

        if ($changed) {
            $this->forceLogout->force($target);
            $this->notifications->sendAccessChanged(
                $target,
                $this->levelNames($oldIds),
                $this->levelNames($ids),
                $role->role_name,
            );
        }

        return $changed;
    }

    /**
     * Canonical order: -1 first, then descending.
     *
     * @param  array<int|string>  $levelIds
     * @return array<int>
     */
    public function sortLevelIds(array $levelIds): array
    {
        $ids = array_values(array_unique(array_map(
            static fn (mixed $id): int => (int) $id,
            $levelIds,
        )));

        usort($ids, static function (int $left, int $right): int {
            if ($left === $right) {
                return 0;
            }

            if ($left === UserLevel::ADMIN_ID) {
                return -1;
            }

            if ($right === UserLevel::ADMIN_ID) {
                return 1;
            }

            return $right <=> $left;
        });

        return $ids;
    }

    /**
     * @param  array<int|string>  $levelIds
     * @return array<int>
     */
    private function normalizedLevelIds(array $levelIds): array
    {
        $ids = array_map(static fn (mixed $id): int => (int) $id, $levelIds);
        $ids[] = UserLevel::DEFAULT_ID;

        return $this->sortLevelIds($ids);
    }

    /**
     * @param  array<int>  $ids
     * @return Collection<int, UserLevel>
     */
    private function resolveLevels(array $ids): Collection
    {
        $levels = UserLevel::query()
            ->whereIn('user_level_id', $ids)
            ->get()
            ->keyBy('user_level_id');

        $missing = array_values(array_diff(
            $ids,
            $levels->keys()->map(static fn (mixed $id): int => (int) $id)->all(),
        ));

        if ($missing !== []) {
            throw ValidationException::withMessages([
                'level_ids' => 'Unknown user level IDs: '.implode(', ', $missing).'. Choose levels that exist.',
            ]);
        }

        foreach ($ids as $id) {
            if ($levels[$id]->system_id === null) {
                throw ValidationException::withMessages([
                    'level_ids' => "User level {$id} is not attached to a system. Attach it before assigning it.",
                ]);
            }
        }

        return $levels;
    }

    /**
     * @return array<int>
     */
    private function assignmentLevelIds(User $user): array
    {
        return $this->sortLevelIds(
            UserLevelAssignment::query()
                ->where('user_id', $user->getKey())
                ->pluck('user_level_id')
                ->all(),
        );
    }

    /**
     * @return array<int>
     */
    private function roleLevelIds(UserRole $role): array
    {
        return $this->sortLevelIds(
            $role->levels()->pluck('user_levels.user_level_id')->all(),
        );
    }

    /**
     * @param  array<int>  $ids
     * @param  Collection<int, UserLevel>  $levels
     */
    private function replaceUserAssignments(User $actor, User $user, array $ids, Collection $levels, int $roleId): void
    {
        UserLevelAssignment::query()->where('user_id', $user->getKey())->delete();

        foreach ($ids as $id) {
            UserLevelAssignment::query()->create([
                'system_id' => $levels[$id]->system_id,
                'user_id' => $user->getKey(),
                'user_level_id' => $id,
                'assigned_by' => $actor->getKey(),
            ]);
        }

        UserRoleAssignment::query()->updateOrCreate(
            ['user_id' => $user->getKey()],
            ['role_id' => $roleId],
        );
    }

    /**
     * @param  array<int>  $ids
     * @return array<int, string>
     */
    private function levelNames(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $names = UserLevel::query()
            ->whereIn('user_level_id', $ids)
            ->pluck('level_name', 'user_level_id');

        return array_map(
            static fn (int $id): string => (string) ($names[$id] ?? $id),
            $ids,
        );
    }

    /**
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    private function audit(
        User $actor,
        string $action,
        string $description,
        Model $subject,
        array $oldValues,
        array $newValues,
    ): void {
        AuditLog::query()->create([
            'user_id' => $actor->getKey(),
            'action' => $action,
            'subject_type' => $subject::class,
            'subject_id' => $subject->getKey(),
            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $newValues,
        ]);
    }
}
