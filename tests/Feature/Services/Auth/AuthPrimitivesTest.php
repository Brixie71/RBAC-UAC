<?php

namespace Tests\Feature\Services\Auth;

use App\Models\InvitationLinkRequest;
use App\Models\User;
use App\Models\UserInvitation;
use App\Services\Auth\CredentialHasher;
use App\Services\Auth\InvitationCredentialGenerator;
use App\Services\Auth\InvitationLinkException;
use App\Services\Auth\InvitationRateLimiter;
use App\Services\Auth\InvitationRateLimitException;
use App\Services\Auth\PasswordPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

class AuthPrimitivesTest extends TestCase
{
    use RefreshDatabase;

    public function test_credential_hasher_is_deterministic_and_compares_in_constant_time(): void
    {
        $hasher = $this->app->make(CredentialHasher::class);

        $first = $hasher->hash('credential-value');
        $second = $hasher->hash('credential-value');

        $this->assertSame($first, $second);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $first);
        $this->assertNotSame($first, $hasher->hash('other-credential'));
        $this->assertTrue($hasher->matches('credential-value', $first));
        $this->assertFalse($hasher->matches('credential-value', $hasher->hash('other-credential')));
        $this->assertFalse($hasher->matches('credential-value', 'not-a-hash'));
    }

    public function test_credential_hasher_is_keyed_by_the_application_key(): void
    {
        $hasher = $this->app->make(CredentialHasher::class);
        $original = $hasher->hash('credential-value');

        config(['app.key' => 'base64:'.base64_encode(str_repeat('k', 32))]);

        $this->assertNotSame($original, $hasher->hash('credential-value'));
    }

    public function test_credential_generator_produces_expected_token_and_recovery_code_formats(): void
    {
        $generator = $this->app->make(InvitationCredentialGenerator::class);

        $token = $generator->generateToken();

        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $token);
        $this->assertNotSame($token, $generator->generateToken());

        $numeric = $generator->generateRecoveryCode();
        $this->assertMatchesRegularExpression('/^[0-9]{6}$/', $numeric);

        $alphanumeric = $generator->generateRecoveryCode(InvitationCredentialGenerator::RECOVERY_FORMAT_ALPHANUMERIC_9);
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{9}$/', $alphanumeric);

        $this->expectException(InvalidArgumentException::class);
        $generator->generateRecoveryCode('unknown_format');
    }

    public function test_password_policy_accepts_a_compliant_password(): void
    {
        $this->assertTrue($this->passwordPasses('CorrectHorse1!'));
    }

    public function test_password_policy_rejects_a_password_missing_each_requirement(): void
    {
        $cases = [
            'Ab1!short' => '12 characters',
            'alllowercase1!x' => 'uppercase',
            'ALLUPPERCASE1!X' => 'lowercase',
            'NoNumbersHere!!' => 'number',
            'NoSymbolHere123' => 'symbol',
        ];

        foreach ($cases as $password => $expectedFragment) {
            $validator = Validator::make(
                ['password' => $password],
                ['password' => [new PasswordPolicy]],
            );

            $this->assertTrue($validator->fails(), "Expected [{$password}] to fail the password policy.");
            $this->assertStringContainsStringIgnoringCase(
                $expectedFragment,
                $validator->errors()->first('password'),
                "Expected the message for [{$password}] to name [{$expectedFragment}].",
            );
        }
    }

    public function test_rate_limiter_enforces_the_cooldown_per_invitation(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            $invitation = $this->makeInvitation();
            $this->makeLinkRequest($invitation, '203.0.113.10', now());

            $limiter = $this->app->make(InvitationRateLimiter::class);

            try {
                $limiter->assertRequestAllowed($invitation, '203.0.113.10', now()->addSeconds(30));
                $this->fail('Expected the cooldown to block the request.');
            } catch (InvitationRateLimitException $exception) {
                $this->assertSame(60, $exception->retryAfterSeconds);
                $this->assertStringContainsString('wait', strtolower($exception->getMessage()));
            }

            $limiter->assertRequestAllowed($invitation, '203.0.113.10', now()->addSeconds(61));
            $this->addToAssertionCount(1);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_rate_limiter_enforces_the_hourly_per_invitation_limit(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            $invitation = $this->makeInvitation();

            foreach (['11:10:00', '11:20:00', '11:30:00', '11:40:00', '11:50:00'] as $time) {
                $this->makeLinkRequest($invitation, '203.0.113.20', Carbon::parse("2026-01-01 {$time}"));
            }

            $limiter = $this->app->make(InvitationRateLimiter::class);

            $this->expectException(InvitationRateLimitException::class);
            $this->expectExceptionMessage('Too many invitation links');

            $limiter->assertRequestAllowed($invitation, '203.0.113.20', now());
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_rate_limiter_enforces_the_hourly_per_ip_limit_across_invitations(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            for ($i = 0; $i < 5; $i++) {
                $invitation = $this->makeInvitation();
                $this->makeLinkRequest($invitation, '203.0.113.30', Carbon::parse('2026-01-01 11:10:00'));
            }

            for ($i = 0; $i < 5; $i++) {
                $invitation = $this->makeInvitation();
                $this->makeLinkRequest($invitation, '203.0.113.30', Carbon::parse('2026-01-01 11:20:00'));
            }

            $limiter = $this->app->make(InvitationRateLimiter::class);

            try {
                $limiter->assertNewInvitationAllowed('203.0.113.30', now());
                $this->fail('Expected the per-IP limit to block a new invitation.');
            } catch (InvitationRateLimitException $exception) {
                $this->assertStringContainsString('IP address', $exception->getMessage());
            }

            $freshInvitation = $this->makeInvitation();

            $this->expectException(InvitationRateLimitException::class);
            $limiter->assertRequestAllowed($freshInvitation, '203.0.113.30', now());
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_rate_limiter_ignores_requests_outside_the_window_and_other_ips(): void
    {
        Carbon::setTestNow('2026-01-01 12:00:00');

        try {
            $invitation = $this->makeInvitation();

            foreach (range(1, 5) as $i) {
                $this->makeLinkRequest(
                    $invitation,
                    '203.0.113.40',
                    Carbon::parse('2026-01-01 10:00:00')->addMinutes($i),
                );
            }

            $limiter = $this->app->make(InvitationRateLimiter::class);

            $limiter->assertNewInvitationAllowed('203.0.113.40', now());
            $limiter->assertRequestAllowed($invitation, '203.0.113.40', now());
            $limiter->assertNewInvitationAllowed('203.0.113.41', now());
            $limiter->assertNewInvitationAllowed(null, now());
            $this->addToAssertionCount(4);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_invitation_link_exceptions_expose_safe_reasons_and_messages(): void
    {
        $cases = [
            [InvitationLinkException::notFound(), InvitationLinkException::REASON_NOT_FOUND],
            [InvitationLinkException::consumed(), InvitationLinkException::REASON_CONSUMED],
            [InvitationLinkException::expired(), InvitationLinkException::REASON_EXPIRED],
            [InvitationLinkException::cancelled(), InvitationLinkException::REASON_CANCELLED],
            [InvitationLinkException::alreadyAccepted(), InvitationLinkException::REASON_ALREADY_ACCEPTED],
            [InvitationLinkException::invalidated(), InvitationLinkException::REASON_INVALIDATED],
        ];

        foreach ($cases as [$exception, $reason]) {
            $this->assertSame($reason, $exception->reason);
            $this->assertNotSame('', $exception->getMessage());
        }
    }

    private function passwordPasses(string $password): bool
    {
        return Validator::make(
            ['password' => $password],
            ['password' => [new PasswordPolicy]],
        )->passes();
    }

    private function makeInvitation(): UserInvitation
    {
        $user = User::factory()->create(['account_status' => 'invited']);

        return UserInvitation::query()->create([
            'user_id' => $user->getKey(),
            'invited_email' => $user->email,
            'expires_at' => now()->addHour(),
            'method' => UserInvitation::METHOD_INVITATION_LINK,
            'acceptance_flow' => UserInvitation::ACCEPTANCE_FLOW_PASSWORD_SETUP_ONLY,
        ]);
    }

    private function makeLinkRequest(
        UserInvitation $invitation,
        ?string $ipAddress,
        Carbon $createdAt,
    ): InvitationLinkRequest {
        $request = new InvitationLinkRequest([
            'user_invitation_id' => $invitation->getKey(),
            'recipient_email' => $invitation->invited_email,
            'credential_generation' => 1,
            'method' => InvitationLinkRequest::METHOD_INVITATION_LINK,
            'token_hash' => hash('sha256', Str::uuid()->toString()),
            'expires_at' => $invitation->expires_at,
            'ip_address' => $ipAddress,
        ]);
        $request->created_at = $createdAt;
        $request->updated_at = $createdAt;
        $request->save();

        return $request;
    }
}
