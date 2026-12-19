<?php

namespace Tests\Feature\Services\Settings;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Settings\AccountLinkExpirationSettings;
use App\Services\Settings\EmailVerificationGate;
use App\Services\Settings\EmailVerificationLimitSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SystemSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_expiration_settings_return_spec_defaults_without_rows(): void
    {
        $settings = $this->app->make(AccountLinkExpirationSettings::class);

        $this->assertSame(15, $settings->getMinutes(AccountLinkExpirationSettings::KEY_INVITATION_LINK));
        $this->assertSame(15, $settings->getMinutes(AccountLinkExpirationSettings::KEY_RECOVERY_CODE));
        $this->assertSame(5, $settings->getMinutes(AccountLinkExpirationSettings::KEY_EMAIL_VERIFICATION));
        $this->assertSame([
            AccountLinkExpirationSettings::KEY_INVITATION_LINK => 15,
            AccountLinkExpirationSettings::KEY_RECOVERY_CODE => 15,
            AccountLinkExpirationSettings::KEY_EMAIL_VERIFICATION => 5,
        ], $settings->all());
        $this->assertDatabaseCount('system_settings', 0);
    }

    public function test_expiration_settings_update_persists_and_audits_only_on_change(): void
    {
        $actor = User::factory()->create();
        $settings = $this->app->make(AccountLinkExpirationSettings::class);

        $result = $settings->update(AccountLinkExpirationSettings::KEY_INVITATION_LINK, 30, $actor);

        $this->assertSame(30, $result);
        $this->assertSame(30, $settings->getMinutes(AccountLinkExpirationSettings::KEY_INVITATION_LINK));
        $this->assertDatabaseHas('system_settings', [
            'setting_key' => AccountLinkExpirationSettings::KEY_INVITATION_LINK,
            'setting_value' => '30',
        ]);

        $audits = AuditLog::query()->where('action', 'settings.changed')->get();
        $this->assertCount(1, $audits);
        $this->assertSame($actor->getKey(), $audits->first()->user_id);
        $this->assertSame(['setting_key' => AccountLinkExpirationSettings::KEY_INVITATION_LINK, 'setting_value' => '15'], $audits->first()->old_values);
        $this->assertSame(['setting_key' => AccountLinkExpirationSettings::KEY_INVITATION_LINK, 'setting_value' => '30'], $audits->first()->new_values);

        $settings->update(AccountLinkExpirationSettings::KEY_INVITATION_LINK, 30, $actor);

        $this->assertDatabaseCount('system_settings', 1);
        $this->assertSame(1, AuditLog::query()->where('action', 'settings.changed')->count());
    }

    public function test_expiration_settings_enforce_each_key_range(): void
    {
        $settings = $this->app->make(AccountLinkExpirationSettings::class);

        foreach ([
            AccountLinkExpirationSettings::KEY_INVITATION_LINK => [0, 61],
            AccountLinkExpirationSettings::KEY_RECOVERY_CODE => [0, 31],
            AccountLinkExpirationSettings::KEY_EMAIL_VERIFICATION => [0, 61],
        ] as $key => $invalidValues) {
            foreach ($invalidValues as $value) {
                try {
                    $settings->update($key, $value, null);
                    $this->fail("Expected [{$key}] to reject value [{$value}].");
                } catch (ValidationException) {
                    $this->addToAssertionCount(1);
                }
            }
        }

        $this->assertDatabaseCount('system_settings', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_expiration_settings_accept_their_bounds(): void
    {
        $settings = $this->app->make(AccountLinkExpirationSettings::class);

        $settings->update(AccountLinkExpirationSettings::KEY_INVITATION_LINK, 1, null);
        $settings->update(AccountLinkExpirationSettings::KEY_RECOVERY_CODE, 30, null);
        $settings->update(AccountLinkExpirationSettings::KEY_EMAIL_VERIFICATION, 60, null);

        $this->assertSame(1, $settings->getMinutes(AccountLinkExpirationSettings::KEY_INVITATION_LINK));
        $this->assertSame(30, $settings->getMinutes(AccountLinkExpirationSettings::KEY_RECOVERY_CODE));
        $this->assertSame(60, $settings->getMinutes(AccountLinkExpirationSettings::KEY_EMAIL_VERIFICATION));
    }

    public function test_limit_settings_default_runtime_switch_off_and_ip_limit_ten(): void
    {
        $settings = $this->app->make(EmailVerificationLimitSettings::class);

        $this->assertSame(10, $settings->getIpHourlyLimit());
        $this->assertFalse($settings->isRuntimeEnabled());
        $this->assertDatabaseCount('system_settings', 0);
    }

    public function test_limit_settings_update_ip_limit_and_runtime_switch_with_audit_on_change(): void
    {
        $actor = User::factory()->create();
        $settings = $this->app->make(EmailVerificationLimitSettings::class);

        $this->assertSame(25, $settings->updateIpHourlyLimit(25, $actor));
        $this->assertTrue($settings->setRuntimeEnabled(true, $actor));

        $this->assertSame(25, $settings->getIpHourlyLimit());
        $this->assertTrue($settings->isRuntimeEnabled());
        $this->assertDatabaseHas('system_settings', [
            'setting_key' => EmailVerificationLimitSettings::KEY_IP_HOURLY_LIMIT,
            'setting_value' => '25',
        ]);
        $this->assertDatabaseHas('system_settings', [
            'setting_key' => EmailVerificationLimitSettings::KEY_ENABLED,
            'setting_value' => '1',
        ]);

        $this->assertSame(2, AuditLog::query()->where('action', 'settings.changed')->count());

        $settings->updateIpHourlyLimit(25, $actor);
        $settings->setRuntimeEnabled(true, $actor);

        $this->assertSame(2, AuditLog::query()->where('action', 'settings.changed')->count());

        $this->assertFalse($settings->setRuntimeEnabled(false, $actor));
        $this->assertFalse($settings->isRuntimeEnabled());
        $this->assertSame(3, AuditLog::query()->where('action', 'settings.changed')->count());
    }

    public function test_ip_limit_must_be_between_one_and_one_hundred(): void
    {
        $settings = $this->app->make(EmailVerificationLimitSettings::class);

        foreach ([0, 101] as $value) {
            try {
                $settings->updateIpHourlyLimit($value, null);
                $this->fail("Expected IP limit to reject value [{$value}].");
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertDatabaseCount('system_settings', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_gate_requires_both_config_switch_and_runtime_setting(): void
    {
        $gate = $this->app->make(EmailVerificationGate::class);

        config(['uac.email_verification.enabled' => false]);
        $this->assertFalse($gate->isConfigEnabled());
        $this->assertFalse($gate->isEnabled());

        $this->app->make(EmailVerificationLimitSettings::class)->setRuntimeEnabled(true, null);
        $this->assertFalse($gate->isEnabled());

        config(['uac.email_verification.enabled' => true]);
        $this->assertTrue($gate->isConfigEnabled());
        $this->assertTrue($gate->isEnabled());

        $this->app->make(EmailVerificationLimitSettings::class)->setRuntimeEnabled(false, null);
        $this->assertFalse($gate->isEnabled());
    }

    public function test_audit_logger_strips_sensitive_keys_recursively(): void
    {
        $actor = User::factory()->create();
        $subject = User::factory()->create();

        $log = $this->app->make(AuditLogger::class)->log(
            $actor,
            $subject,
            'account.test',
            [
                'password' => 'secret-password',
                'keep' => 'old',
                'nested' => [
                    'token' => 'raw-token',
                    'recovery_code' => 'ABCD-EFGH',
                    'secret' => 'totp-secret',
                    'remember_token' => 'remember',
                    'safe' => 'value',
                ],
            ],
            ['new' => 'value', 'password_confirmation' => 'secret-password'],
            'Test description',
        );

        $this->assertSame($actor->getKey(), $log->user_id);
        $this->assertSame($subject::class, $log->subject_type);
        $this->assertSame($subject->getKey(), $log->subject_id);
        $this->assertSame('account.test', $log->action);
        $this->assertSame('Test description', $log->description);
        $this->assertSame([
            'keep' => 'old',
            'nested' => ['safe' => 'value'],
        ], $log->old_values);
        $this->assertSame(['new' => 'value'], $log->new_values);
    }
}
