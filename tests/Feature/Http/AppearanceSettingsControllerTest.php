<?php

namespace Tests\Feature\Http;

use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\RoleThemePolicy;
use App\Models\System;
use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserLevelPermission;
use App\Models\UserPreference;
use App\Models\UserRole;
use App\Models\UserRoleAssignment;
use App\Services\Authorization\Allow;
use App\Services\Settings\AppSettings;
use App\Services\Settings\OperationalSettings;
use App\Services\Theme\ThemePolicyService;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AppearanceSettingsControllerTest extends TestCase
{
    use RefreshDatabase;

    private int $levelSequence = 3000;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
        Storage::fake('public');
    }

    public function test_guests_and_unauthorized_users_are_blocked_and_sidebar_link_respects_permission(): void
    {
        $this->get(route('list.AppearanceSettings.php'))->assertRedirect(route('login'));

        $plain = $this->makeUser(['Home.php' => Allow::VIEW->value]);

        $this->actingAs($plain)
            ->get(route('list.AppearanceSettings.php'))
            ->assertRedirect(route('view.Home.php'))
            ->assertSessionHas('error', 'You do not have permission to access this page.');

        $listOnly = $this->makeUser([
            'Home.php' => Allow::VIEW->value,
            'AppearanceSettings.php' => Allow::LIST->value,
        ]);

        $this->actingAs($listOnly)
            ->get(route('list.AppearanceSettings.php'))
            ->assertOk();

        $this->actingAs($listOnly)
            ->put(route('update.AppearanceSettings.php'), [
                'section' => 'operations',
                'session_timeout_minutes' => 60,
                'idle_warning_seconds' => 30,
                'password_min_length' => 12,
            ])
            ->assertRedirect(route('list.AppearanceSettings.php'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('app_settings', 0);
        $this->assertDatabaseCount('audit_logs', 0);

        $this->actingAs($listOnly)
            ->get(route('view.Home.php'))
            ->assertOk()
            ->assertSee(route('list.AppearanceSettings.php'), false)
            ->assertSee('Appearance &amp; Settings', false);

        $this->actingAs($plain)
            ->get(route('view.Home.php'))
            ->assertOk()
            ->assertDontSee(route('list.AppearanceSettings.php'), false);

        $admin = $this->makeUser([], UserLevel::ADMIN_ID);
        $this->actingAs($admin)
            ->get(route('list.AppearanceSettings.php'))
            ->assertOk();
    }

    public function test_authorized_user_can_view_each_settings_tab(): void
    {
        $role = UserRole::factory()->create(['role_name' => 'Editor']);
        $user = $this->makeUser([
            'Home.php' => Allow::VIEW->value,
            'AppearanceSettings.php' => Allow::LIST->value | Allow::EDIT->value,
        ]);

        foreach ([
            'branding' => ['Identity', 'Brand colour', 'Logos and images'],
            'policies' => ['Global policy', 'Role overrides', 'Editor'],
            'layout' => ['Sidebar menu', 'Hide sidebar labels until hover', 'Dashboard widgets', 'Role layout overrides'],
            'operations' => ['Session', 'Password rules', 'Maintenance notice'],
        ] as $tab => $expected) {
            $response = $this->actingAs($user)->get(route('list.AppearanceSettings.php', ['tab' => $tab]));

            $response->assertOk();

            foreach ($expected as $text) {
                $response->assertSee($text);
            }
        }

        $this->assertSame('Editor', $role->role_name);
    }

    public function test_branding_update_persists_values_audits_and_renders_across_surfaces(): void
    {
        $user = $this->makeUser([
            'Home.php' => Allow::VIEW->value,
            'AppearanceSettings.php' => Allow::LIST->value | Allow::EDIT->value,
        ]);

        $this->actingAs($user)
            ->put(route('update.AppearanceSettings.php'), [
                'section' => 'branding',
                'brand_name' => 'Acme Portal',
                'brand_default_accent' => 'violet',
                'brand_custom_color' => '#0ea5e9',
                'login_welcome_text' => 'Welcome to Acme.',
                'footer_text' => 'Acme footer',
                'support_url' => 'https://support.example.test',
            ])
            ->assertRedirect(route('list.AppearanceSettings.php', ['tab' => 'branding']))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        $settings = $this->app->make(AppSettings::class);
        $this->assertSame('Acme Portal', $settings->get('brand.name'));
        $this->assertSame('violet', $settings->get('brand.default_accent'));
        $this->assertSame('#0ea5e9', $settings->get('brand.custom_color'));
        $this->assertSame('Welcome to Acme.', $settings->get('login.welcome_text'));
        $this->assertSame('Acme footer', $settings->get('footer.text'));
        $this->assertSame('https://support.example.test', $settings->get('support.url'));

        $audits = AuditLog::query()->where('action', 'settings.changed')->get();
        $this->assertCount(6, $audits);
        $this->assertTrue($audits->every(
            fn (AuditLog $log): bool => $log->user_id === $user->getKey() && ($log->new_values['ip'] ?? null) === '127.0.0.1',
        ));

        $home = $this->actingAs($user)->get(route('view.Home.php'));
        $home->assertOk()
            ->assertSee('Acme Portal')
            ->assertSee("html[data-accent='brand']", false)
            ->assertSee('--color-indigo-600: oklch(', false);

        auth()->logout();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Acme Portal')
            ->assertSee('Welcome to Acme.')
            ->assertSee('Acme footer')
            ->assertSee('https://support.example.test', false);
    }

    public function test_login_logo_size_setting_renders_on_login_and_rejects_unknown_steps(): void
    {
        $user = $this->makeUser([
            'Home.php' => Allow::VIEW->value,
            'AppearanceSettings.php' => Allow::LIST->value | Allow::EDIT->value,
        ]);

        $this->actingAs($user)
            ->get(route('list.AppearanceSettings.php', ['tab' => 'branding']))
            ->assertOk()
            ->assertSee('Login screen logo size')
            ->assertSee('name="login_logo_size"', false);

        $this->actingAs($user)
            ->put(route('update.AppearanceSettings.php'), [
                'section' => 'branding',
                'brand_default_accent' => 'default',
                'brand_custom_color' => '',
                'login_logo_size' => 3,
                'logo_light' => UploadedFile::fake()->image('logo.png', 64, 64),
            ])
            ->assertRedirect(route('list.AppearanceSettings.php', ['tab' => 'branding']))
            ->assertSessionHasNoErrors();

        $this->assertSame('xl', $this->app->make(AppSettings::class)->get('login.logo_size'));

        $this->actingAs($user)
            ->put(route('update.AppearanceSettings.php'), [
                'section' => 'branding',
                'brand_default_accent' => 'default',
                'brand_custom_color' => '',
                'login_logo_size' => 'giant',
            ])
            ->assertSessionHasErrors('login_logo_size');

        $this->assertSame('xl', $this->app->make(AppSettings::class)->get('login.logo_size'));

        auth()->logout();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('class="login-logo dark:hidden"', false)
            ->assertSee('data-logo-size="xl"', false);
    }

    public function test_branding_upload_accepts_png_and_rejects_svg(): void
    {
        $user = $this->makeUser([
            'Home.php' => Allow::VIEW->value,
            'AppearanceSettings.php' => Allow::LIST->value | Allow::EDIT->value,
        ]);

        $this->actingAs($user)
            ->put(route('update.AppearanceSettings.php'), [
                'section' => 'branding',
                'brand_default_accent' => 'default',
                'brand_custom_color' => '',
                'logo_light' => UploadedFile::fake()->image('logo.png', 64, 64),
            ])
            ->assertRedirect(route('list.AppearanceSettings.php', ['tab' => 'branding']))
            ->assertSessionHasNoErrors();

        $path = $this->app->make(AppSettings::class)->get('brand.logo_light');
        $this->assertIsString($path);
        Storage::disk('public')->assertExists($path);

        $this->actingAs($user)
            ->put(route('update.AppearanceSettings.php'), [
                'section' => 'branding',
                'brand_default_accent' => 'default',
                'brand_custom_color' => '',
                'logo_light' => UploadedFile::fake()->createWithContent(
                    'logo.svg',
                    '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
                ),
            ])
            ->assertSessionHasErrors('uploads');

        $this->assertSame($path, $this->app->make(AppSettings::class)->get('brand.logo_light'));
        $this->assertCount(1, Storage::disk('public')->allFiles());
    }

    public function test_policy_update_persists_role_policy_audits_and_changes_effective_preferences(): void
    {
        $role = UserRole::factory()->create(['role_name' => 'Editor']);
        $user = $this->makeUser([
            'Home.php' => Allow::VIEW->value,
            'AppearanceSettings.php' => Allow::LIST->value | Allow::EDIT->value,
        ]);

        $this->actingAs($user)
            ->put(route('update.AppearanceSettings.php'), [
                'section' => 'policies',
                'policy_allow_customization' => '1',
                'policy_forced_theme' => 'dark',
                'policy_allowed_accents_enabled' => '1',
                'policy_allowed_accents' => ['sky', 'teal'],
                'policy_font_size_min' => 95,
                'policy_font_size_max' => 115,
                'policy_default_theme_per_role' => [$role->role_id => 'light'],
                'roles' => [
                    $role->role_id => [
                        'allow_customization' => '1',
                        'forced_theme' => '',
                        'allowed_accents_enabled' => '0',
                        'font_size_min' => 100,
                        'font_size_max' => 120,
                        'default_theme' => '',
                    ],
                ],
            ])
            ->assertRedirect(route('list.AppearanceSettings.php', ['tab' => 'policies']))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        $settings = $this->app->make(AppSettings::class);
        $this->assertSame('dark', $settings->get('policy.forced_theme'));
        $this->assertSame(['sky', 'teal'], $settings->get('policy.allowed_accents'));
        $this->assertSame(95, $settings->get('policy.font_size_min'));
        $this->assertSame(115, $settings->get('policy.font_size_max'));
        $this->assertSame([(string) $role->role_id => 'light'], $settings->get('policy.default_theme_per_role'));

        $policy = RoleThemePolicy::query()->where('role_id', $role->role_id)->sole();
        $this->assertTrue($policy->allow_customization);
        $this->assertNull($policy->allowed_accents);
        $this->assertSame(100, $policy->font_size_min);
        $this->assertSame(120, $policy->font_size_max);

        $audits = AuditLog::query()->where('action', 'settings.changed')->get();
        $this->assertCount(6, $audits);
        $this->assertTrue($audits->contains(fn (AuditLog $log): bool => ($log->new_values['key'] ?? null) === 'role_theme_policy.'.$role->role_id));
        $this->assertTrue($audits->contains(fn (AuditLog $log): bool => ($log->new_values['key'] ?? null) === 'policy.forced_theme'));

        $target = User::factory()->create();
        UserRoleAssignment::query()->create(['user_id' => $target->getKey(), 'role_id' => $role->role_id]);
        UserPreference::query()->create([
            'user_id' => $target->getKey(),
            'data' => ['accent' => 'violet', 'text_sizes' => ['all' => 140]],
        ]);

        $effective = $this->app->make(ThemePolicyService::class)->effectivePreferences($target->fresh());
        $this->assertSame('dark', $effective['theme']);
        $this->assertSame('sky', $effective['accent']);
        $this->assertSame(120, $effective['text_sizes']['all']);
    }

    public function test_policy_update_rejects_inverted_font_range_and_invalid_accent(): void
    {
        $user = $this->makeUser([
            'Home.php' => Allow::VIEW->value,
            'AppearanceSettings.php' => Allow::LIST->value | Allow::EDIT->value,
        ]);

        $this->actingAs($user)
            ->put(route('update.AppearanceSettings.php'), [
                'section' => 'policies',
                'policy_allow_customization' => '1',
                'policy_font_size_min' => 120,
                'policy_font_size_max' => 100,
            ])
            ->assertSessionHasErrors('font_size_max');

        $this->actingAs($user)
            ->put(route('update.AppearanceSettings.php'), [
                'section' => 'policies',
                'policy_allow_customization' => '1',
                'policy_allowed_accents_enabled' => '1',
                'policy_allowed_accents' => ['red'],
                'policy_font_size_min' => 90,
                'policy_font_size_max' => 120,
            ])
            ->assertSessionHasErrors('allowed_accents.0');

        $this->assertDatabaseCount('app_settings', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_operations_update_validates_persists_and_audits(): void
    {
        $user = $this->makeUser([
            'Home.php' => Allow::VIEW->value,
            'AppearanceSettings.php' => Allow::LIST->value | Allow::EDIT->value | Allow::ADMIN->value,
        ]);

        $this->actingAs($user)
            ->put(route('update.AppearanceSettings.php'), [
                'section' => 'operations',
                'session_timeout_minutes' => 90,
                'idle_warning_seconds' => 45,
                'password_min_length' => 14,
                'password_require_mixed_case' => '1',
                'password_require_number' => '0',
                'password_require_symbol' => '1',
                'maintenance_message' => '  Read-only maintenance tonight  ',
            ])
            ->assertRedirect(route('list.AppearanceSettings.php', ['tab' => 'operations']))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        $operational = $this->app->make(OperationalSettings::class);
        $this->assertSame(90, $operational->sessionTimeoutMinutes());
        $this->assertSame(45, $operational->idleWarningSeconds());
        $this->assertSame(14, $operational->passwordMinLength());
        $this->assertTrue($operational->passwordRequiresMixedCase());
        $this->assertFalse($operational->passwordRequiresNumber());
        $this->assertTrue($operational->passwordRequiresSymbol());
        $this->assertSame('Read-only maintenance tonight', $operational->maintenanceMessage());

        $auditKeys = AuditLog::query()->where('action', 'settings.changed')->get()
            ->map(fn (AuditLog $log): string => (string) ($log->new_values['key'] ?? ''))
            ->sort()
            ->values()
            ->all();
        $this->assertSame([
            'operations.idle_warning_seconds',
            'operations.maintenance_message',
            'operations.password_min_length',
            'operations.password_require_number',
            'operations.session_timeout_minutes',
        ], $auditKeys);

        $beforeCount = AppSetting::query()->count();

        foreach ([
            ['session_timeout_minutes' => 4, 'idle_warning_seconds' => 45, 'password_min_length' => 14],
            ['session_timeout_minutes' => 90, 'idle_warning_seconds' => 5, 'password_min_length' => 14],
            ['session_timeout_minutes' => 90, 'idle_warning_seconds' => 45, 'password_min_length' => 65],
        ] as $invalid) {
            $this->actingAs($user)
                ->put(route('update.AppearanceSettings.php'), array_merge(['section' => 'operations'], $invalid))
                ->assertSessionHasErrors();
        }

        $this->assertSame($beforeCount, AppSetting::query()->count());
    }

    public function test_layout_update_persists_menu_widgets_and_role_overrides(): void
    {
        $role = UserRole::factory()->create(['role_name' => 'Editor']);
        $user = $this->makeUser([
            'Home.php' => Allow::VIEW->value,
            'AppearanceSettings.php' => Allow::LIST->value | Allow::EDIT->value,
        ]);

        $this->actingAs($user)
            ->put(route('update.AppearanceSettings.php'), [
                'section' => 'layout',
                'menu_items' => [
                    'home' => ['visible' => '0', 'order' => 99],
                    'users' => ['visible' => '1', 'order' => 5],
                ],
                'dashboard_widgets' => [
                    'levels' => '0',
                    'role' => '1',
                    'administration' => '0',
                ],
                'sidebar_collapse_labels' => '1',
                'roles' => [
                    $role->role_id => [
                        'override_layout' => '1',
                        'menu_items' => [
                            'home' => ['visible' => '0', 'order' => 15],
                        ],
                        'dashboard_widgets' => [
                            'levels' => '0',
                            'role' => '1',
                            'administration' => '1',
                        ],
                    ],
                ],
            ])
            ->assertRedirect(route('list.AppearanceSettings.php', ['tab' => 'layout']))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        $settings = $this->app->make(AppSettings::class);
        $menu = $settings->get('layout.menu_items');
        $this->assertFalse($menu['home']['visible']);
        $this->assertSame(99, $menu['home']['order']);
        $this->assertTrue($menu['users']['visible']);
        $this->assertSame(5, $menu['users']['order']);
        $this->assertTrue($menu['profile']['visible']);

        $widgets = $settings->get('layout.dashboard_widgets');
        $this->assertFalse($widgets['levels']);
        $this->assertTrue($widgets['role']);
        $this->assertFalse($widgets['administration']);
        $this->assertTrue($settings->get('layout.sidebar_collapse_labels'));

        $policy = RoleThemePolicy::query()->where('role_id', $role->role_id)->sole();
        $this->assertSame(['home' => ['visible' => false, 'order' => 15]], $policy->menu_items);
        $this->assertSame(['levels' => false, 'role' => true, 'administration' => true], $policy->dashboard_widgets);

        $auditKeys = AuditLog::query()->where('action', 'settings.changed')->get()
            ->map(fn (AuditLog $log): string => (string) ($log->new_values['key'] ?? ''))
            ->all();
        $this->assertContains('layout.menu_items', $auditKeys);
        $this->assertContains('layout.dashboard_widgets', $auditKeys);
        $this->assertContains('layout.sidebar_collapse_labels', $auditKeys);
        $this->assertContains('role_theme_policy.'.$role->role_id, $auditKeys);

        $this->actingAs($user)
            ->put(route('update.AppearanceSettings.php'), [
                'section' => 'layout',
                'roles' => [
                    $role->role_id => [
                        'override_layout' => '0',
                    ],
                ],
            ])
            ->assertRedirect(route('list.AppearanceSettings.php', ['tab' => 'layout']))
            ->assertSessionHasNoErrors();

        $policy->refresh();
        $this->assertSame([], $policy->menu_items);
        $this->assertSame([], $policy->dashboard_widgets);
    }

    public function test_layout_tab_renders_draggable_menu_rows_in_effective_order(): void
    {
        $role = UserRole::factory()->create(['role_name' => 'Editor']);
        $user = $this->makeUser([
            'Home.php' => Allow::VIEW->value,
            'AppearanceSettings.php' => Allow::LIST->value | Allow::EDIT->value,
            'users' => Allow::LIST->value,
        ]);

        $this->actingAs($user)
            ->put(route('update.AppearanceSettings.php'), [
                'section' => 'layout',
                'menu_items' => [
                    'users' => ['visible' => '1', 'order' => 5],
                    'home' => ['visible' => '1', 'order' => 99],
                ],
            ])
            ->assertRedirect(route('list.AppearanceSettings.php', ['tab' => 'layout']));

        $response = $this->actingAs($user)->get(route('list.AppearanceSettings.php', ['tab' => 'layout']));

        $response->assertOk()
            ->assertSee('data-sortable', false)
            ->assertSee('data-sortable-handle', false)
            ->assertSee('KPI: Users')
            ->assertSee('KPI: Notifications today')
            ->assertSee('KPI: Systems access')
            ->assertSee('type="hidden" name="menu_items[users][order]" value="5"', false)
            ->assertSee('type="hidden" name="menu_items[home][order]" value="99"', false)
            ->assertSee('type="hidden" name="roles['.$role->role_id.'][menu_items][home][order]"', false)
            ->assertDontSee('type="number" name="menu_items[', false)
            ->assertDontSee('type="number" name="roles['.$role->role_id.'][menu_items][', false)
            ->assertSeeInOrder([
                'data-sortable-label="Users"',
                'data-sortable-label="Profile"',
                'data-sortable-label="Home"',
            ], false);

        $html = (string) $response->getContent();
        $sidebarStart = strpos($html, 'id="app-sidebar"');
        $this->assertNotFalse($sidebarStart);

        $sidebar = substr($html, $sidebarStart);
        $usersPosition = strpos($sidebar, 'href="'.route('list.users').'"');
        $homePosition = strpos($sidebar, 'href="'.route('view.Home.php').'"');
        $this->assertNotFalse($usersPosition);
        $this->assertNotFalse($homePosition);
        $this->assertLessThan($homePosition, $usersPosition);
    }

    public function test_sidebar_collapse_labels_toggle_updates_layout_and_sidebar_markup(): void
    {
        $user = $this->makeUser([
            'Home.php' => Allow::VIEW->value,
            'AppearanceSettings.php' => Allow::LIST->value | Allow::EDIT->value,
        ]);

        $this->actingAs($user)
            ->get(route('view.Home.php'))
            ->assertOk()
            ->assertSee('data-sidebar-collapse-labels="false"', false)
            ->assertSee('<span class="sidebar-label">Dashboard</span>', false);

        $this->actingAs($user)
            ->put(route('update.AppearanceSettings.php'), [
                'section' => 'layout',
                'sidebar_collapse_labels' => '1',
            ])
            ->assertRedirect(route('list.AppearanceSettings.php', ['tab' => 'layout']))
            ->assertSessionHasNoErrors();

        $this->assertTrue($this->app->make(AppSettings::class)->get('layout.sidebar_collapse_labels'));

        $this->actingAs($user)
            ->get(route('list.AppearanceSettings.php', ['tab' => 'layout']))
            ->assertOk()
            ->assertSee('value="1" checked', false);

        $this->actingAs($user)
            ->get(route('view.Home.php'))
            ->assertOk()
            ->assertSee('data-sidebar-collapse-labels="true"', false)
            ->assertSee('sidebar-collapse-icon', false)
            ->assertSee('sidebar-settings-trigger', false)
            ->assertSee('<span class="sidebar-label">Settings</span>', false);

        $this->actingAs($user)
            ->put(route('update.AppearanceSettings.php'), [
                'section' => 'layout',
                'sidebar_collapse_labels' => '0',
            ])
            ->assertRedirect(route('list.AppearanceSettings.php', ['tab' => 'layout']))
            ->assertSessionHasNoErrors();

        $this->assertFalse($this->app->make(AppSettings::class)->get('layout.sidebar_collapse_labels'));

        $this->actingAs($user)
            ->get(route('view.Home.php'))
            ->assertOk()
            ->assertSee('data-sidebar-collapse-labels="false"', false);
    }

    /**
     * @param  array<string, int>  $permissions
     */
    private function makeUser(array $permissions, ?int $levelId = null): User
    {
        $user = User::factory()->create();

        if ($levelId === null) {
            $levelId = $this->levelSequence++;
            $system = System::query()->where('system_code', 'UAC')->firstOrFail();

            UserLevel::factory()->create([
                'user_level_id' => $levelId,
                'system_id' => $system->system_id,
            ]);

            foreach ($permissions as $table => $mask) {
                UserLevelPermission::factory()->create([
                    'user_level_id' => $levelId,
                    'table_name' => '{UAC}'.$table,
                    'permission' => $mask,
                ]);
            }
        }

        $system = System::query()->where('system_code', 'UAC')->firstOrFail();
        UserLevelAssignment::query()->create([
            'system_id' => $system->system_id,
            'user_id' => $user->getKey(),
            'user_level_id' => $levelId,
            'assigned_by' => $user->getKey(),
        ]);

        return $user;
    }
}
