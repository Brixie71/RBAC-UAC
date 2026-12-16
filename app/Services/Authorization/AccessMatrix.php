<?php

namespace App\Services\Authorization;

use App\Models\System;
use App\Models\UserLevel;
use App\Models\UserLevelModule;
use Illuminate\Support\Collection;

class AccessMatrix
{
    /**
     * Build systems -> modules -> levels rows with selection flags for the access matrix UI.
     *
     * @param  array<int|string>  $selectedLevelIds
     * @return array<int, array{
     *     system: System,
     *     groups: array<int, array{module: UserLevelModule|null, levels: array<int, array{model: UserLevel, selected: bool}>}>
     * }>
     */
    public function build(array $selectedLevelIds): array
    {
        $selected = array_map(static fn (mixed $id): int => (int) $id, $selectedLevelIds);

        return System::query()
            ->with([
                'modules',
                'levels' => fn ($query) => $query
                    ->orderBy('user_level_id')
                    ->orderBy('level_name'),
            ])
            ->orderBy('system_code')
            ->get()
            ->map(function (System $system) use ($selected): array {
                $groups = $system->levels
                    ->groupBy(static fn (UserLevel $level): int => (int) ($level->module_id ?? 0))
                    ->map(function (Collection $levels, int $moduleId) use ($system, $selected): array {
                        $module = $moduleId === 0
                            ? null
                            : $system->modules->firstWhere('module_id', $moduleId);

                        return [
                            'module' => $module,
                            'levels' => $levels
                                ->map(static fn (UserLevel $level): array => [
                                    'model' => $level,
                                    'selected' => in_array((int) $level->user_level_id, $selected, true),
                                ])
                                ->values()
                                ->all(),
                        ];
                    })
                    ->sortByDesc(static fn (array $group): int => $group['module']?->display_order ?? -1)
                    ->values()
                    ->all();

                return [
                    'system' => $system,
                    'groups' => $groups,
                ];
            })
            ->all();
    }
}
