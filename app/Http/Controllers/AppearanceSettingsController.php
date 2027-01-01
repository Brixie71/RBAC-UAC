<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserRole;
use App\Services\Settings\OperationalSettings;
use App\Services\Theme\BrandingService;
use App\Services\Theme\LayoutService;
use App\Services\Theme\ThemePolicyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * One Appearance & Settings area with Branding, Policies, Layout, and
 * Operations tabs. Every update is delegated to a typed service that validates
 * and audits changed values.
 */
class AppearanceSettingsController extends Controller
{
    public const TABS = ['branding', 'policies', 'layout', 'operations'];

    public function __construct(
        private readonly BrandingService $branding,
        private readonly ThemePolicyService $policies,
        private readonly LayoutService $layout,
        private readonly OperationalSettings $operations,
    ) {}

    public function index(Request $request): View
    {
        $requestedTab = $request->query('tab');
        $tab = is_string($requestedTab) && in_array($requestedTab, self::TABS, true)
            ? $requestedTab
            : 'branding';

        $roles = UserRole::query()
            ->with('themePolicy')
            ->orderBy('role_name')
            ->get();

        return view('settings.appearance', [
            'tab' => $tab,
            'tabs' => self::TABS,
            'roles' => $roles,
            'branding' => $this->branding->branding(),
            'globalPolicy' => $this->policies->globalPolicy(),
            'layout' => $this->layout->layoutData(),
            'operational' => $this->operations->all(),
            'operationalDefaults' => [
                'session_timeout_minutes' => OperationalSettings::DEFAULT_SESSION_TIMEOUT_MINUTES,
                'idle_warning_seconds' => OperationalSettings::DEFAULT_IDLE_WARNING_SECONDS,
                'password_min_length' => OperationalSettings::DEFAULT_PASSWORD_MIN_LENGTH,
            ],
            'accents' => (array) config('theme.accents', []),
            'themes' => (array) config('theme.themes', ['light', 'dark', 'system']),
            'loginLogoSizes' => (array) config('theme.login_logo_sizes', []),
            'portalSlideTransitions' => (array) config('theme.portal_slide_transitions', []),
            'densities' => (array) config('theme.densities', []),
            'menuDefaults' => (array) config('theme.menu_items', []),
            'widgetDefaults' => (array) config('theme.dashboard_widgets', []),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $section = $request->input('section');
        $section = is_string($section) ? $section : '';

        if (! in_array($section, self::TABS, true)) {
            throw ValidationException::withMessages([
                'section' => 'Choose a valid settings section to save.',
            ]);
        }

        $actor = $request->user();
        $ip = $request->ip();

        if ($section === 'branding') {
            $files = [];

            foreach (array_keys(BrandingService::FILE_KEYS) as $key) {
                $files[$key] = $request->file($key);
            }

            $files['portal_slides'] = $request->file('portal_slides', []);

            $result = $this->branding->updateBranding([
                'brand_name' => $request->input('brand_name'),
                'brand_default_accent' => $request->input('brand_default_accent', 'default'),
                'brand_custom_color' => $request->input('brand_custom_color'),
                'login_welcome_text' => $request->input('login_welcome_text'),
                'login_logo_size' => $this->loginLogoSizeInput($request),
                'footer_text' => $request->input('footer_text'),
                'footer_copyright' => $request->input('footer_copyright'),
                'portal_slide_transition' => $request->input('portal_slide_transition'),
                'support_url' => $request->input('support_url'),
                'remove_logo_light' => $request->boolean('remove_logo_light'),
                'remove_logo_dark' => $request->boolean('remove_logo_dark'),
                'remove_favicon' => $request->boolean('remove_favicon'),
                'remove_portal_background' => $request->boolean('remove_portal_background'),
                'remove_portal_slides' => $request->boolean('remove_portal_slides'),
            ], $files, $actor, $ip);

            $redirect = redirect()
                ->route('list.AppearanceSettings.php', ['tab' => 'branding'])
                ->with('status', 'Branding settings were updated.');

            if ($result['warnings'] !== []) {
                $redirect->with('warning', implode(' ', $result['warnings']));
            }

            return $redirect;
        }

        if ($section === 'operations') {
            $this->operations->update([
                'session_timeout_minutes' => $request->input('session_timeout_minutes'),
                'idle_warning_seconds' => $request->input('idle_warning_seconds'),
                'password_min_length' => $request->input('password_min_length'),
                'password_require_mixed_case' => $request->boolean('password_require_mixed_case'),
                'password_require_number' => $request->boolean('password_require_number'),
                'password_require_symbol' => $request->boolean('password_require_symbol'),
                'maintenance_message' => $request->input('maintenance_message'),
            ], $actor);

            return redirect()
                ->route('list.AppearanceSettings.php', ['tab' => 'operations'])
                ->with('status', 'Operational settings were updated.');
        }

        if ($section === 'policies') {
            $this->savePolicies($request, $actor, $ip);

            return redirect()
                ->route('list.AppearanceSettings.php', ['tab' => 'policies'])
                ->with('status', 'Theme policies were updated.');
        }

        $this->layout->updateLayout($this->layoutInput($request), $actor, $ip);

        return redirect()
            ->route('list.AppearanceSettings.php', ['tab' => 'layout'])
            ->with('status', 'Layout settings were updated.');
    }

    private function savePolicies(Request $request, User $actor, ?string $ip): void
    {
        $currentGlobal = $this->policies->globalPolicy();
        $defaultThemePerRole = [];

        if ($request->exists('policy_default_theme_per_role')) {
            foreach ((array) $request->input('policy_default_theme_per_role', []) as $roleId => $theme) {
                if (is_string($theme) && $theme !== '') {
                    $defaultThemePerRole[(string) $roleId] = $theme;
                }
            }
        } else {
            $defaultThemePerRole = $currentGlobal['default_theme_per_role'];
        }

        $globalAllowed = ($request->exists('policy_allowed_accents_enabled') || $request->exists('policy_allowed_accents'))
            ? $this->allowedAccentsInput($request, 'policy_allowed_accents_enabled', 'policy_allowed_accents')
            : $currentGlobal['allowed_accents'];

        $this->policies->updateGlobalPolicy([
            'allow_customization' => $request->exists('policy_allow_customization')
                ? $request->boolean('policy_allow_customization')
                : $currentGlobal['allow_customization'],
            'forced_theme' => $request->exists('policy_forced_theme')
                ? $this->nullableInput($request->input('policy_forced_theme'))
                : $currentGlobal['forced_theme'],
            'allowed_accents' => $globalAllowed,
            'font_size_min' => $request->exists('policy_font_size_min')
                ? $request->input('policy_font_size_min')
                : $currentGlobal['font_size_min'],
            'font_size_max' => $request->exists('policy_font_size_max')
                ? $request->input('policy_font_size_max')
                : $currentGlobal['font_size_max'],
            'default_theme_per_role' => $defaultThemePerRole,
        ], $actor, $ip);

        $rolesInput = $request->input('roles', []);

        if (! is_array($rolesInput)) {
            return;
        }

        $roleUpdates = [];

        foreach ($rolesInput as $roleId => $fields) {
            if (! is_array($fields)) {
                continue;
            }

            $roleId = (int) $roleId;
            $update = [];

            if (array_key_exists('allow_customization', $fields)) {
                $allowRaw = $fields['allow_customization'];
                $update['allow_customization'] = ($allowRaw === null || $allowRaw === '')
                    ? null
                    : filter_var($allowRaw, FILTER_VALIDATE_BOOLEAN);
            }

            if (array_key_exists('forced_theme', $fields)) {
                $update['forced_theme'] = $this->nullableInput($fields['forced_theme']);
            }

            if (array_key_exists('allowed_accents_enabled', $fields) || array_key_exists('allowed_accents', $fields)) {
                $update['allowed_accents'] = $this->allowedAccentsInput(
                    $fields,
                    'allowed_accents_enabled',
                    'allowed_accents',
                );
            }

            if (array_key_exists('font_size_min', $fields)) {
                $update['font_size_min'] = $this->nullableInt($fields['font_size_min']);
            }

            if (array_key_exists('font_size_max', $fields)) {
                $update['font_size_max'] = $this->nullableInt($fields['font_size_max']);
            }

            if (array_key_exists('default_theme', $fields)) {
                $update['default_theme'] = $this->nullableInput($fields['default_theme']);
            }

            if ($update !== []) {
                $roleUpdates[$roleId] = $update;
            }
        }

        if ($roleUpdates !== []) {
            $this->policies->updateRolePolicies($roleUpdates, $actor, $ip);
        }
    }

    /**
     * @param  Request|array<string, mixed>  $source
     * @return array<int, string>|null
     */
    private function allowedAccentsInput(Request|array $source, string $enabledKey, string $listKey): ?array
    {
        if ($source instanceof Request) {
            $source = $source->all();
        }

        if (array_key_exists($enabledKey, $source)) {
            if (! filter_var($source[$enabledKey], FILTER_VALIDATE_BOOLEAN)) {
                return null;
            }

            $values = $source[$listKey] ?? [];

            return is_array($values) ? array_values(array_map('strval', $values)) : null;
        }

        if (! array_key_exists($listKey, $source)) {
            return null;
        }

        $values = $source[$listKey];

        return is_array($values) && $values !== []
            ? array_values(array_map('strval', $values))
            : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function layoutInput(Request $request): array
    {
        $menuKeys = array_keys((array) config('theme.menu_items', []));
        $widgetKeys = array_keys((array) config('theme.dashboard_widgets', []));
        $menuItems = [];
        $rolesInput = $request->input('roles', []);
        $roles = [];
        $existingPolicies = [];

        if (is_array($rolesInput) && $rolesInput !== []) {
            $existingPolicies = UserRole::query()
                ->with('themePolicy')
                ->whereIn('role_id', array_map('intval', array_keys($rolesInput)))
                ->get()
                ->mapWithKeys(static fn ($role): array => [(int) $role->role_id => $role->themePolicy])
                ->all();
        }

        if (is_array($rolesInput)) {
            foreach ($rolesInput as $roleId => $fields) {
                if (! is_array($fields)) {
                    continue;
                }

                if (array_key_exists('override_layout', $fields)
                    && ! filter_var($fields['override_layout'], FILTER_VALIDATE_BOOLEAN)
                ) {
                    $existing = $existingPolicies[(int) $roleId] ?? null;
                    $hasLayoutOverride = $existing !== null
                        && (
                            (is_array($existing->menu_items) && $existing->menu_items !== [])
                            || (is_array($existing->dashboard_widgets) && $existing->dashboard_widgets !== [])
                        );

                    if ($hasLayoutOverride) {
                        $roles[(int) $roleId] = [
                            'menu_items' => [],
                            'dashboard_widgets' => [],
                        ];
                    }

                    continue;
                }

                $roleFields = [];

                if (isset($fields['menu_items']) && is_array($fields['menu_items'])) {
                    $roleMenu = [];

                    foreach ($menuKeys as $key) {
                        $item = $fields['menu_items'][$key] ?? null;

                        if (! is_array($item)) {
                            continue;
                        }

                        $roleMenu[$key] = [
                            'visible' => filter_var($item['visible'] ?? false, FILTER_VALIDATE_BOOLEAN),
                            'order' => (int) ($item['order'] ?? config("theme.menu_items.{$key}.default_order", 100)),
                        ];
                    }

                    $roleFields['menu_items'] = $roleMenu;
                }

                if (isset($fields['dashboard_widgets']) && is_array($fields['dashboard_widgets'])) {
                    $roleWidgets = [];

                    foreach ($widgetKeys as $key) {
                        if (array_key_exists($key, $fields['dashboard_widgets'])) {
                            $roleWidgets[$key] = filter_var($fields['dashboard_widgets'][$key], FILTER_VALIDATE_BOOLEAN);
                        }
                    }

                    $roleFields['dashboard_widgets'] = $roleWidgets;
                }

                if ($roleFields !== []) {
                    $roles[(int) $roleId] = $roleFields;
                }
            }
        }

        $incomingMenu = $request->input('menu_items', []);

        if (is_array($incomingMenu)) {
            foreach ($menuKeys as $key) {
                $item = $incomingMenu[$key] ?? null;

                if (! is_array($item)) {
                    continue;
                }

                $menuItems[$key] = [
                    'visible' => filter_var($item['visible'] ?? false, FILTER_VALIDATE_BOOLEAN),
                    'order' => (int) ($item['order'] ?? config("theme.menu_items.{$key}.default_order", 100)),
                ];
            }
        }

        $incomingWidgets = $request->input('dashboard_widgets', []);
        $widgets = [];

        if (is_array($incomingWidgets)) {
            foreach ($widgetKeys as $key) {
                if (array_key_exists($key, $incomingWidgets)) {
                    $widgets[$key] = filter_var($incomingWidgets[$key], FILTER_VALIDATE_BOOLEAN);
                }
            }
        }

        $layout = [
            'menu_items' => $menuItems,
            'dashboard_widgets' => $widgets,
            'roles' => $roles,
        ];

        if ($request->exists('sidebar_collapse_labels')) {
            $layout['sidebar_collapse_labels'] = $request->boolean('sidebar_collapse_labels');
        }

        return $layout;
    }

    private function nullableInput(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    /**
     * The branding slider submits a step index (0..n-1); map it to the
     * configured preset key while still accepting direct keys from forms/tests.
     */
    private function loginLogoSizeInput(Request $request): string
    {
        $value = $request->input('login_logo_size', 'medium');
        $keys = array_keys((array) config('theme.login_logo_sizes', []));

        if (is_int($value) || (is_string($value) && ctype_digit($value))) {
            $index = (int) $value;

            if (isset($keys[$index])) {
                return (string) $keys[$index];
            }
        }

        return is_string($value) ? $value : 'medium';
    }

    private function nullableInt(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}
