<?php

namespace Tests\Feature\Services\Settings;

use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserPreference;
use App\Models\UserRole;
use App\Models\UserRoleAssignment;
use App\Services\Settings\AppSettings;
use App\Services\Settings\PreferenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PreferenceServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_set_rejects_unknown_keys_and_out_of_allow_list_values(): void
    {
        $user = User::factory()->create();
        $service = $this->app->make(PreferenceService::class);

        foreach ([
            [['unknown_key' => 'value'], 'preferences'],
            [['theme' => 'neon'], 'theme'],
            [['accent' => 'red'], 'accent'],
            [['density' => 'tiny'], 'density'],
            [['font_family' => 'comic-sans'], 'font_family'],
            [['text_sizes' => ['all' => 60]], 'text_sizes.all'],
            [['table_per_page' => 33], 'table_per_page'],
            [['landing_route' => 'admin.secret'], 'landing_route'],
        ] as [$payload, $errorKey]) {
            try {
                $service->set($user, $payload);
                $this->fail('Expected validation failure for key ['.$errorKey.'].');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey($errorKey, $exception->errors());
            }
        }

        $this->assertDatabaseCount('user_preferences', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_set_persists_merged_values_enforces_policy_and_audits_only_changes(): void
    {
        $actor = User::factory()->create();
        $user = User::factory()->create();

        $this->app->make(AppSettings::class)->putMany([
            'policy.allowed_accents' => ['sky', 'teal'],
            'policy.font_size_min' => 90,
            'policy.font_size_max' => 110,
        ], $actor);

        $service = $this->app->make(PreferenceService::class);

        $result = $service->set($user, [
            'theme' => 'dark',
            'accent' => 'sky',
            'density' => 'compact',
            'font_family' => 'mono',
            'text_sizes' => ['all' => 130],
            'high_contrast' => true,
            'table_per_page' => 40,
            'table_columns' => ['users' => ['name', 'email']],
            'dashboard_widgets' => ['levels' => false],
        ]);

        $this->assertSame('dark', $result['theme']);
        $this->assertSame('sky', $result['accent']);
        $this->assertSame('compact', $result['density']);
        $this->assertSame(110, $result['text_sizes']['all']);
        $this->assertTrue($result['high_contrast']);
        $this->assertSame(40, $result['table_per_page']);

        $stored = UserPreference::query()->where('user_id', $user->getKey())->sole();
        $this->assertSame(['name', 'email'], $stored->data['table_columns']['users']);
        $this->assertFalse($stored->data['dashboard_widgets']['levels']);

        $preferenceAudits = fn () => AuditLog::query()
            ->where('action', 'settings.changed')
            ->get()
            ->filter(fn (AuditLog $log): bool => ($log->new_values['key'] ?? null) === 'user.preferences')
            ->values();

        $audit = $preferenceAudits()->sole();
        $this->assertSame($user->getKey(), $audit->user_id);
        $this->assertSame('user.preferences', $audit->new_values['key']);
        $this->assertSame('dark', $audit->new_values['new']['theme']);
        $this->assertTrue($audit->new_values['new']['high_contrast']);
        $this->assertNotNull($audit->new_values['ip']);

        // Saving the same values again must not write another audit row.
        $service->set($user, ['theme' => 'dark', 'accent' => 'sky', 'text_sizes' => ['all' => 130]]);
        $this->assertCount(1, $preferenceAudits());

        // Column selections replace the stored list instead of merging indices.
        $service->set($user, ['table_columns' => ['users' => ['name']]]);
        $stored->refresh();
        $this->assertSame(['name'], $stored->data['table_columns']['users']);
    }

    public function test_set_sanitizes_against_locked_policy_before_saving(): void
    {
        $actor = User::factory()->create();
        $user = User::factory()->create();
        $role = UserRole::factory()->create();
        UserRoleAssignment::query()->create(['user_id' => $user->getKey(), 'role_id' => $role->role_id]);

        $this->app->make(AppSettings::class)->putMany([
            'policy.allow_customization' => false,
            'policy.forced_theme' => 'light',
        ], $actor);

        $result = $this->app->make(PreferenceService::class)->set($user, [
            'theme' => 'dark',
            'accent' => 'violet',
            'density' => 'spacious',
            'reduce_motion' => true,
        ]);

        $this->assertSame('light', $result['theme']);
        $this->assertSame('default', $result['accent']);
        $this->assertSame('comfortable', $result['density']);
        $this->assertFalse($result['reduce_motion']);

        $stored = UserPreference::query()->where('user_id', $user->getKey())->sole();
        $this->assertSame('light', $stored->data['theme']);
        $this->assertNotSame('dark', $stored->data['theme']);

        $audit = AuditLog::query()->where('action', 'settings.changed')->get()
            ->first(fn (AuditLog $log): bool => ($log->new_values['key'] ?? null) === 'user.preferences');
        $this->assertNotNull($audit);
        $this->assertSame('light', $audit->new_values['new']['theme']);
        $this->assertNotSame('dark', $audit->new_values['new']['theme']);
    }

    public function test_filter_known_drops_unrecognized_keys(): void
    {
        $service = $this->app->make(PreferenceService::class);

        $this->assertSame(
            ['theme' => 'dark', 'density' => 'compact'],
            $service->filterKnown(['theme' => 'dark', 'density' => 'compact', 'injected' => true]),
        );
    }

    public function test_app_settings_cache_is_invalidated_and_writes_are_audited(): void
    {
        $actor = User::factory()->create();
        $settings = $this->app->make(AppSettings::class);

        $this->assertSame('default', $settings->get('brand.default_accent'));
        $this->assertTrue($settings->boolean('policy.allow_customization'));

        $settings->put('brand.name', 'First Name', $actor, '198.51.100.4');
        $this->assertSame('First Name', $settings->get('brand.name'));
        $this->assertDatabaseHas('app_settings', ['key' => 'brand.name', 'updated_by' => $actor->getKey()]);

        $settings->put('brand.name', 'First Name', $actor);
        $this->assertSame(1, AuditLog::query()->where('action', 'settings.changed')->count());

        $settings->put('brand.name', 'Second Name', $actor);
        $this->assertSame('Second Name', $settings->get('brand.name'));

        $audits = AuditLog::query()->where('action', 'settings.changed')->orderBy('id')->get();
        $this->assertSame(2, $audits->count());
        $this->assertNull($audits->first()->old_values['old']);
        $this->assertSame('First Name', $audits->first()->new_values['new']);
        $this->assertSame('198.51.100.4', $audits->first()->new_values['ip']);
        $this->assertSame('First Name', $audits->last()->old_values['old']);
        $this->assertSame('Second Name', $audits->last()->new_values['new']);

        try {
            $settings->put('not.allowed', 'value', $actor);
            $this->fail('Expected unknown setting key rejection.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertStringContainsString('Unknown application setting key', $exception->getMessage());
        }

        $this->assertDatabaseMissing('app_settings', ['key' => 'not.allowed']);
        $this->assertSame('Second Name', AppSetting::query()->where('key', 'brand.name')->sole()->value);
    }
}
