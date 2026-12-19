<?php

namespace Tests\Feature\Http;

use App\Models\AuditLog;
use App\Models\System;
use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserLevelPermission;
use App\Services\Authorization\Allow;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmailVerificationSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
        $this->levelSequence = 1000;
    }

    private int $levelSequence;

    public function test_page_requires_list_permission_and_redirects_with_flash(): void
    {
        $user = $this->makeUser(['Home.php' => Allow::VIEW->value]);

        $this->actingAs($user)
            ->get(route('list.EmailVerification.php'))
            ->assertRedirect(route('view.Home.php'))
            ->assertSessionHas('error', 'You do not have permission to access this page.');

        $denied = $this->makeUser(['Home.php' => Allow::EXPORT->value]);

        $this->actingAs($denied)
            ->get(route('list.EmailVerification.php'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
    }

    public function test_update_requires_edit_permission(): void
    {
        $user = $this->makeUser([
            'Home.php' => Allow::VIEW->value,
            'EmailVerification.php' => Allow::LIST->value,
        ]);

        $this->actingAs($user)
            ->put(route('update.EmailVerification.php'), [
                'email_verification_enabled' => '1',
                'invitation_link_expiration_minutes' => 30,
                'recovery_code_expiration_minutes' => 20,
                'email_verification_expiration_minutes' => 45,
                'email_verification_ip_hourly_limit' => 25,
            ])
            ->assertRedirect(route('list.EmailVerification.php'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('system_settings', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_admin_level_can_view_and_update_the_page(): void
    {
        $admin = $this->makeUser([], UserLevel::ADMIN_ID);

        $this->actingAs($admin)
            ->get(route('list.EmailVerification.php'))
            ->assertOk()
            ->assertSee('Email Verification');
    }

    public function test_page_shows_fields_and_locked_notice_when_config_switch_is_off(): void
    {
        config(['uac.email_verification.enabled' => false]);
        $user = $this->makeUser([
            'Home.php' => Allow::VIEW->value,
            'EmailVerification.php' => Allow::LIST->value,
        ]);

        $this->actingAs($user)
            ->get(route('list.EmailVerification.php'))
            ->assertOk()
            ->assertSee('Email Verification')
            ->assertSee(route('update.EmailVerification.php'), false)
            ->assertSee('name="email_verification_enabled"', false)
            ->assertSee('name="invitation_link_expiration_minutes"', false)
            ->assertSee('name="recovery_code_expiration_minutes"', false)
            ->assertSee('name="email_verification_expiration_minutes"', false)
            ->assertSee('name="email_verification_ip_hourly_limit"', false)
            ->assertSee('15')
            ->assertSee('5')
            ->assertSee('10')
            ->assertSee('UAC_EMAIL_VERIFICATION_ENABLED')
            ->assertSee('Save');
    }

    public function test_page_hides_locked_notice_when_config_switch_is_on(): void
    {
        config(['uac.email_verification.enabled' => true]);
        $user = $this->makeUser([
            'Home.php' => Allow::VIEW->value,
            'EmailVerification.php' => Allow::LIST->value,
        ]);

        $this->actingAs($user)
            ->get(route('list.EmailVerification.php'))
            ->assertOk()
            ->assertDontSee('UAC_EMAIL_VERIFICATION_ENABLED');
    }

    public function test_authorized_user_can_update_all_settings_and_audit_changes(): void
    {
        config(['uac.email_verification.enabled' => true]);
        $user = $this->makeUser([
            'Home.php' => Allow::VIEW->value,
            'EmailVerification.php' => Allow::LIST->value | Allow::EDIT->value,
        ]);

        $this->actingAs($user)
            ->put(route('update.EmailVerification.php'), [
                'email_verification_enabled' => '1',
                'invitation_link_expiration_minutes' => 30,
                'recovery_code_expiration_minutes' => 20,
                'email_verification_expiration_minutes' => 45,
                'email_verification_ip_hourly_limit' => 25,
            ])
            ->assertRedirect(route('list.EmailVerification.php'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        foreach ([
            'accounts.email_verification_enabled' => '1',
            'accounts.invitation_link_expiration_minutes' => '30',
            'accounts.recovery_code_expiration_minutes' => '20',
            'accounts.email_verification_expiration_minutes' => '45',
            'accounts.email_verification_ip_hourly_limit' => '25',
        ] as $key => $value) {
            $this->assertDatabaseHas('system_settings', [
                'setting_key' => $key,
                'setting_value' => $value,
            ]);
        }

        $this->assertSame(5, AuditLog::query()->where('action', 'settings.changed')->count());
        $this->assertSame($user->getKey(), AuditLog::query()->where('action', 'settings.changed')->first()->user_id);
    }

    public function test_update_can_disable_the_runtime_toggle(): void
    {
        $user = $this->makeUser([
            'Home.php' => Allow::VIEW->value,
            'EmailVerification.php' => Allow::LIST->value | Allow::EDIT->value,
        ]);

        $this->actingAs($user)
            ->put(route('update.EmailVerification.php'), [
                'email_verification_enabled' => '0',
                'invitation_link_expiration_minutes' => 15,
                'recovery_code_expiration_minutes' => 15,
                'email_verification_expiration_minutes' => 5,
                'email_verification_ip_hourly_limit' => 10,
            ])
            ->assertRedirect(route('list.EmailVerification.php'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('system_settings', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_update_validates_each_setting_range(): void
    {
        $user = $this->makeUser([
            'Home.php' => Allow::VIEW->value,
            'EmailVerification.php' => Allow::LIST->value | Allow::EDIT->value,
        ]);

        $invalidCases = [
            'invitation_link_expiration_minutes' => [0, 61],
            'recovery_code_expiration_minutes' => [0, 31],
            'email_verification_expiration_minutes' => [0, 61],
            'email_verification_ip_hourly_limit' => [0, 101],
        ];

        foreach ($invalidCases as $field => $values) {
            foreach ($values as $value) {
                $this->actingAs($user)
                    ->put(route('update.EmailVerification.php'), [
                        'email_verification_enabled' => '1',
                        'invitation_link_expiration_minutes' => 15,
                        'recovery_code_expiration_minutes' => 15,
                        'email_verification_expiration_minutes' => 5,
                        'email_verification_ip_hourly_limit' => 10,
                        $field => $value,
                    ])
                    ->assertSessionHasErrors($field);
            }
        }

        $this->assertDatabaseCount('system_settings', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_sidebar_link_is_visible_with_list_and_hidden_without(): void
    {
        $allowed = $this->makeUser([
            'Home.php' => Allow::VIEW->value,
            'EmailVerification.php' => Allow::LIST->value,
        ]);
        $denied = $this->makeUser(['Home.php' => Allow::VIEW->value]);

        $this->actingAs($allowed)
            ->get(route('view.Home.php'))
            ->assertOk()
            ->assertSee(route('list.EmailVerification.php'), false)
            ->assertSee('Email Verification');

        $this->actingAs($denied)
            ->get(route('view.Home.php'))
            ->assertOk()
            ->assertDontSee(route('list.EmailVerification.php'), false);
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
