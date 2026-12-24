<?php

namespace Tests\Feature\Services\Theme;

use App\Models\AuditLog;
use App\Models\RoleThemePolicy;
use App\Models\User;
use App\Models\UserPreference;
use App\Models\UserRole;
use App\Models\UserRoleAssignment;
use App\Services\Settings\AppSettings;
use App\Services\Settings\PreferenceService;
use App\Services\Theme\ThemePolicyService;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ThemePolicyServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
    }

    public function test_defaults_apply_without_policy_or_preferences(): void
    {
        $service = $this->app->make(ThemePolicyService::class);
        $user = User::factory()->create();

        $context = $service->contextFor($user);

        $this->assertSame('system', $context['preferences']['theme']);
        $this->assertSame('default', $context['preferences']['accent']);
        $this->assertSame('comfortable', $context['preferences']['density']);
        $this->assertSame(['all' => 100, 'button' => 100, 'input' => 100, 'table' => 100], $context['preferences']['text_sizes']);
        $this->assertTrue($context['customization_allowed']);
        $this->assertNull($context['forced_theme']);
        $this->assertFalse($context['brand_enabled']);
        $this->assertSame(
            ['default', 'violet', 'sky', 'teal', 'slate', 'light-green'],
            $context['allowed_accents'],
        );
        $this->assertSame([80, 150], [$context['font_size_min'], $context['font_size_max']]);
    }

    public function test_role_policy_locks_theme_restricts_accents_and_clamps_font_sizes(): void
    {
        $user = User::factory()->create();
        $role = UserRole::factory()->create();
        UserRoleAssignment::query()->create(['user_id' => $user->getKey(), 'role_id' => $role->role_id]);

        RoleThemePolicy::query()->create([
            'role_id' => $role->role_id,
            'allow_customization' => true,
            'forced_theme' => 'dark',
            'allowed_accents' => ['teal'],
            'font_size_min' => 110,
            'font_size_max' => 120,
            'default_theme' => 'light',
        ]);

        UserPreference::query()->create([
            'user_id' => $user->getKey(),
            'data' => [
                'theme' => 'light',
                'accent' => 'violet',
                'text_sizes' => ['all' => 90, 'button' => 130, 'input' => 115, 'table' => 150],
            ],
        ]);

        $service = $this->app->make(ThemePolicyService::class);
        $context = $service->contextFor($user->fresh());

        $this->assertSame('dark', $context['preferences']['theme']);
        $this->assertSame('teal', $context['preferences']['accent']);
        $this->assertSame(['all' => 110, 'button' => 120, 'input' => 115, 'table' => 120], $context['preferences']['text_sizes']);
        $this->assertSame('dark', $context['forced_theme']);
        $this->assertSame(['dark'], $context['allowed_themes']);
        $this->assertSame(['teal'], $context['allowed_accents']);
        $this->assertSame([110, 120], [$context['font_size_min'], $context['font_size_max']]);
    }

    public function test_global_policy_locks_customization_and_filters_allowed_accents(): void
    {
        $settings = $this->app->make(AppSettings::class);
        $actor = User::factory()->create();
        $settings->putMany([
            'policy.allow_customization' => false,
            'policy.forced_theme' => 'light',
            'policy.allowed_accents' => ['default', 'sky'],
            'policy.font_size_min' => 95,
            'policy.font_size_max' => 105,
        ], $actor);

        $user = User::factory()->create();
        UserPreference::query()->create([
            'user_id' => $user->getKey(),
            'data' => [
                'theme' => 'dark',
                'accent' => 'violet',
                'density' => 'compact',
                'font_family' => 'mono',
                'reduce_motion' => true,
                'high_contrast' => true,
                'text_sizes' => ['all' => 140],
            ],
        ]);

        $service = $this->app->make(ThemePolicyService::class);
        $context = $service->contextFor($user->fresh());

        $prefs = $context['preferences'];
        $this->assertFalse($context['customization_allowed']);
        $this->assertSame('light', $prefs['theme']);
        $this->assertSame('default', $prefs['accent']);
        $this->assertSame('comfortable', $prefs['density']);
        $this->assertSame('sans', $prefs['font_family']);
        $this->assertFalse($prefs['reduce_motion']);
        $this->assertFalse($prefs['high_contrast']);
        $this->assertSame(['all' => 100, 'button' => 100, 'input' => 100, 'table' => 100], $prefs['text_sizes']);
        $this->assertSame(['default', 'sky'], $context['allowed_accents']);
        $this->assertSame([95, 105], [$context['font_size_min'], $context['font_size_max']]);
    }

    public function test_role_policy_overrides_global_policy_and_audits_changes(): void
    {
        $actor = User::factory()->create();
        $role = UserRole::factory()->create();
        $service = $this->app->make(ThemePolicyService::class);

        $service->updateGlobalPolicy([
            'allow_customization' => true,
            'forced_theme' => 'system',
            'allowed_accents' => ['default', 'teal'],
            'font_size_min' => 90,
            'font_size_max' => 140,
            'default_theme_per_role' => [(string) $role->role_id => 'light'],
        ], $actor, '203.0.113.10');

        $globalAudits = AuditLog::query()->where('action', 'settings.changed')->get();
        $this->assertTrue($globalAudits->contains(
            fn (AuditLog $log): bool => ($log->new_values['key'] ?? null) === 'policy.forced_theme',
        ));
        $this->assertSame('203.0.113.10', $globalAudits->first()->new_values['ip']);

        $service->updateRolePolicies([$role->role_id => [
            'allow_customization' => true,
            'forced_theme' => 'dark',
            'allowed_accents' => ['teal'],
            'font_size_min' => 110,
            'font_size_max' => 125,
            'default_theme' => 'light',
        ]], $actor, '203.0.113.11');

        $policy = RoleThemePolicy::query()->where('role_id', $role->role_id)->sole();
        $this->assertSame('dark', $policy->forced_theme);
        $this->assertSame(['teal'], $policy->allowed_accents);
        $this->assertSame(110, $policy->font_size_min);

        $roleAudit = AuditLog::query()
            ->where('action', 'settings.changed')
            ->get()
            ->first(fn (AuditLog $log): bool => ($log->new_values['key'] ?? null) === 'role_theme_policy.'.$role->role_id);
        $this->assertNotNull($roleAudit);
        $this->assertSame($actor->getKey(), $roleAudit->user_id);
        $this->assertSame('203.0.113.11', $roleAudit->new_values['ip']);

        $user = User::factory()->create();
        UserRoleAssignment::query()->create(['user_id' => $user->getKey(), 'role_id' => $role->role_id]);
        UserPreference::query()->create([
            'user_id' => $user->getKey(),
            'data' => ['accent' => 'violet', 'text_sizes' => ['all' => 80]],
        ]);

        $context = $service->contextFor($user->fresh());
        $this->assertSame('dark', $context['preferences']['theme']);
        $this->assertSame('teal', $context['preferences']['accent']);
        $this->assertSame(110, $context['preferences']['text_sizes']['all']);
    }

    public function test_brand_accent_is_only_available_when_a_custom_color_is_set(): void
    {
        $service = $this->app->make(ThemePolicyService::class);
        $user = User::factory()->create();
        UserPreference::query()->create([
            'user_id' => $user->getKey(),
            'data' => ['accent' => 'brand'],
        ]);

        $before = $service->contextFor($user->fresh());
        $this->assertFalse($before['brand_enabled']);
        $this->assertNotContains('brand', $before['allowed_accents']);
        $this->assertSame('default', $before['preferences']['accent']);

        $this->app->make(AppSettings::class)->put('brand.custom_color', '#0ea5e9', $user);
        $this->app->make(AppSettings::class)->put('brand.default_accent', 'brand', $user);

        $after = $service->contextFor($user->fresh());
        $this->assertTrue($after['brand_enabled']);
        $this->assertSame('#0ea5e9', $after['brand_color']);
        $this->assertContains('brand', $after['allowed_accents']);
        $this->assertSame('Brand', $after['accent_labels']['brand']);
        $this->assertSame('brand', $after['preferences']['accent']);
    }

    public function test_menu_and_dashboard_configuration_merges_global_role_and_user(): void
    {
        $actor = User::factory()->create();
        $user = User::factory()->create();
        $role = UserRole::factory()->create();
        UserRoleAssignment::query()->create(['user_id' => $user->getKey(), 'role_id' => $role->role_id]);

        $this->app->make(AppSettings::class)->putMany([
            'layout.menu_items' => [
                'home' => ['visible' => false, 'order' => 99],
            ],
            'layout.dashboard_widgets' => [
                'administration' => false,
            ],
        ], $actor);

        RoleThemePolicy::query()->create([
            'role_id' => $role->role_id,
            'menu_items' => ['users' => ['visible' => true, 'order' => 5]],
            'dashboard_widgets' => ['levels' => false],
        ]);

        $this->app->make(PreferenceService::class)->set($user, [
            'dashboard_widgets' => ['role' => false],
        ]);

        $service = $this->app->make(ThemePolicyService::class);
        $user = $user->fresh();

        $menu = $service->menuConfiguration($user);
        $this->assertFalse($menu['home']['visible']);
        $this->assertSame(99, $menu['home']['order']);
        $this->assertSame(5, $menu['users']['order']);
        $this->assertSame(20, $menu['profile']['order']);

        $widgets = $service->dashboardConfiguration($user);
        $this->assertFalse($widgets['administration']);
        $this->assertFalse($widgets['levels']);
        $this->assertFalse($widgets['role']);
    }

    public function test_update_role_policies_rejects_unknown_roles_and_skips_empty_policies(): void
    {
        $actor = User::factory()->create();
        $service = $this->app->make(ThemePolicyService::class);

        try {
            $service->updateRolePolicies([999999 => ['forced_theme' => 'dark']], $actor);
            $this->fail('Expected unknown role validation failure.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        $role = UserRole::factory()->create();
        $service->updateRolePolicies([$role->role_id => [
            'allow_customization' => null,
            'forced_theme' => null,
            'allowed_accents' => null,
            'font_size_min' => null,
            'font_size_max' => null,
            'default_theme' => null,
            'menu_items' => [],
            'dashboard_widgets' => [],
        ]], $actor);

        $this->assertDatabaseCount('role_theme_policies', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }
}
