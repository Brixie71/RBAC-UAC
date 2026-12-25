<?php

namespace Tests\Feature\Auth;

use App\Actions\AcceptInvitationAction;
use App\Actions\IssueUserInvitationAction;
use App\Mail\EmailVerificationMailable;
use App\Models\AuditLog;
use App\Models\EmailVerificationRequest;
use App\Models\NotificationDelivery;
use App\Models\User;
use App\Models\UserEmailAddress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailVerificationFlowTest extends TestCase
{
    use RefreshDatabase;

    private const VERIFY_ENDPOINT = '/email-verification/verify';

    private const RESEND_ENDPOINT = '/email-verification/resend';

    private function acceptedInvitedUser(string $email = 'activate.me@example.net'): array
    {
        Mail::fake();

        $actor = User::factory()->create();
        $issued = app(IssueUserInvitationAction::class)->execute($actor, $email);
        app(AcceptInvitationAction::class)->execute($issued['token'], 'Activate-Passphrase-1');

        $user = User::query()->where('email', $email)->sole();
        $verification = EmailVerificationRequest::query()
            ->where('user_id', $user->getKey())
            ->where('purpose', EmailVerificationRequest::PURPOSE_ACCOUNT_ACTIVATION)
            ->latest('id')
            ->firstOrFail();

        $token = null;

        Mail::assertQueued(EmailVerificationMailable::class, function (EmailVerificationMailable $mail) use (&$token): bool {
            parse_str((string) parse_url($mail->verificationUrl, PHP_URL_QUERY), $query);
            $token = (string) ($query['token'] ?? '');

            return true;
        });

        return ['user' => $user, 'request' => $verification, 'token' => $token];
    }

    public function test_get_confirmation_page_does_not_consume_token(): void
    {
        $accepted = $this->acceptedInvitedUser();

        $this->get(self::VERIFY_ENDPOINT.'?token='.$accepted['token'])
            ->assertOk()
            ->assertViewIs('email-verification.confirm')
            ->assertSeeText('Verify email');

        $this->assertSame(EmailVerificationRequest::STATE_ISSUED, $accepted['request']->refresh()->state);
        $this->assertSame('invited', $accepted['user']->refresh()->account_status);
        $this->assertSame(0, AuditLog::query()->where('action', 'email_verification.consumed')->count());
    }

    public function test_post_consumes_token_and_activates_verified_account(): void
    {
        $accepted = $this->acceptedInvitedUser();
        $user = $accepted['user'];

        $this->post(self::VERIFY_ENDPOINT, ['token' => $accepted['token']])
            ->assertOk()
            ->assertViewIs('email-verification.success')
            ->assertSeeText('Email verified');

        $user->refresh();

        $this->assertSame('active', $user->account_status);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame(EmailVerificationRequest::STATE_CONSUMED, $accepted['request']->refresh()->state);

        $this->assertDatabaseHas('user_email_addresses', [
            'user_id' => $user->getKey(),
            'email' => 'activate.me@example.net',
            'status' => UserEmailAddress::STATUS_CURRENT,
        ]);
        $this->assertNotNull(
            UserEmailAddress::query()
                ->where('user_id', $user->getKey())
                ->where('email', 'activate.me@example.net')
                ->value('verified_at'),
        );

        $audit = AuditLog::query()->where('action', 'user.activated')->sole();
        $this->assertSame($user->getKey(), $audit->user_id);
    }

    public function test_token_cannot_be_replayed_and_only_one_consumption_is_audited(): void
    {
        $accepted = $this->acceptedInvitedUser();

        $this->post(self::VERIFY_ENDPOINT, ['token' => $accepted['token']])->assertOk();

        $this->post(self::VERIFY_ENDPOINT, ['token' => $accepted['token']])
            ->assertOk()
            ->assertViewIs('email-verification.invalid')
            ->assertSeeText('already been used');

        $this->assertSame(1, AuditLog::query()->where('action', 'email_verification.consumed')->count());
    }

    public function test_expired_token_is_rejected_and_reclassified(): void
    {
        $accepted = $this->acceptedInvitedUser();

        $this->travel(6)->minutes();

        $this->get(self::VERIFY_ENDPOINT.'?token='.$accepted['token'])
            ->assertOk()
            ->assertViewIs('email-verification.invalid')
            ->assertSeeText('expired');

        $this->post(self::VERIFY_ENDPOINT, ['token' => $accepted['token']])
            ->assertOk()
            ->assertViewIs('email-verification.invalid');

        $this->assertSame('invited', $accepted['user']->refresh()->account_status);
        $this->assertSame(EmailVerificationRequest::STATE_EXPIRED, $accepted['request']->refresh()->state);
        $this->assertSame(1, AuditLog::query()->where('action', 'email_verification.expired')->count());
    }

    public function test_invalidated_token_and_missing_or_unknown_token_render_invalid_page(): void
    {
        $accepted = $this->acceptedInvitedUser();
        $accepted['request']->forceFill([
            'state' => EmailVerificationRequest::STATE_INVALIDATED,
            'invalidated_at' => now(),
        ])->save();

        $this->get(self::VERIFY_ENDPOINT.'?token='.$accepted['token'])
            ->assertOk()
            ->assertViewIs('email-verification.invalid')
            ->assertSeeText('no longer valid');

        $this->post(self::VERIFY_ENDPOINT, ['token' => $accepted['token']])
            ->assertOk()
            ->assertViewIs('email-verification.invalid');

        $this->get(self::VERIFY_ENDPOINT)
            ->assertOk()
            ->assertViewIs('email-verification.invalid');
        $this->get(self::VERIFY_ENDPOINT.'?token=not-a-real-token')
            ->assertOk()
            ->assertViewIs('email-verification.invalid');
        $this->post(self::VERIFY_ENDPOINT)
            ->assertOk()
            ->assertViewIs('email-verification.invalid');
        $this->post(self::VERIFY_ENDPOINT, ['token' => 'not-a-real-token'])
            ->assertOk()
            ->assertViewIs('email-verification.invalid');
    }

    public function test_resend_page_renders_form_and_neutral_sent_page(): void
    {
        $this->get(self::RESEND_ENDPOINT)
            ->assertOk()
            ->assertViewIs('email-verification.resend')
            ->assertSeeText('Resend verification');

        $this->post(self::RESEND_ENDPOINT, ['email' => 'nobody@example.net'])
            ->assertOk()
            ->assertViewIs('email-verification.resend-sent');
    }

    public function test_resend_sends_new_activation_link_for_accepted_unactivated_account(): void
    {
        $accepted = $this->acceptedInvitedUser();
        $user = $accepted['user'];
        $deliveryCountBefore = NotificationDelivery::query()->count();

        $this->travel(2)->minutes();

        $this->post(self::RESEND_ENDPOINT, ['email' => 'activate.me@example.net'])
            ->assertOk()
            ->assertViewIs('email-verification.resend-sent');

        Mail::assertQueued(EmailVerificationMailable::class, 2);
        $this->assertSame(2, $this->workQueuedMailables(EmailVerificationMailable::class));

        $requests = EmailVerificationRequest::query()
            ->where('user_id', $user->getKey())
            ->where('purpose', EmailVerificationRequest::PURPOSE_ACCOUNT_ACTIVATION)
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $requests);
        $this->assertSame(EmailVerificationRequest::STATE_INVALIDATED, $requests->first()->state);
        $this->assertSame(EmailVerificationRequest::STATE_ISSUED, $requests->last()->state);
        $this->assertSame($deliveryCountBefore + 2, NotificationDelivery::query()->count());
        $this->assertSame('invited', $user->refresh()->account_status);
    }

    public function test_resend_is_neutral_no_op_for_ineligible_accounts(): void
    {
        Mail::fake();

        $unknown = 'unknown@example.net';
        $active = User::factory()->create(['account_status' => 'active', 'email_verified_at' => now()]);
        $actor = User::factory()->create();
        $unaccepted = app(IssueUserInvitationAction::class)->execute($actor, 'unaccepted@example.net');

        foreach ([$unknown, $active->email, $unaccepted['invitation']->user->email] as $email) {
            $this->post(self::RESEND_ENDPOINT, ['email' => $email])
                ->assertOk()
                ->assertViewIs('email-verification.resend-sent');
        }

        Mail::assertNothingOutgoing();
        $this->assertSame(0, NotificationDelivery::query()->count());
        $this->assertSame(0, EmailVerificationRequest::query()->count());
    }

    public function test_resend_respects_cooldown_and_stays_neutral(): void
    {
        $accepted = $this->acceptedInvitedUser();
        $deliveryCountBefore = NotificationDelivery::query()->count();

        // Immediately after acceptance, within the 60-second cooldown.
        $this->post(self::RESEND_ENDPOINT, ['email' => 'activate.me@example.net'])
            ->assertOk()
            ->assertViewIs('email-verification.resend-sent');

        $this->assertSame($deliveryCountBefore, NotificationDelivery::query()->count());
        $this->assertSame(1, EmailVerificationRequest::query()->where('user_id', $accepted['user']->getKey())->count());
    }
}
