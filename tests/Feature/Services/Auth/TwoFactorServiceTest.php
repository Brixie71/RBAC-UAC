<?php

namespace Tests\Feature\Services\Auth;

use App\Models\User;
use App\Services\Auth\TwoFactorAuthenticator;
use App\Services\Auth\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TwoFactorServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_begin_setup_stores_encrypted_secret_and_hashed_recovery_codes(): void
    {
        $user = User::factory()->create();
        $service = app(TwoFactorService::class);

        $result = $service->beginSetup($user);
        $record = $result['record'];

        $this->assertSame($user->id, $record->user_id);
        $this->assertNull($record->confirmed_at);
        $this->assertCount(10, $result['backup_codes']);

        $raw = DB::table('user_two_factor_authentications')->where('user_id', $user->id)->first();
        $this->assertNotSame($record->secret, $raw->secret);
        $this->assertStringNotContainsString($result['backup_codes'][0], $raw->recovery_codes);

        $storedHashes = $record->fresh()->recovery_codes;
        $this->assertCount(10, $storedHashes);

        foreach ($result['backup_codes'] as $index => $code) {
            $this->assertTrue(Hash::check($code, $storedHashes[$index]));
        }
    }

    public function test_has_confirmed_is_false_before_confirmation_and_true_after(): void
    {
        $this->travelTo(Carbon::createFromTimestamp(1111111109));
        $user = User::factory()->create();
        $service = app(TwoFactorService::class);
        $authenticator = app(TwoFactorAuthenticator::class);

        $result = $service->beginSetup($user);
        $this->assertFalse($service->hasConfirmed($user));

        $code = $authenticator->currentCode($result['record']->secret, now()->timestamp);
        $this->assertTrue($service->confirmSetup($user, $code));
        $this->assertTrue($service->hasConfirmed($user));

        $record = $result['record']->fresh();
        $this->assertNotNull($record->confirmed_at);
        $this->assertSame(intdiv(1111111109, 30), $record->last_used_timestep);
    }

    public function test_confirm_setup_rejects_invalid_code_and_requires_pending_record(): void
    {
        $this->travelTo(Carbon::createFromTimestamp(1111111109));
        $user = User::factory()->create();
        $service = app(TwoFactorService::class);

        $this->assertFalse($service->confirmSetup($user, '000000'));

        $result = $service->beginSetup($user);

        $this->assertFalse($service->confirmSetup($user, '000000'));
        $this->assertNull($result['record']->fresh()->confirmed_at);
        $this->assertFalse($service->hasConfirmed($user));
    }

    public function test_verify_challenge_accepts_current_totp_and_rejects_replay(): void
    {
        $this->travelTo(Carbon::createFromTimestamp(59));
        $user = User::factory()->create();
        $service = app(TwoFactorService::class);
        $authenticator = app(TwoFactorAuthenticator::class);

        $result = $service->beginSetup($user);
        $confirmCode = $authenticator->currentCode($result['record']->secret, now()->timestamp);
        $this->assertTrue($service->confirmSetup($user, $confirmCode));

        $this->travelTo(Carbon::createFromTimestamp(1111111109));

        $challengeCode = $authenticator->currentCode($result['record']->secret, now()->timestamp);

        $this->assertTrue($service->verifyChallenge($user, $challengeCode));
        $this->assertSame(intdiv(1111111109, 30), $result['record']->fresh()->last_used_timestep);
        $this->assertFalse($service->verifyChallenge($user, $challengeCode));
    }

    public function test_verify_challenge_rejects_unconfirmed_record(): void
    {
        $this->travelTo(Carbon::createFromTimestamp(1111111109));
        $user = User::factory()->create();
        $service = app(TwoFactorService::class);
        $authenticator = app(TwoFactorAuthenticator::class);

        $result = $service->beginSetup($user);
        $code = $authenticator->currentCode($result['record']->secret, now()->timestamp);

        $this->assertFalse($service->verifyChallenge($user, $code));
    }

    public function test_verify_challenge_consumes_backup_code_once_and_is_case_insensitive(): void
    {
        $this->travelTo(Carbon::createFromTimestamp(59));
        $user = User::factory()->create();
        $service = app(TwoFactorService::class);
        $authenticator = app(TwoFactorAuthenticator::class);

        $result = $service->beginSetup($user);
        $confirmCode = $authenticator->currentCode($result['record']->secret, now()->timestamp);
        $this->assertTrue($service->confirmSetup($user, $confirmCode));

        $backupCode = $result['backup_codes'][0];

        $this->assertTrue($service->verifyChallenge($user, strtolower($backupCode)));
        $this->assertCount(9, $result['record']->fresh()->recovery_codes);
        $this->assertFalse($service->verifyChallenge($user, $backupCode));
        $this->assertCount(9, $result['record']->fresh()->recovery_codes);
    }

    public function test_provisioning_uri_uses_configured_issuer_and_user_email(): void
    {
        config(['uac.two_factor.issuer' => 'UAC Test']);
        $user = User::factory()->create(['email' => 'person@example.com']);
        $service = app(TwoFactorService::class);
        $result = $service->beginSetup($user);

        $uri = $service->provisioningUri($user, $result['record']->secret);

        $this->assertStringStartsWith('otpauth://totp/UAC%20Test:person%40example.com?secret=', $uri);
    }
}
