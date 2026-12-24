<?php

namespace App\Services\Settings;

use App\Models\User;
use App\Models\UserPreference;
use App\Services\Audit\AuditLogger;
use App\Services\Theme\ThemePolicyService;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Persists per-user preferences as a JSON document after allow-list validation.
 *
 * Policy locks and clamps are applied before saving; every write is audited
 * with the actor, changed key snapshot, and request IP.
 */
class PreferenceService
{
    public function __construct(
        private readonly ThemePolicyService $policies,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        return UserPreference::defaults();
    }

    /**
     * Whether the user has a stored preference row with at least one saved value.
     */
    public function hasStored(User $user): bool
    {
        $row = $user->relationLoaded('preference')
            ? $user->preference
            : $user->preference()->first();

        return $row !== null && is_array($row->data) && $row->data !== [];
    }

    /**
     * Stored values merged over defaults without policy enforcement.
     *
     * @return array<string, mixed>
     */
    public function raw(User $user): array
    {
        $row = $user->relationLoaded('preference')
            ? $user->preference
            : $user->preference()->first();

        $stored = $row !== null && is_array($row->data) ? $row->data : [];

        return array_replace_recursive($this->defaults(), $this->filterKnown($stored));
    }

    /**
     * Effective preferences for the user after policy enforcement.
     *
     * @return array<string, mixed>
     */
    public function get(User $user): array
    {
        return $this->policies->effectivePreferences($user);
    }

    /**
     * Validate and persist a partial preference update.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function set(User $user, array $input): array
    {
        $validated = PreferenceRules::validate($input);
        $current = $this->raw($user);
        $merged = array_replace_recursive($current, $validated);

        // Normalize booleans/numbers that arrived as strings.
        foreach (['sidebar_collapsed', 'reduce_motion', 'high_contrast'] as $booleanKey) {
            if (array_key_exists($booleanKey, $validated)) {
                $merged[$booleanKey] = filter_var($validated[$booleanKey], FILTER_VALIDATE_BOOLEAN);
            }
        }

        if (array_key_exists('text_sizes', $validated) && is_array($merged['text_sizes'] ?? null)) {
            $merged['text_sizes'] = array_map(
                static fn (mixed $value): int => (int) $value,
                $merged['text_sizes'],
            );
        }

        if (array_key_exists('table_per_page', $validated)) {
            $merged['table_per_page'] = (int) $merged['table_per_page'];
        }

        // Table column selections are complete lists per table; replace them
        // instead of recursively merging indices so unchecked columns clear.
        if (isset($validated['table_columns']) && is_array($validated['table_columns'])) {
            $existingColumns = is_array($current['table_columns'] ?? null) ? $current['table_columns'] : [];
            $merged['table_columns'] = $existingColumns;

            foreach ($validated['table_columns'] as $tableKey => $columns) {
                $merged['table_columns'][$tableKey] = array_values(
                    array_unique(array_map('strval', (array) $columns))
                );
            }
        }

        $final = $this->filterKnown($merged);
        $enforced = $this->policies->sanitizeForUser($user, $final);
        $old = $this->filterKnown($this->raw($user));
        $ip = app()->bound('request') ? request()->ip() : null;

        $row = DB::transaction(function () use ($user, $enforced, $old, $ip): UserPreference {
            $row = UserPreference::query()->updateOrCreate(
                ['user_id' => $user->getKey()],
                ['data' => $enforced],
            );

            if (json_encode($old) !== json_encode($enforced)) {
                $this->auditLogger->log(
                    $user,
                    $row,
                    'settings.changed',
                    ['key' => 'user.preferences', 'old' => $old, 'ip' => $ip],
                    ['key' => 'user.preferences', 'new' => $enforced, 'ip' => $ip],
                    'User preferences changed',
                );
            }

            return $row;
        });

        $user->setRelation('preference', $row);

        return $this->policies->effectivePreferences($user);
    }

    /**
     * Keep only known preference keys so stale/crafted data is never persisted.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function filterKnown(array $data): array
    {
        return Arr::only($data, PreferenceRules::keys());
    }
}
