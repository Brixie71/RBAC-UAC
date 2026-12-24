<?php

namespace App\Services\Theme;

use App\Models\User;
use App\Services\Settings\AppSettings;
use Illuminate\Support\Facades\Validator;

/**
 * Layout configuration: sidebar ordering/visibility, sidebar icon-rail
 * collapse behavior, dashboard widgets, and per-user table presentation.
 * Existing permission checks remain the final gate for every sidebar link
 * and dashboard action.
 */
class LayoutService
{
    public function __construct(
        private readonly AppSettings $settings,
        private readonly ThemePolicyService $policies,
    ) {}

    /**
     * @return array<string, array{label: string, visible: bool, order: int}>
     */
    public function menuConfiguration(?User $user): array
    {
        return $this->policies->menuConfiguration($user);
    }

    /**
     * @return array<string, bool>
     */
    public function dashboardConfiguration(?User $user): array
    {
        return $this->policies->dashboardConfiguration($user);
    }

    public function tablePerPage(?User $user): int
    {
        $options = (array) config('theme.preferences.per_page_options', [20, 40, 60]);
        $value = (int) ($this->policies->effectivePreferences($user)['table_per_page'] ?? 20);

        return in_array($value, $options, true) ? $value : (int) ($options[0] ?? 20);
    }

    /**
     * Visible columns for a shared table, falling back to all columns.
     *
     * @param  array<int, string>  $availableColumns
     * @return array<int, string>
     */
    public function visibleColumns(?User $user, string $tableKey, array $availableColumns): array
    {
        $saved = $this->policies->effectivePreferences($user)['table_columns'][$tableKey] ?? null;

        if (! is_array($saved) || $saved === []) {
            return $availableColumns;
        }

        $visible = array_values(array_intersect($availableColumns, array_map('strval', $saved)));

        return $visible !== [] ? $visible : $availableColumns;
    }

    /**
     * Update global layout settings and optional role overrides.
     *
     * @param  array<string, mixed>  $input
     */
    public function updateLayout(array $input, User $actor, ?string $ip = null): void
    {
        $menuKeys = array_keys((array) config('theme.menu_items', []));
        $widgetKeys = array_keys((array) config('theme.dashboard_widgets', []));

        $validated = Validator::make($input, [
            'menu_items' => ['sometimes', 'array'],
            'menu_items.*' => ['array'],
            'menu_items.*.visible' => ['sometimes', 'boolean'],
            'menu_items.*.order' => ['sometimes', 'integer', 'min:0', 'max:999'],
            'dashboard_widgets' => ['sometimes', 'array'],
            'dashboard_widgets.*' => ['boolean'],
            'sidebar_collapse_labels' => ['sometimes', 'boolean'],
            'roles' => ['sometimes', 'array'],
            'roles.*' => ['array'],
            'roles.*.menu_items' => ['sometimes', 'array'],
            'roles.*.menu_items.*' => ['array'],
            'roles.*.menu_items.*.visible' => ['sometimes', 'boolean'],
            'roles.*.menu_items.*.order' => ['sometimes', 'integer', 'min:0', 'max:999'],
            'roles.*.dashboard_widgets' => ['sometimes', 'array'],
            'roles.*.dashboard_widgets.*' => ['boolean'],
        ])->validate();

        $values = [];
        $menu = [];

        foreach ((array) ($validated['menu_items'] ?? []) as $key => $item) {
            if (! in_array($key, $menuKeys, true) || ! is_array($item)) {
                continue;
            }

            $menu[$key] = [
                'visible' => filter_var($item['visible'] ?? true, FILTER_VALIDATE_BOOLEAN),
                'order' => (int) ($item['order'] ?? config("theme.menu_items.{$key}.default_order", 100)),
            ];
        }

        if ($menu !== []) {
            // Keep unspecified items at their configured defaults so ordering
            // always has a complete map.
            foreach ($menuKeys as $key) {
                $menu[$key] ??= [
                    'visible' => (bool) config("theme.menu_items.{$key}.default_visible", true),
                    'order' => (int) config("theme.menu_items.{$key}.default_order", 100),
                ];
            }

            $values['layout.menu_items'] = $menu;
        }

        if (array_key_exists('dashboard_widgets', $validated) && is_array($validated['dashboard_widgets'])) {
            $widgets = [];

            foreach ($widgetKeys as $key) {
                $widgets[$key] = array_key_exists($key, $validated['dashboard_widgets'])
                    ? filter_var($validated['dashboard_widgets'][$key], FILTER_VALIDATE_BOOLEAN)
                    : (bool) config("theme.dashboard_widgets.{$key}.default_visible", true);
            }

            $values['layout.dashboard_widgets'] = $widgets;
        }

        if (array_key_exists('sidebar_collapse_labels', $validated)) {
            $values['layout.sidebar_collapse_labels'] = filter_var($validated['sidebar_collapse_labels'], FILTER_VALIDATE_BOOLEAN);
        }

        if ($values !== []) {
            $this->settings->putMany($values, $actor, $ip);
        }

        $roleUpdates = [];

        foreach ((array) ($validated['roles'] ?? []) as $roleId => $roleFields) {
            $fields = [];

            if (isset($roleFields['menu_items']) && is_array($roleFields['menu_items'])) {
                $roleMenu = [];

                foreach ($roleFields['menu_items'] as $key => $item) {
                    if (! in_array($key, $menuKeys, true) || ! is_array($item)) {
                        continue;
                    }

                    $roleMenu[$key] = [
                        'visible' => filter_var($item['visible'] ?? true, FILTER_VALIDATE_BOOLEAN),
                        'order' => (int) ($item['order'] ?? config("theme.menu_items.{$key}.default_order", 100)),
                    ];
                }

                $fields['menu_items'] = $roleMenu;
            }

            if (isset($roleFields['dashboard_widgets']) && is_array($roleFields['dashboard_widgets'])) {
                $roleWidgets = [];

                foreach ($roleFields['dashboard_widgets'] as $key => $visible) {
                    if (in_array($key, $widgetKeys, true)) {
                        $roleWidgets[$key] = filter_var($visible, FILTER_VALIDATE_BOOLEAN);
                    }
                }

                $fields['dashboard_widgets'] = $roleWidgets;
            }

            if ($fields !== []) {
                $roleUpdates[$roleId] = $fields;
            }
        }

        if ($roleUpdates !== []) {
            $this->policies->updateRolePolicies($roleUpdates, $actor, $ip);
        }
    }

    /**
     * Data for the Layout tab.
     *
     * @return array<string, mixed>
     */
    public function layoutData(): array
    {
        return [
            'menu_items' => $this->policies->menuConfiguration(null),
            'dashboard_widgets' => $this->policies->dashboardConfiguration(null),
            'sidebar_collapse_labels' => (bool) $this->settings->get('layout.sidebar_collapse_labels', false),
        ];
    }
}
