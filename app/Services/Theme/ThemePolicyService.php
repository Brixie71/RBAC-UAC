<?php

namespace App\Services\Theme;

use App\Models\RoleThemePolicy;
use App\Models\User;
use App\Models\UserPreference;
use App\Models\UserRole;
use App\Services\Audit\AuditLogger;
use App\Services\Settings\AppSettings;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Resolves effective theme preferences by layering global defaults, the
 * signed-in user's role policy, and their own stored preferences.
 *
 * Policy locks are enforced here on every read and before every write, so the
 * server-rendered <html> attributes, JSON API, and public storefront all see
 * the same clamped values.
 */
class ThemePolicyService
{
    public function __construct(
        private readonly AppSettings $settings,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Effective preferences for a user (or guest defaults when null).
     *
     * @return array<string, mixed>
     */
    public function effectivePreferences(?User $user): array
    {
        return $this->contextFor($user)['preferences'];
    }

    /**
     * Effective preferences plus the policy metadata the theme card needs.
     *
     * @param  array<string, mixed>|null  $preferenceOverride
     * @return array{
     *     preferences: array<string, mixed>,
     *     customization_allowed: bool,
     *     forced_theme: string|null,
     *     allowed_themes: array<int, string>,
     *     allowed_accents: array<int, string>,
     *     accent_labels: array<string, string>,
     *     font_size_min: int,
     *     font_size_max: int,
     *     brand_enabled: bool,
     *     brand_color: string|null,
     *     role_id: int|null
     * }
     */
    public function contextFor(?User $user, ?array $preferenceOverride = null): array
    {
        $defaults = (array) config('theme.preferences.defaults', []);
        $accentConfig = (array) config('theme.accents', []);
        $brandKey = (string) config('theme.brand_accent', 'brand');
        $brandColor = $this->validHex($this->settings->get('brand.custom_color'));
        $availableAccents = array_keys($accentConfig);

        if ($brandColor !== null) {
            $availableAccents[] = $brandKey;
        }

        $availableThemes = (array) config('theme.themes', ['light', 'dark', 'system']);
        $global = $this->globalPolicy($availableAccents);
        $role = $user !== null ? $this->rolePolicy($user) : null;

        $allowCustomization = $role?->allow_customization ?? $global['allow_customization'];
        $forcedTheme = $role?->forced_theme !== null
            ? $this->validTheme($role->forced_theme)
            : $global['forced_theme'];

        $allowedAccents = $availableAccents;

        if ($global['allowed_accents'] !== null) {
            $allowedAccents = array_values(array_intersect($allowedAccents, $global['allowed_accents']));
        }

        if ($role !== null && is_array($role->allowed_accents) && $role->allowed_accents !== []) {
            $allowedAccents = array_values(array_intersect($allowedAccents, $role->allowed_accents));
        }

        if ($allowedAccents === []) {
            $allowedAccents = $availableAccents;
        }

        $fontMin = $role?->font_size_min ?? $global['font_size_min'];
        $fontMax = $role?->font_size_max ?? $global['font_size_max'];
        $fontMin = max(80, min(150, (int) $fontMin));
        $fontMax = max(80, min(150, (int) $fontMax));

        if ($fontMin > $fontMax) {
            [$fontMin, $fontMax] = [$fontMax, $fontMin];
        }

        $roleId = $user?->roleAssignment?->role_id !== null ? (int) $user->roleAssignment->role_id : null;
        $defaultTheme = $role?->default_theme !== null
            ? $this->validTheme($role->default_theme)
            : null;

        if ($defaultTheme === null && $roleId !== null) {
            $perRole = $global['default_theme_per_role'];
            $candidate = $perRole[$roleId] ?? $perRole[(string) $roleId] ?? null;
            $defaultTheme = $this->validTheme($candidate);
        }

        $stored = $preferenceOverride ?? $this->storedPreferences($user);
        $stored = Arr::only($stored, array_keys($defaults));

        $prefs = $defaults;

        if ($defaultTheme !== null) {
            $prefs['theme'] = $defaultTheme;
        }

        $brandDefault = $this->settings->get('brand.default_accent');

        if (is_string($brandDefault) && in_array($brandDefault, $availableAccents, true)) {
            $prefs['accent'] = $brandDefault;
        }

        $prefs = array_replace_recursive($prefs, $stored);
        $prefs = $this->normalizeValueTypes($prefs);

        // Accent must exist and be permitted.
        if (! in_array($prefs['accent'], $allowedAccents, true)) {
            $prefs['accent'] = $this->fallbackAccent($allowedAccents, $brandDefault, $brandKey);
        }

        if (! in_array($prefs['theme'], $availableThemes, true)) {
            $prefs['theme'] = $forcedTheme ?? $defaultTheme ?? 'system';
        }

        if ($forcedTheme !== null) {
            $prefs['theme'] = $forcedTheme;
        }

        $min = $fontMin;
        $max = $fontMax;
        $prefs['text_sizes'] = $this->clampTextSizes((array) ($prefs['text_sizes'] ?? []), $min, $max);

        if (! $allowCustomization) {
            $prefs['theme'] = $forcedTheme ?? $defaultTheme ?? 'system';
            $prefs['accent'] = $this->fallbackAccent($allowedAccents, $brandDefault, $brandKey);
            $prefs['density'] = 'comfortable';
            $prefs['font_family'] = 'sans';
            $prefs['text_sizes'] = $this->clampTextSizes([], $min, $max);
            $prefs['reduce_motion'] = false;
            $prefs['high_contrast'] = false;
        }

        $labels = [];

        foreach ($accentConfig as $key => $meta) {
            $labels[$key] = (string) ($meta['label'] ?? $key);
        }

        if ($brandColor !== null) {
            $labels[$brandKey] = 'Brand';
        }

        $allowedLabels = Arr::only($labels, $allowedAccents);

        return [
            'preferences' => $prefs,
            'customization_allowed' => (bool) $allowCustomization,
            'forced_theme' => $forcedTheme,
            'allowed_themes' => $forcedTheme !== null ? [$forcedTheme] : $availableThemes,
            'allowed_accents' => $allowedAccents,
            'accent_labels' => $allowedLabels,
            'font_size_min' => $min,
            'font_size_max' => $max,
            'brand_enabled' => $brandColor !== null,
            'brand_color' => $brandColor,
            'role_id' => $roleId,
        ];
    }

    /**
     * Enforce policy locks/clamps on a preference array before it is saved.
     *
     * @param  array<string, mixed>  $preferences
     * @return array<string, mixed>
     */
    public function sanitizeForUser(?User $user, array $preferences): array
    {
        return $this->contextFor($user, $preferences)['preferences'];
    }

    /**
     * Global policy values from app_settings.
     *
     * @param  array<int, string>|null  $availableAccents
     * @return array{
     *     allow_customization: bool,
     *     forced_theme: string|null,
     *     allowed_accents: array<int, string>|null,
     *     font_size_min: int,
     *     font_size_max: int,
     *     default_theme_per_role: array<int|string, string>
     * }
     */
    public function globalPolicy(?array $availableAccents = null): array
    {
        $availableAccents ??= array_keys((array) config('theme.accents', []));
        $forced = $this->validTheme($this->settings->get('policy.forced_theme'));
        $allowed = $this->settings->get('policy.allowed_accents');

        if (is_array($allowed)) {
            $allowed = array_values(array_intersect($availableAccents, $allowed));
        } else {
            $allowed = null;
        }

        $min = (int) $this->settings->get('policy.font_size_min', 80);
        $max = (int) $this->settings->get('policy.font_size_max', 150);
        $min = max(80, min(150, $min));
        $max = max(80, min(150, $max));

        if ($min > $max) {
            [$min, $max] = [$max, $min];
        }

        $perRole = $this->settings->get('policy.default_theme_per_role', []);
        $normalizedPerRole = [];

        if (is_array($perRole)) {
            foreach ($perRole as $roleId => $theme) {
                $valid = $this->validTheme($theme);

                if ($valid !== null) {
                    $normalizedPerRole[$roleId] = $valid;
                }
            }
        }

        return [
            'allow_customization' => $this->settings->boolean('policy.allow_customization', true),
            'forced_theme' => $forced,
            'allowed_accents' => $allowed,
            'font_size_min' => $min,
            'font_size_max' => $max,
            'default_theme_per_role' => $normalizedPerRole,
        ];
    }

    /**
     * Update the global policy settings, auditing changed keys.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function updateGlobalPolicy(array $input, User $actor, ?string $ip = null): array
    {
        $accentKeys = array_keys((array) config('theme.accents', []));
        $themes = (array) config('theme.themes', ['light', 'dark', 'system']);
        $roleIds = UserRole::query()->pluck('role_id')->map(static fn ($id): int => (int) $id)->all();

        $validated = Validator::make($input, [
            'allow_customization' => ['required', 'boolean'],
            'forced_theme' => ['nullable', 'string', Rule::in($themes)],
            'allowed_accents' => ['nullable', 'array'],
            'allowed_accents.*' => ['string', Rule::in($accentKeys)],
            'font_size_min' => ['required', 'integer', 'min:80', 'max:150'],
            'font_size_max' => ['required', 'integer', 'min:80', 'max:150'],
            'default_theme_per_role' => ['sometimes', 'array'],
            'default_theme_per_role.*' => ['nullable', 'string', Rule::in($themes)],
        ])->validate();

        if ((int) $validated['font_size_min'] > (int) $validated['font_size_max']) {
            throw ValidationException::withMessages([
                'font_size_max' => 'Maximum font size must be greater than or equal to the minimum font size.',
            ]);
        }

        $defaultThemes = [];

        foreach ((array) ($validated['default_theme_per_role'] ?? []) as $roleId => $theme) {
            if (! in_array((int) $roleId, $roleIds, true)) {
                throw ValidationException::withMessages([
                    'default_theme_per_role' => 'The selected role does not exist.',
                ]);
            }

            if ($theme !== null) {
                $defaultThemes[(string) $roleId] = (string) $theme;
            }
        }

        $allowedAccents = array_key_exists('allowed_accents', $validated) && is_array($validated['allowed_accents'])
            ? array_values(array_intersect($accentKeys, $validated['allowed_accents']))
            : null;

        if ($allowedAccents === []) {
            $allowedAccents = null;
        }

        $this->settings->putMany([
            'policy.allow_customization' => filter_var($validated['allow_customization'], FILTER_VALIDATE_BOOLEAN),
            'policy.forced_theme' => $validated['forced_theme'] ?? null,
            'policy.allowed_accents' => $allowedAccents,
            'policy.font_size_min' => (int) $validated['font_size_min'],
            'policy.font_size_max' => (int) $validated['font_size_max'],
            'policy.default_theme_per_role' => $defaultThemes,
        ], $actor, $ip);

        return $this->globalPolicy();
    }

    /**
     * Update one or more role policy rows, auditing every changed role.
     *
     * @param  array<int|string, array<string, mixed>>  $roles
     */
    public function updateRolePolicies(array $roles, User $actor, ?string $ip = null): void
    {
        $accentKeys = array_keys((array) config('theme.accents', []));
        $themes = (array) config('theme.themes', ['light', 'dark', 'system']);
        $existingRoleIds = UserRole::query()->pluck('role_id')->map(static fn ($id): int => (int) $id)->all();
        $menuKeys = array_keys((array) config('theme.menu_items', []));
        $widgetKeys = array_keys((array) config('theme.dashboard_widgets', []));
        $ipAddress = $ip ?? (app()->bound('request') ? request()->ip() : null);

        $normalized = [];

        foreach ($roles as $roleId => $fields) {
            $roleId = (int) $roleId;

            if (! in_array($roleId, $existingRoleIds, true)) {
                throw ValidationException::withMessages([
                    'roles' => 'One or more selected roles no longer exist.',
                ]);
            }

            $validated = Validator::make($fields, [
                'allow_customization' => ['nullable', 'boolean'],
                'forced_theme' => ['nullable', 'string', Rule::in($themes)],
                'allowed_accents' => ['nullable', 'array'],
                'allowed_accents.*' => ['string', Rule::in($accentKeys)],
                'font_size_min' => ['nullable', 'integer', 'min:80', 'max:150'],
                'font_size_max' => ['nullable', 'integer', 'min:80', 'max:150'],
                'default_theme' => ['nullable', 'string', Rule::in($themes)],
                'menu_items' => ['sometimes', 'array'],
                'menu_items.*' => ['array'],
                'menu_items.*.visible' => ['sometimes', 'boolean'],
                'menu_items.*.order' => ['sometimes', 'integer', 'min:0', 'max:999'],
                'dashboard_widgets' => ['sometimes', 'array'],
                'dashboard_widgets.*' => ['boolean'],
            ])->validate();

            if (
                isset($validated['font_size_min'], $validated['font_size_max'])
                && (int) $validated['font_size_min'] > (int) $validated['font_size_max']
            ) {
                throw ValidationException::withMessages([
                    'font_size_max' => 'Maximum font size must be greater than or equal to the minimum font size.',
                ]);
            }

            if (array_key_exists('allowed_accents', $validated)) {
                $validated['allowed_accents'] = is_array($validated['allowed_accents']) && $validated['allowed_accents'] !== []
                    ? array_values(array_intersect($accentKeys, $validated['allowed_accents']))
                    : null;
            }

            if (array_key_exists('menu_items', $validated) && is_array($validated['menu_items'])) {
                $menu = [];

                foreach ($validated['menu_items'] as $key => $value) {
                    if (! in_array($key, $menuKeys, true) || ! is_array($value)) {
                        continue;
                    }

                    $menu[$key] = [
                        'visible' => filter_var($value['visible'] ?? true, FILTER_VALIDATE_BOOLEAN),
                        'order' => isset($value['order']) ? (int) $value['order'] : (int) config("theme.menu_items.{$key}.default_order", 100),
                    ];
                }

                $validated['menu_items'] = $menu;
            }

            if (array_key_exists('dashboard_widgets', $validated) && is_array($validated['dashboard_widgets'])) {
                $validated['dashboard_widgets'] = Arr::only(
                    array_map(static fn (mixed $value): bool => filter_var($value, FILTER_VALIDATE_BOOLEAN), $validated['dashboard_widgets']),
                    $widgetKeys,
                );
            }

            $normalized[$roleId] = $validated;
        }

        DB::transaction(function () use ($normalized, $actor, $ipAddress): void {
            foreach ($normalized as $roleId => $fields) {
                $policy = RoleThemePolicy::query()->firstOrNew(['role_id' => $roleId]);
                $old = $policy->exists ? $this->policySnapshot($policy) : null;

                foreach ($fields as $attribute => $value) {
                    $policy->setAttribute($attribute, $value);
                }

                $new = $this->policySnapshot($policy);

                if ($policy->exists && json_encode($old) === json_encode($new)) {
                    continue;
                }

                if (! $policy->exists && $this->isEmptyPolicySnapshot($new)) {
                    continue;
                }

                $policy->save();

                $this->auditLogger->log(
                    $actor,
                    $policy,
                    'settings.changed',
                    ['key' => 'role_theme_policy.'.$roleId, 'old' => $old, 'ip' => $ipAddress],
                    ['key' => 'role_theme_policy.'.$roleId, 'new' => $new, 'ip' => $ipAddress],
                    'Role theme policy changed for role '.$roleId,
                );
            }
        });
    }

    /**
     * Global sidebar menu configuration merged with role policy.
     *
     * @return array<string, array{label: string, visible: bool, order: int}>
     */
    public function menuConfiguration(?User $user): array
    {
        $items = [];
        $defaults = (array) config('theme.menu_items', []);

        foreach ($defaults as $key => $meta) {
            $items[$key] = [
                'label' => (string) ($meta['label'] ?? $key),
                'visible' => (bool) ($meta['default_visible'] ?? true),
                'order' => (int) ($meta['default_order'] ?? 100),
            ];
        }

        $global = $this->settings->get('layout.menu_items', []);

        if (is_array($global)) {
            $items = $this->mergeMenuItems($items, $global);
        }

        $role = $user !== null ? $this->rolePolicy($user) : null;

        if ($role !== null && is_array($role->menu_items)) {
            $items = $this->mergeMenuItems($items, $role->menu_items);
        }

        uasort($items, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);

        return $items;
    }

    /**
     * Effective dashboard widget visibility: global -> role -> user override.
     *
     * @return array<string, bool>
     */
    public function dashboardConfiguration(?User $user): array
    {
        $widgets = [];

        foreach ((array) config('theme.dashboard_widgets', []) as $key => $meta) {
            $widgets[$key] = (bool) ($meta['default_visible'] ?? true);
        }

        $global = $this->settings->get('layout.dashboard_widgets', []);

        if (is_array($global)) {
            foreach ($global as $key => $visible) {
                if (array_key_exists($key, $widgets)) {
                    $widgets[$key] = filter_var($visible, FILTER_VALIDATE_BOOLEAN);
                }
            }
        }

        $role = $user !== null ? $this->rolePolicy($user) : null;

        if ($role !== null && is_array($role->dashboard_widgets)) {
            foreach ($role->dashboard_widgets as $key => $visible) {
                if (array_key_exists($key, $widgets)) {
                    $widgets[$key] = filter_var($visible, FILTER_VALIDATE_BOOLEAN);
                }
            }
        }

        if ($user !== null) {
            $stored = $this->storedPreferences($user);

            if (isset($stored['dashboard_widgets']) && is_array($stored['dashboard_widgets'])) {
                foreach ($stored['dashboard_widgets'] as $key => $visible) {
                    if (array_key_exists($key, $widgets)) {
                        $widgets[$key] = filter_var($visible, FILTER_VALIDATE_BOOLEAN);
                    }
                }
            }
        }

        return $widgets;
    }

    /**
     * @return array<string, mixed>
     */
    private function storedPreferences(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        $row = $user->relationLoaded('preference')
            ? $user->preference
            : $user->preference()->first();

        if (! $user->relationLoaded('preference')) {
            $user->setRelation('preference', $row);
        }

        if ($row instanceof UserPreference && is_array($row->data)) {
            return $row->data;
        }

        return [];
    }

    private function rolePolicy(User $user): ?RoleThemePolicy
    {
        $user->loadMissing(['roleAssignment.role.themePolicy']);

        $role = $user->roleAssignment?->role;

        return $role?->themePolicy;
    }

    /**
     * @param  array<int, string>  $allowedAccents
     */
    private function fallbackAccent(array $allowedAccents, mixed $brandDefault, string $brandKey): string
    {
        if (is_string($brandDefault) && in_array($brandDefault, $allowedAccents, true)) {
            return $brandDefault;
        }

        if (in_array('default', $allowedAccents, true)) {
            return 'default';
        }

        if ($allowedAccents !== []) {
            return $allowedAccents[0];
        }

        return $brandKey;
    }

    /**
     * @param  array<int|string, mixed>  $sizes
     * @return array{all: int, button: int, input: int, table: int}
     */
    private function clampTextSizes(array $sizes, int $min, int $max): array
    {
        $defaults = (array) config('theme.preferences.defaults.text_sizes', [
            'all' => 100,
            'button' => 100,
            'input' => 100,
            'table' => 100,
        ]);
        $result = [];

        foreach (['all', 'button', 'input', 'table'] as $key) {
            $value = $sizes[$key] ?? $defaults[$key] ?? 100;
            $value = is_numeric($value) ? (int) $value : 100;
            $result[$key] = max($min, min($max, $value));
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $prefs
     * @return array<string, mixed>
     */
    private function normalizeValueTypes(array $prefs): array
    {
        foreach (['sidebar_collapsed', 'reduce_motion', 'high_contrast'] as $key) {
            $prefs[$key] = filter_var($prefs[$key] ?? false, FILTER_VALIDATE_BOOLEAN);
        }

        if (isset($prefs['table_per_page'])) {
            $prefs['table_per_page'] = (int) $prefs['table_per_page'];
        }

        if (! is_array($prefs['table_columns'] ?? null)) {
            $prefs['table_columns'] = [];
        }

        if (! is_array($prefs['dashboard_widgets'] ?? null)) {
            $prefs['dashboard_widgets'] = [];
        }

        return $prefs;
    }

    private function validTheme(mixed $theme): ?string
    {
        return is_string($theme) && in_array($theme, (array) config('theme.themes', ['light', 'dark', 'system']), true)
            ? $theme
            : null;
    }

    private function validHex(mixed $hex): ?string
    {
        return is_string($hex) && preg_match('/^#[0-9a-fA-F]{6}$/', $hex) === 1
            ? strtolower($hex)
            : null;
    }

    /**
     * @param  array<string, array{label: string, visible: bool, order: int}>  $items
     * @param  array<string, mixed>  $overrides
     * @return array<string, array{label: string, visible: bool, order: int}>
     */
    private function mergeMenuItems(array $items, array $overrides): array
    {
        foreach ($overrides as $key => $override) {
            if (! array_key_exists($key, $items) || ! is_array($override)) {
                continue;
            }

            if (array_key_exists('visible', $override)) {
                $items[$key]['visible'] = filter_var($override['visible'], FILTER_VALIDATE_BOOLEAN);
            }

            if (array_key_exists('order', $override) && is_numeric($override['order'])) {
                $items[$key]['order'] = (int) $override['order'];
            }
        }

        return $items;
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function isEmptyPolicySnapshot(array $snapshot): bool
    {
        foreach ($snapshot as $value) {
            if ($value !== null && $value !== [] && $value !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    private function policySnapshot(RoleThemePolicy $policy): array
    {
        return [
            'allow_customization' => $policy->allow_customization,
            'forced_theme' => $policy->forced_theme,
            'allowed_accents' => $policy->allowed_accents,
            'font_size_min' => $policy->font_size_min,
            'font_size_max' => $policy->font_size_max,
            'default_theme' => $policy->default_theme,
            'menu_items' => $policy->menu_items,
            'dashboard_widgets' => $policy->dashboard_widgets,
        ];
    }
}
