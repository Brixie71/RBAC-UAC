<?php

namespace Tests\Feature\Actions;

use App\Actions\CancelUserInvitationAction;
use App\Actions\IssueUserInvitationAction;
use App\Actions\RecoverUserInvitationAction;
use App\Actions\ResendUserInvitationAction;
use App\Models\AuditLog;
use App\Models\System;
use App\Models\User;
use App\Models\UserEmailAddress;
use App\Models\UserInvitation;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserLevelPermission;
use App\Services\Auth\CredentialHasher;
use App\Services\Auth\InvitationLinkException;
use App\Services\Auth\InvitationRateLimitException;
use App\Services\Authorization\Allow;
use App\Services\Users\UserLifecycleAuthorizer;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class InvitationActionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
    }

    public function test_issue_new_invitation_creates_invited_account_reserved_email_and_hashes_credentials(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            $actor = User::factory()->create();

            $result = $this->issueAction()->execute(
                $actor,
                '  New.User@Example.COM ',
                UserInvitation::METHOD_INVITATION_LINK,
                UserInvitation::ACCEPTANCE_FLOW_PASSWORD_SETUP_ONLY,
                'New User',
                '203.0.113.1',
            );

            $invitation = $result['invitation'];
            $linkRequest = $result['linkRequest'];
            $token = $result['token'];
            $recoveryCode = $result['recoveryCode'];
            $invitedUser = $invitation->user;

            $this->assertSame('new.user@example.com', $invitedUser->email);
            $this->assertSame('New User', $invitedUser->name);
            $this->assertSame('invited', $invitedUser->account_status);
            $this->assertNull($invitedUser->email_verified_at);
            $this->assertNotEmpty($invitedUser->password);
            $this->assertNotSame('', $invitedUser->password);

            $this->assertDatabaseHas('user_email_addresses', [
                'user_id' => $invitedUser->getKey(),
                'email' => 'new.user@example.com',
                'status' => UserEmailAddress::STATUS_RESERVED,
                'verified_at' => null,
            ]);

            $hasher = $this->app->make(CredentialHasher::class);

            $this->assertSame(1, $invitation->credential_generation);
            $this->assertSame(UserInvitation::METHOD_INVITATION_LINK, $invitation->method);
            $this->assertSame(UserInvitation::ACCEPTANCE_FLOW_PASSWORD_SETUP_ONLY, $invitation->acceptance_flow);
            $this->assertSame($actor->getKey(), $invitation->created_by);
            $this->assertSame($hasher->hash($recoveryCode), $invitation->recovery_code_hash);
            $this->assertSame('2026-01-01 12:15:00', $invitation->expires_at->format('Y-m-d H:i:s'));
            $this->assertSame('2026-01-01 12:15:00', $invitation->recovery_code_expires_at->format('Y-m-d H:i:s'));
            $this->assertMatchesRegularExpression('/^[0-9]{6}$/', $recoveryCode);
            $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $token);
            $this->assertSame($hasher->hash($token), $linkRequest->token_hash);
            $this->assertNotSame($token, $linkRequest->token_hash);
            $this->assertNotSame($recoveryCode, $invitation->recovery_code_hash);

            $this->assertSame('new.user@example.com', $linkRequest->recipient_email);
            $this->assertSame(1, $linkRequest->credential_generation);
            $this->assertSame(UserInvitation::METHOD_INVITATION_LINK, $linkRequest->method);
            $this->assertSame($actor->getKey(), $linkRequest->requested_by);
            $this->assertSame('203.0.113.1', $linkRequest->ip_address);
            $this->assertSame(1, $invitation->sent_count);
            $this->assertNotNull($invitation->last_sent_at);

            $this->assertDatabaseMissing('user_invitations', ['token_hash' => $token]);
            $this->assertDatabaseMissing('user_invitations', ['recovery_code_hash' => $recoveryCode]);
            $this->assertDatabaseMissing('invitation_link_requests', ['token_hash' => $token]);

            $createdAudit = AuditLog::query()->where('action', 'user.account_created')->sole();
            $this->assertSame($actor->getKey(), $createdAudit->user_id);
            $this->assertSame($invitedUser->getKey(), $createdAudit->subject_id);
            $this->assertStringNotContainsString($token, json_encode($createdAudit->new_values, JSON_THROW_ON_ERROR));
            $this->assertStringNotContainsString($recoveryCode, json_encode($createdAudit->new_values, JSON_THROW_ON_ERROR));

            $issuedAudit = AuditLog::query()->where('action', 'invitation.issued')->sole();
            $this->assertSame('new.user@example.com', $issuedAudit->new_values['invited_email']);
            $this->assertArrayNotHasKey('reissued', $issuedAudit->new_values);
            $this->assertStringNotContainsString($token, json_encode($issuedAudit->new_values, JSON_THROW_ON_ERROR));
            $this->assertStringNotContainsString($recoveryCode, json_encode($issuedAudit->new_values, JSON_THROW_ON_ERROR));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_issue_allows_null_name_and_direct_account_setup_method(): void
    {
        $actor = User::factory()->create();

        $result = $this->issueAction()->execute(
            $actor,
            'direct@example.com',
            UserInvitation::METHOD_DIRECT_ACCOUNT_SETUP,
            UserInvitation::ACCEPTANCE_FLOW_REVIEW_THEN_PASSWORD,
            null,
        );

        $this->assertNull($result['invitation']->user->name);
        $this->assertSame(UserInvitation::METHOD_DIRECT_ACCOUNT_SETUP, $result['invitation']->method);
        $this->assertSame(UserInvitation::ACCEPTANCE_FLOW_REVIEW_THEN_PASSWORD, $result['invitation']->acceptance_flow);
        $this->assertSame(UserInvitation::METHOD_DIRECT_ACCOUNT_SETUP, $result['linkRequest']->method);
    }

    public function test_issue_rejects_invalid_method_and_acceptance_flow(): void
    {
        $actor = User::factory()->create();

        $this->assertValidationError(
            fn () => $this->issueAction()->execute($actor, 'a@example.com', 'unsupported_method'),
            'method',
            'not supported',
        );

        $this->assertValidationError(
            fn () => $this->issueAction()->execute(
                $actor,
                'a@example.com',
                UserInvitation::METHOD_INVITATION_LINK,
                'unsupported_flow',
            ),
            'acceptance_flow',
            'not supported',
        );

        $this->assertDatabaseMissing('users', ['email' => 'a@example.com']);
    }

    public function test_issue_rejects_duplicates_with_neutral_message(): void
    {
        $actor = User::factory()->create();

        User::factory()->create(['email' => 'active@example.com']);

        $this->assertValidationError(
            fn () => $this->issueAction()->execute($actor, 'ACTIVE@example.com'),
            'email',
            'This email address is already registered.',
        );

        $pending = $this->issueAction()->execute($actor, 'pending@example.com');

        $this->assertValidationError(
            fn () => $this->issueAction()->execute($actor, 'pending@example.com'),
            'email',
            'This email address is already registered.',
        );

        $this->assertDatabaseCount('user_invitations', 1);
        $this->assertSame($pending['invitation']->getKey(), UserInvitation::query()->sole()->getKey());
    }

    public function test_issue_reissues_only_when_latest_invitation_is_cancelled(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            $actor = User::factory()->create();
            $first = $this->issueAction()->execute($actor, 'reissue@example.com');
            $originalUserId = $first['invitation']->user_id;

            $this->cancelAction()->execute($actor, $first['invitation'], 'Invited in error.');

            Carbon::setTestNow('2026-01-01 12:01:05');

            $second = $this->issueAction()->execute($actor, 'REISSUE@example.com', UserInvitation::METHOD_DIRECT_ACCOUNT_SETUP);

            $this->assertSame($originalUserId, $second['invitation']->user_id);
            $this->assertNotSame($first['invitation']->getKey(), $second['invitation']->getKey());
            $this->assertSame(1, $second['invitation']->credential_generation);
            $this->assertSame(UserInvitation::METHOD_DIRECT_ACCOUNT_SETUP, $second['invitation']->method);
            $this->assertDatabaseCount('users', 2);
            $this->assertSame(1, UserEmailAddress::query()->where('user_id', $originalUserId)->count());
            $this->assertSame(
                UserEmailAddress::STATUS_RESERVED,
                UserEmailAddress::query()->where('user_id', $originalUserId)->sole()->status,
            );

            $this->assertSame(1, AuditLog::query()->where('action', 'user.account_created')->count());

            $issuedAudits = AuditLog::query()->where('action', 'invitation.issued')->orderBy('id')->get();
            $this->assertCount(2, $issuedAudits);
            $this->assertArrayNotHasKey('reissued', $issuedAudits->first()->new_values);
            $this->assertTrue($issuedAudits->last()->new_values['reissued']);
            $this->assertSame('reissue@example.com', $issuedAudits->last()->new_values['invited_email']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_cancel_pending_invitation_records_reason_and_audit_and_rejects_terminal_states(): void
    {
        $actor = User::factory()->create();
        $result = $this->issueAction()->execute($actor, 'cancel@example.com');
        $invitation = $result['invitation'];

        $cancelled = $this->cancelAction()->execute($actor, $invitation, 'Requested by user.');

        $this->assertNotNull($cancelled->revoked_at);
        $this->assertSame('Requested by user.', $cancelled->cancelled_reason);
        $this->assertSame($actor->getKey(), $cancelled->cancelled_by);

        $audit = AuditLog::query()->where('action', 'invitation.cancelled')->sole();
        $this->assertSame($actor->getKey(), $audit->user_id);
        $this->assertSame('Requested by user.', $audit->new_values['cancelled_reason']);

        $this->assertValidationError(
            fn () => $this->cancelAction()->execute($actor, $cancelled, 'Again.'),
            'invitation',
            'Only pending invitations can be cancelled.',
        );

        $accepted = $this->issueAction()->execute($actor, 'accepted@example.com')['invitation'];
        $accepted->forceFill(['accepted_at' => now()])->save();

        $this->assertValidationError(
            fn () => $this->cancelAction()->execute($actor, $accepted, 'Too late.'),
            'invitation',
            'Only pending invitations can be cancelled.',
        );
    }

    public function test_resend_rotates_credentials_generation_and_audits(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            $actor = User::factory()->create();
            $issued = $this->issueAction()->execute($actor, 'resend@example.com');
            $originalInvitation = $issued['invitation'];
            $originalLink = $issued['linkRequest'];
            $originalRecoveryHash = $originalInvitation->recovery_code_hash;
            $originalTokenHash = $originalInvitation->token_hash;

            Carbon::setTestNow('2026-01-01 12:01:05');

            $resent = $this->resendAction()->execute($originalInvitation, $actor, '203.0.113.2');

            $invitation = $resent['invitation'];
            $linkRequest = $resent['linkRequest'];
            $token = $resent['token'];

            $this->assertSame(2, $invitation->credential_generation);
            $this->assertNotSame($originalTokenHash, $invitation->token_hash);
            $this->assertSame($originalRecoveryHash, $invitation->recovery_code_hash);
            $this->assertSame(0, $invitation->recovery_attempts);
            $this->assertSame(2, $invitation->sent_count);
            $this->assertSame(2, $linkRequest->credential_generation);
            $this->assertSame($actor->getKey(), $linkRequest->requested_by);
            $this->assertSame('203.0.113.2', $linkRequest->ip_address);
            $this->assertNotSame($originalLink->getKey(), $linkRequest->getKey());
            $this->assertSame($this->app->make(CredentialHasher::class)->hash($token), $linkRequest->token_hash);
            $this->assertSame('2026-01-01 12:16:05', $invitation->expires_at->format('Y-m-d H:i:s'));

            $audit = AuditLog::query()->where('action', 'invitation.resent')->sole();
            $this->assertSame(['credential_generation' => 1], $audit->old_values);
            $this->assertSame(['credential_generation' => 2], $audit->new_values);
            $this->assertStringNotContainsString($token, json_encode($audit->new_values, JSON_THROW_ON_ERROR));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_resend_enforces_cooldown_hourly_limit_and_terminal_state(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            $actor = User::factory()->create();
            $issued = $this->issueAction()->execute($actor, 'limits@example.com');
            $invitation = $issued['invitation'];

            Carbon::setTestNow('2026-01-01 12:00:30');

            try {
                $this->resendAction()->execute($invitation);
                $this->fail('Expected resend cooldown to refuse.');
            } catch (InvitationRateLimitException $exception) {
                $this->assertStringContainsStringIgnoringCase('wait', $exception->getMessage());
            }

            for ($i = 0; $i < 4; $i++) {
                Carbon::setTestNow(Carbon::now()->addSeconds(61));
                $this->resendAction()->execute($invitation->fresh());
            }

            Carbon::setTestNow(Carbon::now()->addSeconds(61));

            try {
                $this->resendAction()->execute($invitation->fresh());
                $this->fail('Expected hourly limit to refuse.');
            } catch (InvitationRateLimitException $exception) {
                $this->assertStringContainsStringIgnoringCase('Too many invitation links', $exception->getMessage());
            }

            $cancelled = $this->issueAction()->execute($actor, 'cancelled-resend@example.com')['invitation'];
            $cancelled->forceFill(['revoked_at' => now()])->save();

            try {
                $this->resendAction()->execute($cancelled);
                $this->fail('Expected cancelled invitation to be rejected.');
            } catch (InvitationLinkException $exception) {
                $this->assertSame(InvitationLinkException::REASON_CANCELLED, $exception->reason);
            }

            $accepted = $this->issueAction()->execute($actor, 'accepted-resend@example.com')['invitation'];
            $accepted->forceFill(['accepted_at' => now()])->save();

            try {
                $this->resendAction()->execute($accepted);
                $this->fail('Expected accepted invitation to be rejected.');
            } catch (InvitationLinkException $exception) {
                $this->assertSame(InvitationLinkException::REASON_ALREADY_ACCEPTED, $exception->reason);
            }
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_resend_with_consume_recovery_code_clears_recovery_hash_and_expiry(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            $actor = User::factory()->create();
            $issued = $this->issueAction()->execute($actor, 'consume@example.com');
            $invitation = $issued['invitation'];

            Carbon::setTestNow('2026-01-01 12:01:05');

            $resent = $this->resendAction()->execute($invitation, $actor, null, true);

            $this->assertNull($resent['invitation']->recovery_code_hash);
            $this->assertNull($resent['invitation']->recovery_code_expires_at);
            $this->assertSame(0, $resent['invitation']->recovery_attempts);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_recover_success_consumes_recovery_code_and_audits(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            $actor = User::factory()->create();
            $issued = $this->issueAction()->execute($actor, 'recover@example.com');
            $invitation = $issued['invitation'];
            $recoveryCode = $issued['recoveryCode'];

            Carbon::setTestNow('2026-01-01 12:01:05');

            $recovered = $this->recoverAction()->execute('RECOVER@example.com', $recoveryCode, '203.0.113.5');

            $this->assertArrayHasKey('invitation', $recovered);
            $this->assertArrayHasKey('linkRequest', $recovered);
            $this->assertArrayHasKey('token', $recovered);
            $this->assertArrayNotHasKey('recoveryCode', $recovered);

            $rotated = $recovered['invitation'];
            $this->assertSame(2, $rotated->credential_generation);
            $this->assertNull($rotated->recovery_code_hash);
            $this->assertNull($rotated->recovery_code_expires_at);
            $this->assertSame(0, $rotated->recovery_attempts);
            $this->assertSame(
                $this->app->make(CredentialHasher::class)->hash($recovered['token']),
                $recovered['linkRequest']->token_hash,
            );

            $audit = AuditLog::query()->where('action', 'invitation.recovered')->sole();
            $this->assertSame($invitation->user_id, $audit->subject_id);
            $this->assertStringNotContainsString($recoveryCode, json_encode($audit->new_values, JSON_THROW_ON_ERROR));

            $this->assertValidationError(
                fn () => $this->recoverAction()->execute('recover@example.com', $recoveryCode),
                'recovery',
                'Recovery could not be completed',
            );
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_recover_rejects_wrong_expired_and_unknown_with_neutral_message(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            $actor = User::factory()->create();
            $issued = $this->issueAction()->execute($actor, 'neutral@example.com');
            $recoveryCode = $issued['recoveryCode'];

            $this->assertValidationError(
                fn () => $this->recoverAction()->execute('neutral@example.com', '000000'),
                'recovery',
                'Recovery could not be completed',
            );

            $this->assertValidationError(
                fn () => $this->recoverAction()->execute('unknown@example.com', $recoveryCode),
                'recovery',
                'Recovery could not be completed',
            );

            $cancelled = $this->issueAction()->execute($actor, 'cancelled-recover@example.com');
            $this->cancelAction()->execute($actor, $cancelled['invitation'], 'Cancelled.');

            $this->assertValidationError(
                fn () => $this->recoverAction()->execute('cancelled-recover@example.com', $cancelled['recoveryCode']),
                'recovery',
                'Recovery could not be completed',
            );

            Carbon::setTestNow('2026-01-01 12:15:01');

            $this->assertValidationError(
                fn () => $this->recoverAction()->execute('neutral@example.com', $recoveryCode),
                'recovery',
                'Recovery could not be completed',
            );

            $this->assertSame(2, $issued['invitation']->fresh()->recovery_attempts);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_recover_locks_after_five_failed_attempts_and_audits(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            $actor = User::factory()->create();
            $issued = $this->issueAction()->execute($actor, 'lock@example.com');
            $recoveryCode = $issued['recoveryCode'];
            $invitation = $issued['invitation'];

            for ($attempt = 1; $attempt <= RecoverUserInvitationAction::MAX_FAILED_ATTEMPTS; $attempt++) {
                $this->assertValidationError(
                    fn () => $this->recoverAction()->execute('lock@example.com', '999999'),
                    'recovery',
                    'Recovery could not be completed',
                );
            }

            $locked = $invitation->fresh();
            $this->assertSame(RecoverUserInvitationAction::MAX_FAILED_ATTEMPTS, $locked->recovery_attempts);
            $this->assertNotNull($locked->recovery_locked_until);
            $this->assertTrue($locked->recovery_locked_until->greaterThan(now()));

            $audit = AuditLog::query()->where('action', 'invitation.recovery_locked')->sole();
            $this->assertSame(RecoverUserInvitationAction::MAX_FAILED_ATTEMPTS, $audit->new_values['failed_attempts']);

            try {
                $this->recoverAction()->execute('lock@example.com', $recoveryCode);
                $this->fail('Expected lockout to block recovery even with the correct code.');
            } catch (InvitationRateLimitException $exception) {
                $this->assertStringContainsStringIgnoringCase('locked', $exception->getMessage());
            }

            $locked->forceFill([
                'recovery_code_expires_at' => now()->addHours(2),
            ])->save();

            Carbon::setTestNow(now()->addMinutes(RecoverUserInvitationAction::LOCKOUT_MINUTES + 1));

            $recovered = $this->recoverAction()->execute('lock@example.com', $recoveryCode);

            $this->assertSame(2, $recovered['invitation']->credential_generation);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_new_invitation_ip_hourly_limit_blocks_after_ten_requests(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            $actor = User::factory()->create();

            for ($i = 1; $i <= 10; $i++) {
                $this->issueAction()->execute($actor, "bulk{$i}@example.com", UserInvitation::METHOD_INVITATION_LINK, UserInvitation::ACCEPTANCE_FLOW_PASSWORD_SETUP_ONLY, null, '203.0.113.9');
            }

            try {
                $this->issueAction()->execute($actor, 'bulk11@example.com', UserInvitation::METHOD_INVITATION_LINK, UserInvitation::ACCEPTANCE_FLOW_PASSWORD_SETUP_ONLY, null, '203.0.113.9');
                $this->fail('Expected per-IP hourly limit to refuse the new invitation.');
            } catch (InvitationRateLimitException $exception) {
                $this->assertStringContainsStringIgnoringCase('IP address', $exception->getMessage());
            }
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_authorizer_password_and_email_change_permission_self_and_protected_target_rules(): void
    {
        $authorizer = $this->app->make(UserLifecycleAuthorizer::class);

        $actor = $this->makeUserWithPermissions([
            'UserPasswords.php' => Allow::EDIT->value,
            'UserEmailChange.php' => Allow::EDIT->value,
        ]);
        $ordinary = User::factory()->create();
        $adminTarget = $this->makeUserWithPermissions([], UserLevel::ADMIN_ID);
        $otherAdmin = $this->makeUserWithPermissions([], UserLevel::ADMIN_ID);
        $unprivileged = User::factory()->create();

        $authorizer->assertCanManagePassword($actor, $ordinary);
        $authorizer->assertCanManageEmailChange($actor, $ordinary);

        foreach ([
            fn () => $authorizer->assertCanManagePassword($actor, $actor),
            fn () => $authorizer->assertCanManageEmailChange($actor, $actor),
            fn () => $authorizer->assertCanManagePassword($actor, $adminTarget),
            fn () => $authorizer->assertCanManageEmailChange($actor, $adminTarget),
            fn () => $authorizer->assertCanManagePassword($unprivileged, $ordinary),
            fn () => $authorizer->assertCanManageEmailChange($unprivileged, $ordinary),
        ] as $deniedCall) {
            try {
                $deniedCall();
                $this->fail('Expected authorization to be denied.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        $adminActor = $this->makeUserWithPermissions([], UserLevel::ADMIN_ID);
        $authorizer->assertCanManagePassword($adminActor, $adminTarget);
        $authorizer->assertCanManageEmailChange($adminActor, $adminTarget);
        $authorizer->assertCanManagePassword($adminActor, $otherAdmin);
    }

    public function test_authorizer_profile_rules(): void
    {
        $authorizer = $this->app->make(UserLifecycleAuthorizer::class);

        $actor = $this->makeUserWithPermissions(['users' => Allow::EDIT->value]);
        $ordinary = User::factory()->create();
        $self = User::factory()->create();
        $adminTarget = $this->makeUserWithPermissions([], UserLevel::ADMIN_ID);

        $authorizer->assertCanUpdateProfile($actor, $ordinary);

        $this->assertAuthorizationDenied(fn () => $authorizer->assertCanUpdateProfile($actor, $actor));
        $this->assertAuthorizationDenied(fn () => $authorizer->assertCanUpdateProfile($self, $self));
        $this->assertAuthorizationDenied(fn () => $authorizer->assertCanUpdateProfile($self, $ordinary));
        $this->assertAuthorizationDenied(fn () => $authorizer->assertCanUpdateProfile($actor, $adminTarget));

        $adminActor = $this->makeUserWithPermissions([], UserLevel::ADMIN_ID);
        $authorizer->assertCanUpdateProfile($adminActor, $adminTarget);
    }

    public function test_authorizer_deny_bit_overrides_allow_bit(): void
    {
        $authorizer = $this->app->make(UserLifecycleAuthorizer::class);
        $actor = $this->makeUserWithPermissions([
            'UserPasswords.php' => Allow::EDIT->value | Allow::DENY->value,
        ]);
        $ordinary = User::factory()->create();

        $this->assertAuthorizationDenied(fn () => $authorizer->assertCanManagePassword($actor, $ordinary));
    }

    private function issueAction(): IssueUserInvitationAction
    {
        return $this->app->make(IssueUserInvitationAction::class);
    }

    private function cancelAction(): CancelUserInvitationAction
    {
        return $this->app->make(CancelUserInvitationAction::class);
    }

    private function resendAction(): ResendUserInvitationAction
    {
        return $this->app->make(ResendUserInvitationAction::class);
    }

    private function recoverAction(): RecoverUserInvitationAction
    {
        return $this->app->make(RecoverUserInvitationAction::class);
    }

    /**
     * @param  array<string, int>  $permissions
     */
    private function makeUserWithPermissions(array $permissions, ?int $levelId = null): User
    {
        $user = User::factory()->create();

        if ($levelId === null) {
            $levelId = 900 + User::query()->count();
            $system = System::query()->where('system_code', 'UAC')->firstOrFail();

            UserLevel::factory()->create([
                'user_level_id' => $levelId,
                'system_id' => $system->system_id,
            ]);

            foreach ($permissions as $table => $permission) {
                UserLevelPermission::factory()->create([
                    'user_level_id' => $levelId,
                    'table_name' => '{UAC}'.$table,
                    'permission' => $permission,
                ]);
            }
        }

        $level = UserLevel::query()->findOrFail($levelId);

        UserLevelAssignment::query()->create([
            'system_id' => $level->system_id,
            'user_id' => $user->getKey(),
            'user_level_id' => $level->user_level_id,
            'assigned_by' => $user->getKey(),
        ]);

        return $user;
    }

    private function assertValidationError(callable $call, string $key, string $messageFragment): void
    {
        try {
            $call();
            $this->fail("Expected a validation error on [{$key}].");
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($key, $exception->errors());
            $this->assertStringContainsString($messageFragment, $exception->errors()[$key][0]);
        }
    }

    private function assertAuthorizationDenied(callable $call): void
    {
        try {
            $call();
            $this->fail('Expected authorization to be denied.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }
    }
}
