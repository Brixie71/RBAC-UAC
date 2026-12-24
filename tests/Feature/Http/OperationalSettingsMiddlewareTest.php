<?php

namespace Tests\Feature\Http;

use App\Models\AuditLog;
use App\Models\System;
use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserLevelPermission;
use App\Services\Authorization\Allow;
use App\Services\Settings\AppSettings;
use App\Services\Settings\OperationalSettings;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OperationalSettingsMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    private int $levelSequence = 5000;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
    }

    public function test_operational_defaults_validation_and_omitted_boolean_preservation(): void
    {
        $service = $this->app->make(OperationalSettings::class);

        $defaults = $service->all();
        $this->assertSame(120, $defaults['session_timeout_minutes']);
        $this->assertSame(60, $defaults['idle_warning_seconds']);
        $this->assertSame(12, $defaults['password_min_length']);
        $this->assertTrue($defaults['password_require_mixed_case']);
        $this->assertTrue($defaults['password_require_number']);
        $this->assertTrue($defaults['password_require_symbol']);
        $this->assertNull($defaults['maintenance_message']);

        $actor = User::factory()->create();

        $updated = $service->update([
            'session_timeout_minutes' => 30,
            'idle_warning_seconds' => 20,
            'password_min_length' => 10,
            'password_require_mixed_case' => false,
            'password_require_number' => true,
            'password_require_symbol' => false,
            'maintenance_message' => '  Scheduled maintenance  ',
        ], $actor);

        $this->assertSame(30, $updated['session_timeout_minutes']);
        $this->assertSame(20, $updated['idle_warning_seconds']);
        $this->assertSame(10, $updated['password_min_length']);
        $this->assertFalse($updated['password_require_mixed_case']);
        $this->assertTrue($updated['password_require_number']);
        $this->assertFalse($updated['password_require_symbol']);
        $this->assertSame('Scheduled maintenance', $updated['maintenance_message']);

        $preserved = $service->update([
            'session_timeout_minutes' => 45,
            'idle_warning_seconds' => 25,
            'password_min_length' => 11,
        ], $actor);

        $this->assertFalse($preserved['password_require_mixed_case']);
        $this->assertTrue($preserved['password_require_number']);
        $this->assertFalse($preserved['password_require_symbol']);
        $this->assertSame(45, $preserved['session_timeout_minutes']);

        $this->assertGreaterThan(0, AuditLog::query()->where('action', 'settings.changed')->count());

        foreach ([
            ['session_timeout_minutes' => 4, 'idle_warning_seconds' => 60, 'password_min_length' => 12],
            ['session_timeout_minutes' => 481, 'idle_warning_seconds' => 60, 'password_min_length' => 12],
            ['session_timeout_minutes' => 60, 'idle_warning_seconds' => 9, 'password_min_length' => 12],
            ['session_timeout_minutes' => 60, 'idle_warning_seconds' => 301, 'password_min_length' => 12],
            ['session_timeout_minutes' => 60, 'idle_warning_seconds' => 60, 'password_min_length' => 7],
            ['session_timeout_minutes' => 60, 'idle_warning_seconds' => 60, 'password_min_length' => 65],
        ] as $invalid) {
            try {
                $service->update($invalid, $actor);
                $this->fail('Expected invalid operational settings to be rejected.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_maintenance_message_returns_503_to_non_admins_and_allows_admins_and_login(): void
    {
        $admin = $this->makeUser([], UserLevel::ADMIN_ID);
        $regular = $this->makeUser(['Home.php' => Allow::VIEW->value]);

        $this->app->make(AppSettings::class)->put('operations.maintenance_message', 'Down for scheduled upgrades.', $admin);
        // Ensure the cached settings snapshot reflects the update before requests.
        $this->app->make(AppSettings::class)->clearCache();

        $this->actingAs($regular)
            ->get(route('view.Home.php'))
            ->assertStatus(503)
            ->assertSee('Scheduled maintenance')
            ->assertSee('Down for scheduled upgrades.');

        $this->actingAs($regular)
            ->getJson(route('view.Home.php'))
            ->assertStatus(503)
            ->assertJsonPath('message', 'Down for scheduled upgrades.');

        $this->actingAs($admin)
            ->get(route('view.Home.php'))
            ->assertOk()
            ->assertDontSee('Down for scheduled upgrades.');

        auth()->logout();

        $this->get(route('login'))->assertOk();

        $this->get(route('view.Home.php'))->assertRedirect(route('login'));
    }

    public function test_idle_sessions_expire_and_heartbeat_refreshes_activity(): void
    {
        $user = $this->makeUser(['Home.php' => Allow::VIEW->value]);

        $this->app->make(AppSettings::class)->putMany([
            'operations.session_timeout_minutes' => 5,
            'operations.idle_warning_seconds' => 20,
        ], $user);

        $expiredAt = microtime(true) - 350;

        $this->actingAs($user)
            ->withSession(['uac.last_activity_at' => $expiredAt])
            ->get(route('view.Home.php'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Your session expired due to inactivity. Please sign in again.');

        $this->assertGuest();
        $this->assertSame(5, config('session.lifetime'));

        $this->actingAs($user)
            ->withSession(['uac.last_activity_at' => $expiredAt])
            ->getJson(route('notifications.feed'))
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Your session expired due to inactivity.');

        $activeAt = microtime(true) - 60;

        $response = $this->actingAs($user)
            ->withSession(['uac.last_activity_at' => $activeAt])
            ->postJson(route('session.heartbeat'));

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('timeout_minutes', 5);

        $refreshed = session('uac.last_activity_at');
        $this->assertIsNumeric($refreshed);
        $this->assertGreaterThan($activeAt, (float) $refreshed);

        $this->actingAs($user)
            ->withSession(['uac.last_activity_at' => microtime(true) - 30])
            ->get(route('view.Home.php'))
            ->assertOk();
    }

    public function test_password_rules_summary_is_not_rendered_on_login(): void
    {
        $actor = User::factory()->create();

        $this->app->make(OperationalSettings::class)->update([
            'session_timeout_minutes' => 35,
            'idle_warning_seconds' => 45,
            'password_min_length' => 10,
            'password_require_mixed_case' => false,
            'password_require_number' => true,
            'password_require_symbol' => false,
            'maintenance_message' => null,
        ], $actor);

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Password policy:')
            ->assertDontSee('Use at least 10 characters including a number.');

        $this->assertSame(35, config('session.lifetime'));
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
