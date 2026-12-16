<?php

namespace App\Services\Authorization;

use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelPermission;
use Illuminate\Support\Collection;

class PermissionResolver
{
    /**
     * Build the permission lookup key, e.g. "{UAC}users".
     */
    public function tableKey(string $table): string
    {
        if (str_starts_with($table, '{')) {
            return $table;
        }

        return '{'.(string) config('uac.system_code', 'UAC').'}'.$table;
    }

    public function forTable(User $user, string $table): EffectivePermission
    {
        $levelIds = $this->levelIds($user);

        if ($levelIds->contains(UserLevel::ADMIN_ID)) {
            return EffectivePermission::admin();
        }

        if ($levelIds->isEmpty()) {
            return EffectivePermission::fromMasks(0, 0);
        }

        $permissions = UserLevelPermission::query()
            ->whereIn('user_level_id', $levelIds)
            ->where('table_name', $this->tableKey($table))
            ->pluck('permission');

        return $this->combine($permissions);
    }

    public function allows(User $user, string $table, Allow $allow): bool
    {
        return $this->forTable($user, $table)->allows($allow);
    }

    public function holdsAdminLevel(User $user): bool
    {
        return $this->levelIds($user)->contains(UserLevel::ADMIN_ID);
    }

    /**
     * The ADMIN bit makes a user an administrator for the table it was granted on.
     * Level -1 is the only global bypass.
     */
    public function isAdmin(User $user, string $table): bool
    {
        return $this->holdsAdminLevel($user) || $this->forTable($user, $table)->canAdmin();
    }

    /**
     * @param  iterable<int>  $permissions
     */
    public function combine(iterable $permissions): EffectivePermission
    {
        $allow = 0;
        $deny = 0;

        foreach ($permissions as $raw) {
            $value = (int) $raw;
            $mask = $value & Allow::ALL->value;

            if (($value & Allow::DENY->value) !== 0) {
                $deny |= $mask;
            } else {
                $allow |= $mask;
            }
        }

        return EffectivePermission::fromMasks($allow, $deny);
    }

    /**
     * @return Collection<int, int>
     */
    private function levelIds(User $user): Collection
    {
        return $user->levelAssignments()
            ->pluck('user_level_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values();
    }
}
