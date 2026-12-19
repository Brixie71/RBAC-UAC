<?php

namespace Tests\Feature\Database;

use App\Models\EmailVerificationRequest;
use App\Models\InvitationLinkRequest;
use App\Models\PasswordResetRequest;
use App\Models\User;
use App\Models\UserEmailAddress;
use App\Models\UserInvitation;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserTwoFactorAuthentication;
use App\Services\Auth\LegacyAccountBackfill;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegacyAccountBackfillTest extends TestCase
{
    use RefreshDatabase;

    public function test_backfill_activates_verifies_and_registers_existing_accounts_without_touching_credentials_or_access(): void
    {
        $this->seed(UacFoundationSeeder::class);

        $level = UserLevel::query()->findOrFail(UserLevel::DEFAULT_ID);

        $user = User::factory()->create([
            'account_status' => 'invited',
            'email_verified_at' => null,
        ]);
        $user->forceFill(['remember_token' => 'remember-me'])->save();

        $assignment = UserLevelAssignment::query()->create([
            'system_id' => $level->system_id,
            'user_id' => $user->getKey(),
            'user_level_id' => $level->user_level_id,
        ]);

        $twoFactor = UserTwoFactorAuthentication::query()->create([
            'user_id' => $user->getKey(),
            'secret' => 'JBSWY3DPEHPK3PXP',
            'recovery_codes' => ['first-code', 'second-code'],
            'confirmed_at' => now(),
            'last_used_timestep' => 123456,
        ]);

        $passwordHash = $user->getRawOriginal('password');
        $rememberToken = $user->getRawOriginal('remember_token');
        $twoFactorSecret = $twoFactor->getRawOriginal('secret');
        $twoFactorCodes = $twoFactor->getRawOriginal('recovery_codes');

        LegacyAccountBackfill::run();

        $user->refresh();
        $twoFactor->refresh();

        $this->assertSame('active', $user->account_status);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame($passwordHash, $user->getRawOriginal('password'));
        $this->assertSame($rememberToken, $user->getRawOriginal('remember_token'));
        $this->assertSame($twoFactorSecret, $twoFactor->getRawOriginal('secret'));
        $this->assertSame($twoFactorCodes, $twoFactor->getRawOriginal('recovery_codes'));
        $this->assertSame($assignment->getKey(), UserLevelAssignment::query()->sole()->getKey());

        $this->assertDatabaseHas('user_email_addresses', [
            'user_id' => $user->getKey(),
            'email' => $user->email,
            'status' => UserEmailAddress::STATUS_CURRENT,
        ]);
        $this->assertNotNull(
            UserEmailAddress::query()
                ->where('user_id', $user->getKey())
                ->where('status', UserEmailAddress::STATUS_CURRENT)
                ->sole()
                ->verified_at,
        );
    }

    public function test_user_factory_defaults_to_an_active_verified_account_with_a_current_address(): void
    {
        $user = User::factory()->create();

        $this->assertSame('active', $user->account_status);
        $this->assertFalse($user->password_reset_required);
        $this->assertNotNull($user->email_verified_at);

        $address = UserEmailAddress::query()
            ->where('user_id', $user->getKey())
            ->where('status', UserEmailAddress::STATUS_CURRENT)
            ->sole();

        $this->assertSame($user->email, $address->email);
        $this->assertNotNull($address->verified_at);
    }

    public function test_user_lifecycle_relationships_resolve_related_records(): void
    {
        $user = User::factory()->create();

        $address = UserEmailAddress::query()->create([
            'user_id' => $user->getKey(),
            'email' => 'second@example.test',
            'status' => UserEmailAddress::STATUS_PENDING,
        ]);

        $invitation = UserInvitation::query()->create([
            'user_id' => $user->getKey(),
            'invited_email' => $user->email,
            'expires_at' => now()->addHour(),
            'created_by' => $user->getKey(),
            'method' => UserInvitation::METHOD_INVITATION_LINK,
            'acceptance_flow' => UserInvitation::ACCEPTANCE_FLOW_PASSWORD_SETUP_ONLY,
        ]);

        $linkRequest = InvitationLinkRequest::query()->create([
            'user_invitation_id' => $invitation->getKey(),
            'recipient_email' => $user->email,
            'credential_generation' => 1,
            'method' => InvitationLinkRequest::METHOD_INVITATION_LINK,
            'token_hash' => str_repeat('a', 64),
            'expires_at' => now()->addHour(),
        ]);

        $verification = EmailVerificationRequest::query()->create([
            'user_id' => $user->getKey(),
            'purpose' => EmailVerificationRequest::PURPOSE_ACCOUNT_ACTIVATION,
            'email' => $user->email,
            'token_hash' => str_repeat('b', 64),
            'state' => EmailVerificationRequest::STATE_ISSUED,
            'expires_at' => now()->addMinutes(5),
            'issued_at' => now(),
        ]);

        $reset = PasswordResetRequest::query()->create([
            'user_id' => $user->getKey(),
            'token_hash' => str_repeat('c', 64),
            'state' => PasswordResetRequest::STATE_ISSUED,
            'expires_at' => now()->addHour(),
        ]);

        $this->assertTrue($user->emailAddresses()->whereKey($address->getKey())->exists());
        $this->assertTrue($user->invitations()->whereKey($invitation->getKey())->exists());
        $this->assertTrue($user->emailVerificationRequests()->whereKey($verification->getKey())->exists());
        $this->assertTrue($user->passwordResetRequests()->whereKey($reset->getKey())->exists());
        $this->assertTrue($linkRequest->invitation->is($invitation));
        $this->assertTrue($invitation->createdBy->is($user));
        $this->assertTrue($invitation->linkRequests()->whereKey($linkRequest->getKey())->exists());
        $this->assertTrue($verification->user->is($user));
        $this->assertTrue($reset->user->is($user));
    }
}
