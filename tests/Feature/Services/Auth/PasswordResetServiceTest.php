<?php

namespace Tests\Feature\Services\Auth;

use App\Models\AuditLog;
use App\Models\PasswordResetRequest;
use App\Models\User;
use App\Services\Auth\PasswordResetException;
use App\Services\Auth\PasswordResetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PasswordResetServiceTest extends TestCase
{
    use RefreshDatabase;

    private PasswordResetService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = $this->app->make(PasswordResetService::class);
    }

    public function test_issue_persists_hash_only_with_expiry_and_audits_without_token(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            $user = User::factory()->create();

            $issued = $this->service->issue($user);

            $request = $issued['request'];

            $this->assertSame(PasswordResetRequest::STATE_ISSUED, $request->state);
            $this->assertSame($user->getKey(), $request->user_id);
            $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $issued['token']);
            $this->assertSame(64, strlen((string) $request->token_hash));
            $this->assertNotSame($issued['token'], $request->token_hash);
            $this->assertSame(0, $request->failed_attempts);
            $this->assertSame('2026-01-01 13:00:00', $request->expires_at->format('Y-m-d H:i:s'));

            $this->assertDatabaseMissing('password_reset_requests', [
                'token_hash' => $issued['token'],
            ]);

            $auditLog = AuditLog::query()->where('action', 'password_reset.issued')->sole();
            $this->assertSame($user->getKey(), $auditLog->subject_id);
            $this->assertStringNotContainsString($issued['token'], json_encode($auditLog->new_values, JSON_THROW_ON_ERROR));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_replacement_invalidates_outstanding_request_and_audits(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            $user = User::factory()->create();
            $first = $this->service->issue($user);

            Carbon::setTestNow('2026-01-01 12:01:05');
            $second = $this->service->issue($user);

            $this->assertNotSame($first['request']->getKey(), $second['request']->getKey());
            $this->assertSame(
                PasswordResetRequest::STATE_INVALIDATED,
                $first['request']->fresh()->state,
            );
            $this->assertSame(
                PasswordResetRequest::STATE_ISSUED,
                $second['request']->fresh()->state,
            );
            $this->assertDatabaseHas('audit_logs', ['action' => 'password_reset.invalidated']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_issue_enforces_cooldown_without_side_effects(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            $user = User::factory()->create();
            $first = $this->service->issue($user);

            Carbon::setTestNow('2026-01-01 12:00:30');

            try {
                $this->service->issue($user);
                $this->fail('Expected the cooldown to refuse the replacement.');
            } catch (PasswordResetException $exception) {
                $this->assertStringContainsStringIgnoringCase('wait', $exception->getMessage());
            }

            $this->assertDatabaseCount('password_reset_requests', 1);
            $this->assertSame(
                PasswordResetRequest::STATE_ISSUED,
                $first['request']->fresh()->state,
            );
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_issue_enforces_hourly_limit(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            $user = User::factory()->create();

            $this->service->issue($user);

            for ($i = 1; $i < PasswordResetService::MAX_ISSUED_PER_HOUR; $i++) {
                Carbon::setTestNow(Carbon::now()->addSeconds(61));
                $this->service->issue($user);
            }

            $this->assertDatabaseCount(
                'password_reset_requests',
                PasswordResetService::MAX_ISSUED_PER_HOUR,
            );

            Carbon::setTestNow(Carbon::now()->addSeconds(61));

            try {
                $this->service->issue($user);
                $this->fail('Expected the hourly limit to refuse issuance.');
            } catch (PasswordResetException $exception) {
                $this->assertStringContainsStringIgnoringCase('too many', $exception->getMessage());
            }

            $this->assertDatabaseCount(
                'password_reset_requests',
                PasswordResetService::MAX_ISSUED_PER_HOUR,
            );

            Carbon::setTestNow(Carbon::now()->addHour());
            $this->service->issue($user);
            $this->assertDatabaseCount(
                'password_reset_requests',
                PasswordResetService::MAX_ISSUED_PER_HOUR + 1,
            );
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_consume_marks_consumed_and_rejects_reuse(): void
    {
        $user = User::factory()->create();
        $issued = $this->service->issue($user);

        $consumed = $this->service->consume($issued['token']);

        $this->assertSame(PasswordResetRequest::STATE_CONSUMED, $consumed->state);
        $this->assertNotNull($consumed->consumed_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'password_reset.consumed']);

        try {
            $this->service->consume($issued['token']);
            $this->fail('Expected consumed token to be rejected.');
        } catch (PasswordResetException $exception) {
            $this->assertStringContainsStringIgnoringCase('already been used', $exception->getMessage());
        }
    }

    public function test_consume_rejects_unknown_invalidated_and_expired_tokens(): void
    {
        $user = User::factory()->create();

        try {
            $this->service->consume('unknown-token');
            $this->fail('Expected unknown token to be rejected.');
        } catch (PasswordResetException $exception) {
            $this->assertStringContainsStringIgnoringCase('no longer valid', $exception->getMessage());
        }

        $issued = $this->service->issue($user);

        try {
            $this->service->consume('wrong-token');
            $this->fail('Expected wrong token to be rejected.');
        } catch (PasswordResetException $exception) {
            $this->assertStringContainsStringIgnoringCase('no longer valid', $exception->getMessage());
        }

        $this->service->recordFailedAttempt($issued['token']);
        $this->service->recordFailedAttempt($issued['token']);
        $this->service->recordFailedAttempt($issued['token']);
        $this->service->recordFailedAttempt($issued['token']);
        $this->service->recordFailedAttempt($issued['token']);

        try {
            $this->service->consume($issued['token']);
            $this->fail('Expected disabled token to be rejected.');
        } catch (PasswordResetException $exception) {
            $this->assertStringContainsStringIgnoringCase('no longer valid', $exception->getMessage());
        }
    }

    public function test_consume_reclassifies_expired_token_and_audits(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            $user = User::factory()->create();
            $issued = $this->service->issue($user);

            Carbon::setTestNow('2026-01-01 13:00:01');

            try {
                $this->service->consume($issued['token']);
                $this->fail('Expected expired token to be rejected.');
            } catch (PasswordResetException $exception) {
                $this->assertStringContainsStringIgnoringCase('expired', $exception->getMessage());
            }

            $request = $issued['request']->fresh();
            $this->assertSame(PasswordResetRequest::STATE_EXPIRED, $request->state);
            $this->assertNotNull($request->expired_at);
            $this->assertDatabaseHas('audit_logs', ['action' => 'password_reset.expired']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_failed_attempts_disable_token_at_limit_and_audit(): void
    {
        $user = User::factory()->create();
        $issued = $this->service->issue($user);

        for ($attempt = 1; $attempt < PasswordResetService::MAX_FAILED_ATTEMPTS; $attempt++) {
            $this->service->recordFailedAttempt($issued['token']);
            $request = $issued['request']->fresh();
            $this->assertSame(PasswordResetRequest::STATE_ISSUED, $request->state);
            $this->assertSame($attempt, $request->failed_attempts);
        }

        $this->service->recordFailedAttempt($issued['token']);

        $request = $issued['request']->fresh();
        $this->assertSame(PasswordResetRequest::STATE_INVALIDATED, $request->state);
        $this->assertSame(PasswordResetService::MAX_FAILED_ATTEMPTS, $request->failed_attempts);
        $this->assertNotNull($request->invalidated_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'password_reset.invalidated']);

        $this->service->recordFailedAttempt($issued['token']);
        $this->assertSame(
            PasswordResetService::MAX_FAILED_ATTEMPTS,
            $issued['request']->fresh()->failed_attempts,
        );
    }

    public function test_record_failed_attempt_ignores_unknown_token(): void
    {
        $this->service->recordFailedAttempt('unknown-token');

        $this->assertDatabaseCount('password_reset_requests', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_mark_expired_by_token_is_idempotent(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            $user = User::factory()->create();
            $issued = $this->service->issue($user);

            $this->service->markExpiredByToken($issued['token']);
            $this->assertSame(
                PasswordResetRequest::STATE_ISSUED,
                $issued['request']->fresh()->state,
            );

            Carbon::setTestNow('2026-01-01 13:00:01');
            $this->service->markExpiredByToken($issued['token']);
            $this->service->markExpiredByToken($issued['token']);

            $request = $issued['request']->fresh();
            $this->assertSame(PasswordResetRequest::STATE_EXPIRED, $request->state);
            $this->assertNotNull($request->expired_at);
            $this->assertSame(
                1,
                AuditLog::query()->where('action', 'password_reset.expired')->count(),
            );

            $this->service->markExpiredByToken('unknown-token');
        } finally {
            Carbon::setTestNow();
        }
    }
}
