<?php

namespace Tests\Feature\Http;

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
use App\Services\Settings\PreferenceService;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PreferencesControllerTest extends TestCase
{
    use RefreshDatabase;

    private int $levelSequence = 2000;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
    }

    public function test_guests_cannot_read_or_update_preferences(): void
    {
        $this->get(route('settings.preferences.show'))->assertRedirect(route('login'));
        $this->put(route('settings.preferences.update'), ['theme' => 'dark'])->assertRedirect(route('login'));

        $this->assertDatabaseCount('user_preferences', 0);
    }

    public function test_authenticated_user_can_read_and_update_preferences_with_policy_metadata(): void
    {
        $user = $this->makeUser(['Home.php' => Allow::VIEW->value]);

        $this->actingAs($user)
            ->getJson(route('settings.preferences.show'))
            ->assertOk()
            ->assertJsonPath('preferences.theme', 'system')
            ->assertJsonPath('preferences.accent', 'default')
            ->assertJsonPath('policy.customization_allowed', true)
            ->assertJsonPath('policy.forced_theme', null)
            ->assertJsonPath('policy.allowed_accents', ['default', 'violet', 'sky', 'teal', 'slate', 'light-green']);

        $this->actingAs($user)
            ->putJson(route('settings.preferences.update'), [
                'theme' => 'dark',
                'accent' => 'teal',
                'density' => 'compact',
                'font_family' => 'mono',
                'text_sizes' => ['all' => 110],
                'high_contrast' => true,
            ])
            ->assertOk()
            ->assertJsonPath('preferences.theme', 'dark')
            ->assertJsonPath('preferences.accent', 'teal')
            ->assertJsonPath('preferences.density', 'compact')
            ->assertJsonPath('preferences.font_family', 'mono')
            ->assertJsonPath('preferences.text_sizes.all', 110)
            ->assertJsonPath('preferences.high_contrast', true);

        $this->assertDatabaseHas('user_preferences', ['user_id' => $user->getKey()]);
        $this->assertSame(1, AuditLog::query()->where('action', 'settings.changed')->where('user_id', $user->getKey())->count());
    }

    public function test_update_rejects_unknown_keys_and_invalid_values_with_json_errors(): void
    {
        $user = $this->makeUser(['Home.php' => Allow::VIEW->value]);

        $this->actingAs($user)
            ->putJson(route('settings.preferences.update'), ['theme' => 'neon'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('theme');

        $this->actingAs($user)
            ->putJson(route('settings.preferences.update'), ['unknown_key' => 'value'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('preferences');

        $this->assertDatabaseCount('user_preferences', 0);
    }

    public function test_policy_locks_are_enforced_in_api_and_server_rendered_html(): void
    {
        $user = $this->makeUser(['Home.php' => Allow::VIEW->value]);
        $role = UserRole::factory()->create();
        UserRoleAssignment::query()->create(['user_id' => $user->getKey(), 'role_id' => $role->role_id]);

        RoleThemePolicy::query()->create([
            'role_id' => $role->role_id,
            'allow_customization' => true,
            'forced_theme' => 'dark',
            'allowed_accents' => ['teal'],
            'font_size_min' => 105,
            'font_size_max' => 115,
        ]);

        UserPreference::query()->create([
            'user_id' => $user->getKey(),
            'data' => ['theme' => 'light', 'accent' => 'violet', 'text_sizes' => ['all' => 140]],
        ]);

        $this->actingAs($user)
            ->getJson(route('settings.preferences.show'))
            ->assertOk()
            ->assertJsonPath('preferences.theme', 'dark')
            ->assertJsonPath('preferences.accent', 'teal')
            ->assertJsonPath('preferences.text_sizes.all', 115)
            ->assertJsonPath('policy.forced_theme', 'dark')
            ->assertJsonPath('policy.allowed_accents', ['teal'])
            ->assertJsonPath('policy.font_size_min', 105)
            ->assertJsonPath('policy.font_size_max', 115);

        $response = $this->actingAs($user)->get(route('view.Home.php'));

        $response->assertOk()
            ->assertSee('class="dark"', false)
            ->assertSee('data-accent="teal"', false)
            ->assertSee('data-density="comfortable"', false)
            ->assertSee('data-font="sans"', false)
            ->assertSee('data-accent-option="teal"', false)
            ->assertDontSee('data-accent-option="violet"', false)
            ->assertSee('aria-disabled="true"', false);
    }

    public function test_customization_disabled_hides_the_theme_card(): void
    {
        $user = $this->makeUser(['Home.php' => Allow::VIEW->value]);
        $role = UserRole::factory()->create();
        UserRoleAssignment::query()->create(['user_id' => $user->getKey(), 'role_id' => $role->role_id]);
        RoleThemePolicy::query()->create([
            'role_id' => $role->role_id,
            'allow_customization' => false,
        ]);

        $this->actingAs($user)
            ->get(route('view.Home.php'))
            ->assertOk()
            ->assertDontSee('data-theme-panel', false);
    }

    public function test_saved_table_preferences_drive_the_users_directory_and_query_override_still_wins(): void
    {
        $admin = $this->makeUser([], UserLevel::ADMIN_ID);
        $hidden = User::factory()->create(['name' => 'Hidden Person', 'email' => 'hidden.user@example.com']);
        $visible = User::factory()->create(['name' => 'Visible Person', 'email' => 'visible.user@example.com']);

        $this->app->make(PreferenceService::class)->set($admin, [
            'table_per_page' => 40,
            'table_columns' => ['users' => ['name']],
        ]);

        $this->actingAs($admin)
            ->get(route('list.users'))
            ->assertOk()
            ->assertViewHas('perPage', 40)
            ->assertSee('Visible Person')
            ->assertSee('Hidden Person')
            ->assertDontSee($hidden->email)
            ->assertDontSee($visible->email);

        $this->actingAs($admin)
            ->get(route('list.users', ['per_page' => 60]))
            ->assertOk()
            ->assertViewHas('perPage', 60);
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
