<?php

namespace Tests\Feature\Services\Auth;

use App\Models\AuditLog;
use App\Models\EmailVerificationAttemptCounter;
use App\Models\EmailVerificationRequest;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\Auth\EmailVerificationException;
use App\Services\Auth\EmailVerificationRateLimitException;
use App\Services\Auth\EmailVerificationService;
use App\Services\Settings\AccountLinkExpirationSettings;
use App\Services\Settings\EmailVerificationLimitSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class EmailVerificationServiceTest extends TestCase
{
    use RefreshDatabase;

    private EmailVerificationService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = $this->app->make(EmailVerificationService::class);
    }

    public function test_issue_persists_hash_only_with_configured_expiry_and_purpose(): void
    {
        SystemSetting::query()->create([
            'setting_key' => AccountLinkExpirationSettings::KEY_EMAIL_VERIFICATION,
            'setting_value' => '7',
        ]);

        $user = User::factory()->create();
        $issuedAt = Carbon::parse('2026-01-01 12:00:00');

        $issued = $this->service->issue(
            $user,
            EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
            $user->email,
            $issuedAt,
            '203.0.113.5',
        );

        $request = $issued['request'];

        $this->assertSame(EmailVerificationRequest::STATE_ISSUED, $request->state);
        $this->assertSame(EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION, $request->purpose);
        $this->assertSame($user->getKey(), $request->user_id);
        $this->assertSame($user->email, $request->email);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $issued['token']);
        $this->assertSame(64, strlen((string) $request->token_hash));
        $this->assertNotSame($issued['token'], $request->token_hash);
        $this->assertSame('203.0.113.5', $request->requested_ip);
        $this->assertSame(0, $request->failed_attempts);
        $this->assertSame('2026-01-01 12:00:00', $request->issued_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-01-01 12:07:00', $request->expires_at->format('Y-m-d H:i:s'));

        $this->assertDatabaseMissing('email_verification_requests', [
            'token_hash' => $issued['token'],
        ]);

        $auditLog = AuditLog::query()->where('action', 'email_verification.issued')->sole();
        $this->assertSame($user->getKey(), $auditLog->user_id);
        $this->assertSame($user->getKey(), $auditLog->subject_id);
        $this->assertSame(EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION, $auditLog->new_values['purpose']);
        $this->assertStringNotContainsString($issued['token'], json_encode($auditLog->new_values, JSON_THROW_ON_ERROR));
    }

    public function test_issue_rejects_an_unsupported_purpose(): void
    {
        $user = User::factory()->create();

        $this->expectException(\InvalidArgumentException::class);

        $this->service->issue($user, 'unknown_purpose', $user->email);
    }

    public function test_replacement_invalidates_outstanding_request_and_audits(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            $user = User::factory()->create();

            $first = $this->service->issue(
                $user,
                EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
                $user->email,
            );

            Carbon::setTestNow('2026-01-01 12:01:05');

            $second = $this->service->issue(
                $user,
                EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
                $user->email,
            );

            $this->assertNotSame($first['request']->getKey(), $second['request']->getKey());
            $this->assertSame(
                EmailVerificationRequest::STATE_INVALIDATED,
                $first['request']->fresh()->state,
            );
            $this->assertSame(
                EmailVerificationRequest::STATE_ISSUED,
                $second['request']->fresh()->state,
            );

            $this->assertDatabaseHas('audit_logs', [
                'action' => 'email_verification.invalidated',
                'subject_id' => $user->getKey(),
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_replacement_expires_an_outstanding_request_past_expiry(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            $user = User::factory()->create();

            $first = $this->service->issue(
                $user,
                EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
                $user->email,
            );

            Carbon::setTestNow('2026-01-01 12:06:05');

            $this->service->issue(
                $user,
                EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
                $user->email,
            );

            $this->assertSame(
                EmailVerificationRequest::STATE_EXPIRED,
                $first['request']->fresh()->state,
            );
            $this->assertDatabaseHas('audit_logs', ['action' => 'email_verification.expired']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_first_issuance_is_not_rate_limited(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            $user = User::factory()->create();

            $issued = $this->service->issue(
                $user,
                EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
                $user->email,
                null,
                '203.0.113.9',
            );

            $this->assertSame(EmailVerificationRequest::STATE_ISSUED, $issued['request']->state);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_replacement_inside_resend_cooldown_is_refused_without_side_effects(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            $user = User::factory()->create();
            $first = $this->service->issue(
                $user,
                EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
                $user->email,
            );

            Carbon::setTestNow('2026-01-01 12:00:30');

            try {
                $this->service->issue(
                    $user,
                    EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
                    $user->email,
                );
                $this->fail('Expected the resend cooldown to refuse the replacement.');
            } catch (EmailVerificationRateLimitException $exception) {
                $this->assertSame(
                    EmailVerificationRateLimitException::REASON_RESEND_COOLDOWN,
                    $exception->reason,
                );
            }

            $this->assertDatabaseCount('email_verification_requests', 1);
            $this->assertSame(
                EmailVerificationRequest::STATE_ISSUED,
                $first['request']->fresh()->state,
            );

            Carbon::setTestNow('2026-01-01 12:01:01');
            $this->service->issue(
                $user,
                EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
                $user->email,
            );
            $this->assertDatabaseCount('email_verification_requests', 2);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_account_hourly_limit_refuses_replacement(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            $user = User::factory()->create();

            $this->service->issue(
                $user,
                EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
                $user->email,
            );

            for ($i = 1; $i < EmailVerificationService::ACCOUNT_HOURLY_LIMIT; $i++) {
                Carbon::setTestNow(Carbon::now()->addSeconds(61));
                $this->service->issue(
                    $user,
                    EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
                    $user->email,
                );
            }

            $this->assertDatabaseCount(
                'email_verification_requests',
                EmailVerificationService::ACCOUNT_HOURLY_LIMIT,
            );

            Carbon::setTestNow(Carbon::now()->addSeconds(61));

            try {
                $this->service->issue(
                    $user,
                    EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
                    $user->email,
                );
                $this->fail('Expected the account hourly limit to refuse the replacement.');
            } catch (EmailVerificationRateLimitException $exception) {
                $this->assertSame(
                    EmailVerificationRateLimitException::REASON_ACCOUNT_LIMIT,
                    $exception->reason,
                );
            }

            $this->assertDatabaseCount(
                'email_verification_requests',
                EmailVerificationService::ACCOUNT_HOURLY_LIMIT,
            );

            Carbon::setTestNow(Carbon::now()->addHour());
            $this->service->issue(
                $user,
                EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
                $user->email,
            );
            $this->assertDatabaseCount(
                'email_verification_requests',
                EmailVerificationService::ACCOUNT_HOURLY_LIMIT + 1,
            );
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_configured_ip_hourly_limit_refuses_replacement(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            SystemSetting::query()->create([
                'setting_key' => EmailVerificationLimitSettings::KEY_IP_HOURLY_LIMIT,
                'setting_value' => '3',
            ]);

            $user = User::factory()->create();
            $first = $this->service->issue(
                $user,
                EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
                $user->email,
                null,
                '203.0.113.7',
            );

            $other = User::factory()->create();
            $otherSecond = User::factory()->create();

            foreach ([$other, $otherSecond] as $otherUser) {
                $this->service->issue(
                    $otherUser,
                    EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
                    $otherUser->email,
                    Carbon::now()->subMinutes(2),
                    '203.0.113.7',
                );
            }

            Carbon::setTestNow('2026-01-01 12:01:05');

            try {
                $this->service->issue(
                    $user,
                    EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
                    $user->email,
                    null,
                    '203.0.113.7',
                );
                $this->fail('Expected the per-IP hourly limit to refuse the replacement.');
            } catch (EmailVerificationRateLimitException $exception) {
                $this->assertSame(
                    EmailVerificationRateLimitException::REASON_IP_LIMIT,
                    $exception->reason,
                );
            }

            $this->assertSame(
                EmailVerificationRequest::STATE_ISSUED,
                $first['request']->fresh()->state,
            );
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_consume_success_resets_attempt_counter(): void
    {
        $user = User::factory()->create();

        $issued = $this->service->issue(
            $user,
            EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
            $user->email,
        );

        EmailVerificationAttemptCounter::query()->create([
            'user_id' => $user->getKey(),
            'purpose' => EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
            'failed_attempts' => 2,
        ]);

        $consumed = $this->service->consume(
            $issued['token'],
            EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
        );

        $this->assertSame(EmailVerificationRequest::STATE_CONSUMED, $consumed->state);
        $this->assertNotNull($consumed->consumed_at);
        $this->assertNull($consumed->expired_at);
        $this->assertNull($consumed->invalidated_at);
        $this->assertDatabaseCount('email_verification_attempt_counters', 0);
        $this->assertDatabaseHas('audit_logs', ['action' => 'email_verification.consumed']);
    }

    public function test_consume_rejects_unknown_consumed_invalidated_expired_and_purpose_mismatch(): void
    {
        $user = User::factory()->create();

        try {
            $this->service->consume('unknown-token', EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION);
            $this->fail('Expected unknown token to be rejected.');
        } catch (EmailVerificationException $exception) {
            $this->assertSame(EmailVerificationException::REASON_NOT_FOUND, $exception->reason);
        }

        $issued = $this->service->issue(
            $user,
            EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
            $user->email,
        );

        try {
            $this->service->consume($issued['token'], EmailVerificationService::PURPOSE_EMAIL_CHANGE);
            $this->fail('Expected purpose mismatch to be rejected.');
        } catch (EmailVerificationException $exception) {
            $this->assertSame(EmailVerificationException::REASON_PURPOSE_MISMATCH, $exception->reason);
        }

        $this->service->consume($issued['token'], EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION);

        try {
            $this->service->consume($issued['token'], EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION);
            $this->fail('Expected consumed token to be rejected.');
        } catch (EmailVerificationException $exception) {
            $this->assertSame(EmailVerificationException::REASON_ALREADY_CONSUMED, $exception->reason);
        }

        $second = $this->service->issue(
            $user,
            EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
            $user->email,
            now()->addMinutes(2),
        );
        $this->service->invalidateOutstanding(
            $user,
            EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
        );

        try {
            $this->service->consume($second['token'], EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION);
            $this->fail('Expected invalidated token to be rejected.');
        } catch (EmailVerificationException $exception) {
            $this->assertSame(EmailVerificationException::REASON_INVALIDATED, $exception->reason);
        }
    }

    public function test_consume_expired_reclassifies_and_audits(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            $user = User::factory()->create();
            $issued = $this->service->issue(
                $user,
                EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
                $user->email,
            );

            Carbon::setTestNow('2026-01-01 12:06:00');

            try {
                $this->service->consume($issued['token'], EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION);
                $this->fail('Expected expired token to be rejected.');
            } catch (EmailVerificationException $exception) {
                $this->assertSame(EmailVerificationException::REASON_EXPIRED, $exception->reason);
            }

            $request = $issued['request']->fresh();
            $this->assertSame(EmailVerificationRequest::STATE_EXPIRED, $request->state);
            $this->assertNotNull($request->expired_at);
            $this->assertDatabaseHas('audit_logs', ['action' => 'email_verification.expired']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_rejected_attempts_invalidate_token_at_five_and_lock_at_ten(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            $user = User::factory()->create();

            $first = $this->service->issue(
                $user,
                EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
                $user->email,
            );

            for ($attempt = 1; $attempt <= EmailVerificationService::MAX_TOKEN_FAILED_ATTEMPTS; $attempt++) {
                $this->service->recordRejectedAttempt(
                    $first['token'],
                    EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
                );
            }

            $retired = $first['request']->fresh();
            $this->assertSame(EmailVerificationService::MAX_TOKEN_FAILED_ATTEMPTS, $retired->failed_attempts);
            $this->assertSame(EmailVerificationRequest::STATE_INVALIDATED, $retired->state);
            $this->assertNotNull($retired->invalidated_at);

            $counter = EmailVerificationAttemptCounter::query()->sole();
            $this->assertSame(EmailVerificationService::MAX_TOKEN_FAILED_ATTEMPTS, $counter->failed_attempts);

            $second = $this->service->issue(
                $user,
                EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
                $user->email,
                Carbon::now()->addSeconds(61),
            );

            for ($attempt = EmailVerificationService::MAX_TOKEN_FAILED_ATTEMPTS + 1; $attempt <= EmailVerificationService::MAX_REQUEST_FAILED_ATTEMPTS; $attempt++) {
                $this->service->recordRejectedAttempt(
                    $first['token'],
                    EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
                    Carbon::now()->addSeconds(61),
                );
            }

            $counter->refresh();
            $this->assertSame(EmailVerificationService::MAX_REQUEST_FAILED_ATTEMPTS, $counter->failed_attempts);
            $this->assertNotNull($counter->locked_until);
            $this->assertTrue($counter->isLocked(Carbon::now()->addSeconds(61)));
            $this->assertDatabaseHas('audit_logs', ['action' => 'email_verification.locked']);

            try {
                $this->service->issue(
                    $user,
                    EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
                    $user->email,
                    Carbon::now()->addSeconds(122),
                );
                $this->fail('Expected the request lockout to refuse a replacement.');
            } catch (EmailVerificationRateLimitException $exception) {
                $this->assertSame(EmailVerificationRateLimitException::REASON_LOCKED, $exception->reason);
            }

            $this->assertSame(
                EmailVerificationRequest::STATE_ISSUED,
                $second['request']->fresh()->state,
            );

            $this->service->issue(
                $user,
                EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
                $user->email,
                Carbon::now()->addSeconds(61)->addMinutes(EmailVerificationService::REQUEST_LOCKOUT_MINUTES + 2),
            );

            $counter->refresh();
            $this->assertSame(0, $counter->failed_attempts);
            $this->assertNull($counter->locked_until);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_unknown_or_mismatched_token_rejected_attempt_is_ignored(): void
    {
        $user = User::factory()->create();
        $issued = $this->service->issue(
            $user,
            EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
            $user->email,
        );

        $this->service->recordRejectedAttempt('unknown-token', EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION);
        $this->service->recordRejectedAttempt($issued['token'], EmailVerificationService::PURPOSE_EMAIL_CHANGE);

        $this->assertDatabaseCount('email_verification_attempt_counters', 0);
        $this->assertSame(0, $issued['request']->fresh()->failed_attempts);
    }

    public function test_invalidate_outstanding_returns_count_and_is_idempotent(): void
    {
        $user = User::factory()->create();

        $issued = $this->service->issue(
            $user,
            EmailVerificationService::PURPOSE_EMAIL_CHANGE,
            'new@example.test',
        );

        $this->assertSame(1, $this->service->invalidateOutstanding($user, EmailVerificationService::PURPOSE_EMAIL_CHANGE));
        $this->assertSame(0, $this->service->invalidateOutstanding($user, EmailVerificationService::PURPOSE_EMAIL_CHANGE));
        $this->assertSame(
            EmailVerificationRequest::STATE_INVALIDATED,
            $issued['request']->fresh()->state,
        );
    }

    public function test_mark_expired_by_token_is_idempotent_and_only_touches_issued_past_expiry(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            $user = User::factory()->create();

            $issued = $this->service->issue(
                $user,
                EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
                $user->email,
            );

            $this->service->markExpiredByToken($issued['token']);
            $this->assertSame(
                EmailVerificationRequest::STATE_ISSUED,
                $issued['request']->fresh()->state,
            );

            Carbon::setTestNow('2026-01-01 12:06:00');
            $this->service->markExpiredByToken($issued['token']);
            $this->service->markExpiredByToken($issued['token']);

            $request = $issued['request']->fresh();
            $this->assertSame(EmailVerificationRequest::STATE_EXPIRED, $request->state);
            $this->assertNotNull($request->expired_at);
            $this->assertSame(
                1,
                AuditLog::query()->where('action', 'email_verification.expired')->count(),
            );

            $this->service->markExpiredByToken('unknown-token');
        } finally {
            Carbon::setTestNow();
        }
    }
}
