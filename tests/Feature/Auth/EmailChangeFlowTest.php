<?php

namespace Tests\Feature\Auth;

use App\Actions\RequestEmailChangeAction;
use App\Mail\EmailChangeVerificationMailable;
use App\Models\AuditLog;
use App\Models\EmailVerificationRequest;
use App\Models\NotificationDelivery;
use App\Models\User;
use App\Models\UserEmailAddress;
use App\Services\Auth\EmailVerificationService;
use App\Services\Settings\EmailVerificationGate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class EmailChangeFlowTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Current#Password1';

    private function user(): User
    {
        return User::factory()->create(['password' => self::PASSWORD]);
    }

    /**
     * Request a change through the action and return the emailed token.
     */
    private function requestChange(User $user, string $email): string
    {
        app(RequestEmailChangeAction::class)->execute($user, self::PASSWORD, $email);

        $mailable = Mail::queued(EmailChangeVerificationMailable::class)->last();

        $this->assertNotNull($mailable);

        return basename((string) parse_url($mailable->verificationUrl, PHP_URL_PATH));
    }

    public function test_confirmation_get_does_not_consume_token_and_shows_new_address(): void
    {
        Mail::fake();

        $user = $this->user();
        $token = $this->requestChange($user, 'new-address@example.com');

        $this->get(route('email-change.confirm.show', ['token' => $token]))
            ->assertOk()
            ->assertViewIs('email-verification.change-confirm')
            ->assertSee('new-address@example.com');

        $request = EmailVerificationRequest::query()
            ->where('purpose', EmailVerificationService::PURPOSE_EMAIL_CHANGE)
            ->sole();

        $this->assertSame(EmailVerificationRequest::STATE_ISSUED, $request->state);
        $this->assertNull($request->consumed_at);
        $this->assertNotSame('new-address@example.com', $user->refresh()->email);
    }

    public function test_confirming_link_updates_address_registry_and_audits_without_storing_raw_token(): void
    {
        Mail::fake();

        $user = $this->user();
        $previousEmail = (string) $user->email;
        $token = $this->requestChange($user, 'new-address@example.com');

        $this->post(route('email-change.confirm.store', ['token' => $token]))
            ->assertOk()
            ->assertViewIs('email-verification.change-success')
            ->assertDontSee($token);

        $user->refresh();

        $this->assertSame('new-address@example.com', $user->email);
        $this->assertNotNull($user->email_verified_at);

        $current = UserEmailAddress::query()
            ->where('user_id', $user->getKey())
            ->where('email', 'new-address@example.com')
            ->sole();
        $this->assertSame(UserEmailAddress::STATUS_CURRENT, $current->status);
        $this->assertNotNull($current->verified_at);

        $this->assertDatabaseHas('user_email_addresses', [
            'user_id' => $user->getKey(),
            'email' => $previousEmail,
            'status' => UserEmailAddress::STATUS_PREVIOUS,
        ]);
        $this->assertDatabaseMissing('user_email_addresses', [
            'user_id' => $user->getKey(),
            'status' => UserEmailAddress::STATUS_PENDING,
        ]);

        $request = EmailVerificationRequest::query()
            ->where('purpose', EmailVerificationService::PURPOSE_EMAIL_CHANGE)
            ->sole();
        $this->assertSame(EmailVerificationRequest::STATE_CONSUMED, $request->state);
        $this->assertNotNull($request->consumed_at);
        $this->assertNotSame($token, $request->getAttribute('token_hash'));

        $audit = AuditLog::query()->where('action', 'user.email.changed')->sole();
        $this->assertSame($user->getKey(), $audit->subject_id);
        $this->assertSame(['email' => $previousEmail], $audit->old_values);
        $this->assertSame(['email' => 'new-address@example.com'], $audit->new_values);

        $this->assertStringNotContainsString($token, AuditLog::query()->get()->toJson());
        $this->assertStringNotContainsString(
            $token,
            json_encode(NotificationDelivery::query()->get()->toArray(), JSON_THROW_ON_ERROR),
        );
    }

    public function test_token_cannot_be_used_twice(): void
    {
        Mail::fake();

        $user = $this->user();
        $token = $this->requestChange($user, 'new-address@example.com');

        $this->post(route('email-change.confirm.store', ['token' => $token]))->assertOk();

        $this->post(route('email-change.confirm.store', ['token' => $token]))
            ->assertOk()
            ->assertViewIs('email-verification.invalid')
            ->assertSeeText('already been used');

        $this->assertSame('new-address@example.com', $user->refresh()->email);
        $this->assertSame(1, AuditLog::query()->where('action', 'user.email.changed')->count());
    }

    public function test_expired_token_is_rejected_and_reclassified(): void
    {
        Mail::fake();

        $user = $this->user();
        $token = $this->requestChange($user, 'new-address@example.com');

        EmailVerificationRequest::query()
            ->where('purpose', EmailVerificationService::PURPOSE_EMAIL_CHANGE)
            ->update(['expires_at' => now()->subMinute()]);

        $this->post(route('email-change.confirm.store', ['token' => $token]))
            ->assertOk()
            ->assertViewIs('email-verification.invalid')
            ->assertSeeText('expired');

        $this->assertNotSame('new-address@example.com', $user->refresh()->email);

        $request = EmailVerificationRequest::query()
            ->where('purpose', EmailVerificationService::PURPOSE_EMAIL_CHANGE)
            ->sole();
        $this->assertSame(EmailVerificationRequest::STATE_EXPIRED, $request->state);
        $this->assertNotNull($request->expired_at);
        $this->assertSame(1, AuditLog::query()->where('action', 'email_verification.expired')->count());
    }

    public function test_replaced_token_cannot_move_address(): void
    {
        Mail::fake();

        $user = $this->user();
        $firstToken = $this->requestChange($user, 'first@example.com');

        $this->travel(61)->seconds();

        $this->requestChange($user, 'second@example.com');

        $this->post(route('email-change.confirm.store', ['token' => $firstToken]))
            ->assertOk()
            ->assertViewIs('email-verification.invalid');

        $this->assertNotSame('first@example.com', $user->refresh()->email);

        $this->assertDatabaseHas('user_email_addresses', [
            'user_id' => $user->getKey(),
            'email' => 'second@example.com',
            'status' => UserEmailAddress::STATUS_PENDING,
        ]);

        $requests = EmailVerificationRequest::query()
            ->where('purpose', EmailVerificationService::PURPOSE_EMAIL_CHANGE)
            ->orderBy('id')
            ->get();
        $this->assertCount(2, $requests);
        $this->assertSame(EmailVerificationRequest::STATE_INVALIDATED, $requests[0]->state);
        $this->assertSame(EmailVerificationRequest::STATE_ISSUED, $requests[1]->state);
    }

    public function test_activation_token_is_rejected_by_email_change_endpoint(): void
    {
        $user = $this->user();

        $issued = app(EmailVerificationService::class)->issue(
            $user,
            EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
            $user->email,
        );

        $this->get(route('email-change.confirm.show', ['token' => $issued['token']]))
            ->assertOk()
            ->assertViewIs('email-verification.invalid');

        $this->post(route('email-change.confirm.store', ['token' => $issued['token']]))
            ->assertOk()
            ->assertViewIs('email-verification.invalid');

        $this->assertDatabaseHas('email_verification_requests', [
            'id' => $issued['request']->getKey(),
            'state' => EmailVerificationRequest::STATE_ISSUED,
            'failed_attempts' => 0,
        ]);
    }

    public function test_unknown_token_is_rejected(): void
    {
        $this->get(route('email-change.confirm.show', ['token' => 'not-a-real-token']))
            ->assertOk()
            ->assertViewIs('email-verification.invalid');

        $this->post(route('email-change.confirm.store', ['token' => 'not-a-real-token']))
            ->assertOk()
            ->assertViewIs('email-verification.invalid');

        $this->assertDatabaseCount('user_email_addresses', 0);
    }

    public function test_guest_confirmation_still_works_when_module_is_disabled(): void
    {
        Mail::fake();

        $user = $this->user();
        $token = $this->requestChange($user, 'new-address@example.com');

        config(['uac.email_verification.enabled' => false]);
        $this->assertFalse(app(EmailVerificationGate::class)->isEnabled());

        $this->post(route('email-change.confirm.store', ['token' => $token]))
            ->assertOk()
            ->assertViewIs('email-verification.change-success');

        $this->assertSame('new-address@example.com', $user->refresh()->email);
    }

    public function test_request_transport_failure_keeps_pending_and_records_failed_delivery(): void
    {
        Mail::fake();

        $user = $this->user();

        app(RequestEmailChangeAction::class)->execute($user, self::PASSWORD, 'new-address@example.com');

        Mail::assertQueued(EmailChangeVerificationMailable::class);
        $this->failQueuedMailables(
            EmailChangeVerificationMailable::class,
            new RuntimeException('Mail transport is unavailable.'),
        );

        $this->assertDatabaseHas('user_email_addresses', [
            'user_id' => $user->getKey(),
            'email' => 'new-address@example.com',
            'status' => UserEmailAddress::STATUS_PENDING,
        ]);
        $this->assertDatabaseHas('email_verification_requests', [
            'user_id' => $user->getKey(),
            'purpose' => EmailVerificationService::PURPOSE_EMAIL_CHANGE,
            'email' => 'new-address@example.com',
            'state' => EmailVerificationRequest::STATE_ISSUED,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.email.change_requested',
            'subject_id' => $user->getKey(),
        ]);
        $this->assertDatabaseHas('notification_deliveries', [
            'user_id' => $user->getKey(),
            'recipient_email' => 'new-address@example.com',
            'notification_type' => 'email_change_verification',
            'status' => NotificationDelivery::STATUS_FAILED,
            'failure_code' => 'delivery_failed',
        ]);
        $this->assertSame($user->email, $user->refresh()->email);
    }

    public function test_request_rate_limit_keeps_existing_pending_and_token(): void
    {
        Mail::fake();

        $user = $this->user();
        $this->requestChange($user, 'first@example.com');

        $firstRequest = EmailVerificationRequest::query()
            ->where('purpose', EmailVerificationService::PURPOSE_EMAIL_CHANGE)
            ->sole();

        try {
            app(RequestEmailChangeAction::class)->execute($user, self::PASSWORD, 'second@example.com');
            $this->fail('Expected the resend cooldown to reject the replacement request.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('email', $exception->errors());
            $this->assertStringContainsString('wait', $exception->errors()['email'][0]);
        }

        $this->assertDatabaseHas('user_email_addresses', [
            'user_id' => $user->getKey(),
            'email' => 'first@example.com',
            'status' => UserEmailAddress::STATUS_PENDING,
        ]);
        $this->assertDatabaseMissing('user_email_addresses', [
            'user_id' => $user->getKey(),
            'email' => 'second@example.com',
        ]);
        $this->assertDatabaseHas('email_verification_requests', [
            'id' => $firstRequest->getKey(),
            'state' => EmailVerificationRequest::STATE_ISSUED,
        ]);
        $this->assertSame(1, EmailVerificationRequest::query()->count());
        $this->assertSame(1, AuditLog::query()->where('action', 'user.email.change_requested')->count());
    }
}
