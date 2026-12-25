<?php

namespace Tests\Feature\Services\Notifications;

use App\Mail\DirectAccountSetupMailable;
use App\Mail\EmailChangeCancelledMailable;
use App\Mail\EmailChangeVerificationMailable;
use App\Mail\EmailVerificationMailable;
use App\Mail\InvitationLinkMailable;
use App\Mail\PasswordResetMailable;
use App\Models\EmailVerificationRequest;
use App\Models\InvitationLinkRequest;
use App\Models\NotificationDelivery;
use App\Models\System;
use App\Models\User;
use App\Models\UserInvitation;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Services\Notifications\InvitationDeliveryService;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class InvitationDeliveryServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->registerTemporaryRoutes();
    }

    public function test_invitation_link_delivery_records_success_links_delivery_and_hides_credentials(): void
    {
        Mail::fake();
        $invitation = $this->makeInvitation();
        $linkRequest = $this->makeLinkRequest($invitation);
        $token = 'raw-invitation-token-0123456789abcdef';
        $recoveryCode = '654321';

        $this->service()->sendInvitationLink($linkRequest, $token, $recoveryCode, 15);

        Mail::assertQueued(
            InvitationLinkMailable::class,
            fn (InvitationLinkMailable $mail): bool => $mail->hasTo($invitation->invited_email)
                && str_contains($mail->acceptUrl, $token)
                && $mail->recoveryCode === $recoveryCode
                && $mail->expiresInMinutes === 15,
        );

        $this->assertSame(1, $this->workQueuedMailables(InvitationLinkMailable::class));

        $delivery = NotificationDelivery::query()->sole();
        $this->assertSame(InvitationDeliveryService::NOTIFICATION_TYPE_INVITATION_LINK, $delivery->notification_type);
        $this->assertSame(NotificationDelivery::STATUS_DELIVERED, $delivery->status);
        $this->assertSame($invitation->invited_email, $delivery->recipient_email);
        $this->assertSame($invitation->user_id, $delivery->user_id);

        $this->assertSame($invitation->getKey(), $delivery->context['invitation_id']);
        $this->assertSame($linkRequest->getKey(), $delivery->context['link_request_id']);
        $this->assertSame($linkRequest->method, $delivery->context['method']);
        $this->assertSame($linkRequest->credential_generation, $delivery->context['generation']);

        $stored = json_encode($delivery->context, JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString($token, $stored);
        $this->assertStringNotContainsString($recoveryCode, $stored);
        $this->assertStringNotContainsString($token, NotificationDelivery::query()->get()->toJson());
        $this->assertDatabaseCount('audit_logs', 0);

        $linkRequest->refresh();
        $this->assertSame($delivery->getKey(), $linkRequest->delivery_id);

        $body = (new InvitationLinkMailable(
            acceptUrl: route('invitations.accept.show', ['token' => $token]),
            recoveryCode: $recoveryCode,
            expiresInMinutes: 15,
        ))->render();

        $this->assertStringContainsString($token, $body);
        $this->assertStringContainsString($recoveryCode, $body);
        $this->assertStringContainsString('UAC', $body);
    }

    public function test_invitation_link_without_recovery_code_omits_it_from_the_email(): void
    {
        Mail::fake();
        $invitation = $this->makeInvitation();
        $linkRequest = $this->makeLinkRequest($invitation);

        $this->service()->sendInvitationLink($linkRequest, 'resend-token-value', '');

        Mail::assertQueued(
            InvitationLinkMailable::class,
            fn (InvitationLinkMailable $mail): bool => $mail->recoveryCode === null,
        );

        $body = (new InvitationLinkMailable(
            acceptUrl: route('invitations.accept.show', ['token' => 'resend-token-value']),
            recoveryCode: null,
            expiresInMinutes: 15,
        ))->render();

        $this->assertStringNotContainsString('Recovery code', $body);
    }

    public function test_invitation_link_failure_is_recorded_linked_and_never_throws(): void
    {
        $invitation = $this->makeInvitation();
        $linkRequest = $this->makeLinkRequest($invitation);

        Mail::fake();

        $this->service()->sendInvitationLink(
            $linkRequest,
            'raw-invitation-token-value',
            '123456',
            15,
        );

        Mail::assertQueued(InvitationLinkMailable::class);
        $this->assertSame(1, $this->failQueuedMailables(
            InvitationLinkMailable::class,
            new RuntimeException('Mail transport is unavailable.'),
        ));

        $delivery = NotificationDelivery::query()->sole();
        $this->assertSame(NotificationDelivery::STATUS_FAILED, $delivery->status);
        $this->assertSame(InvitationDeliveryService::NOTIFICATION_TYPE_INVITATION_LINK, $delivery->notification_type);
        $this->assertSame('delivery_failed', $delivery->failure_code);
        $this->assertSame($delivery->getKey(), $linkRequest->fresh()->delivery_id);
        $this->assertStringNotContainsString('raw-invitation-token-value', json_encode($delivery->context, JSON_THROW_ON_ERROR));
    }

    public function test_direct_account_setup_delivery_records_success_and_links_delivery(): void
    {
        Mail::fake();
        $invitation = $this->makeInvitation();
        $linkRequest = $this->makeLinkRequest($invitation, InvitationLinkRequest::METHOD_DIRECT_ACCOUNT_SETUP);

        $this->service()->sendDirectAccountSetupLink($linkRequest, 'direct-setup-token-value');

        Mail::assertQueued(
            DirectAccountSetupMailable::class,
            fn (DirectAccountSetupMailable $mail): bool => $mail->hasTo($invitation->invited_email)
                && str_contains($mail->setupUrl, 'direct-setup-token-value'),
        );

        $this->assertSame(1, $this->workQueuedMailables(DirectAccountSetupMailable::class));

        $delivery = NotificationDelivery::query()->sole();
        $this->assertSame(InvitationDeliveryService::NOTIFICATION_TYPE_DIRECT_ACCOUNT_SETUP, $delivery->notification_type);
        $this->assertSame(NotificationDelivery::STATUS_DELIVERED, $delivery->status);
        $this->assertSame($invitation->invited_email, $delivery->recipient_email);
        $this->assertSame($delivery->getKey(), $linkRequest->fresh()->delivery_id);

        $body = (new DirectAccountSetupMailable(
            setupUrl: route('invitations.accept.show', ['token' => 'direct-setup-token-value']),
            expiresInMinutes: 15,
        ))->render();

        $this->assertStringContainsString('direct-setup-token-value', $body);
        $this->assertStringContainsString('UAC', $body);
    }

    public function test_direct_account_setup_failure_is_recorded_linked_and_never_throws(): void
    {
        $invitation = $this->makeInvitation();
        $linkRequest = $this->makeLinkRequest($invitation, InvitationLinkRequest::METHOD_DIRECT_ACCOUNT_SETUP);

        Mail::fake();

        $this->service()->sendDirectAccountSetupLink($linkRequest, 'direct-setup-token-value');

        Mail::assertQueued(DirectAccountSetupMailable::class);
        $this->failQueuedMailables(
            DirectAccountSetupMailable::class,
            new RuntimeException('Mail transport is unavailable.'),
        );

        $delivery = NotificationDelivery::query()->sole();
        $this->assertSame(NotificationDelivery::STATUS_FAILED, $delivery->status);
        $this->assertSame(InvitationDeliveryService::NOTIFICATION_TYPE_DIRECT_ACCOUNT_SETUP, $delivery->notification_type);
        $this->assertSame($delivery->getKey(), $linkRequest->fresh()->delivery_id);
    }

    public function test_account_activation_verification_uses_its_own_type_view_and_route(): void
    {
        Mail::fake();
        $user = User::factory()->create(['account_status' => 'invited']);
        $verification = $this->makeVerificationRequest($user, EmailVerificationRequest::PURPOSE_ACCOUNT_ACTIVATION);
        $token = 'activation-token-value';

        $this->service()->sendEmailVerification($verification, $token);

        Mail::assertQueued(
            EmailVerificationMailable::class,
            fn (EmailVerificationMailable $mail): bool => $mail->hasTo($verification->email)
                && str_contains($mail->verificationUrl, $token),
        );
        Mail::assertNotQueued(EmailChangeVerificationMailable::class);

        $this->assertSame(1, $this->workQueuedMailables(EmailVerificationMailable::class));

        $delivery = NotificationDelivery::query()->sole();
        $this->assertSame(InvitationDeliveryService::NOTIFICATION_TYPE_ACCOUNT_ACTIVATION, $delivery->notification_type);
        $this->assertSame(NotificationDelivery::STATUS_DELIVERED, $delivery->status);
        $this->assertSame($verification->email, $delivery->recipient_email);
        $this->assertSame($user->getKey(), $delivery->user_id);
        $this->assertSame(EmailVerificationRequest::PURPOSE_ACCOUNT_ACTIVATION, $delivery->context['purpose']);
        $this->assertStringNotContainsString($token, json_encode($delivery->context, JSON_THROW_ON_ERROR));

        $body = (new EmailVerificationMailable(
            verificationUrl: route('email-verification.show', ['token' => $token]),
            expiresInMinutes: 5,
        ))->render();

        $this->assertStringContainsString($token, $body);
        $this->assertStringContainsString('UAC', $body);
    }

    public function test_email_change_verification_uses_its_own_type_view_and_route(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $verification = $this->makeVerificationRequest($user, EmailVerificationRequest::PURPOSE_EMAIL_CHANGE, 'new@example.test');
        $token = 'email-change-token-value';

        $this->service()->sendEmailVerification($verification, $token);

        Mail::assertQueued(
            EmailChangeVerificationMailable::class,
            fn (EmailChangeVerificationMailable $mail): bool => $mail->hasTo('new@example.test')
                && str_contains($mail->verificationUrl, $token),
        );
        Mail::assertNotQueued(EmailVerificationMailable::class);

        $this->assertSame(1, $this->workQueuedMailables(EmailChangeVerificationMailable::class));

        $delivery = NotificationDelivery::query()->sole();
        $this->assertSame(InvitationDeliveryService::NOTIFICATION_TYPE_EMAIL_CHANGE_VERIFICATION, $delivery->notification_type);
        $this->assertSame(NotificationDelivery::STATUS_DELIVERED, $delivery->status);
        $this->assertSame('new@example.test', $delivery->recipient_email);
        $this->assertSame(EmailVerificationRequest::PURPOSE_EMAIL_CHANGE, $delivery->context['purpose']);
        $this->assertStringNotContainsString($token, json_encode($delivery->context, JSON_THROW_ON_ERROR));

        $body = (new EmailChangeVerificationMailable(
            verificationUrl: route('email-change.confirm.show', ['token' => $token]),
            expiresInMinutes: 5,
        ))->render();

        $this->assertStringContainsString($token, $body);
        $this->assertStringContainsString('UAC', $body);
    }

    public function test_email_verification_failure_is_recorded_and_never_throws(): void
    {
        Mail::fake();

        $user = User::factory()->create(['account_status' => 'invited']);
        $verification = $this->makeVerificationRequest($user, EmailVerificationRequest::PURPOSE_ACCOUNT_ACTIVATION);

        $this->service()->sendEmailVerification($verification, 'activation-token-value');

        Mail::assertQueued(EmailVerificationMailable::class);
        $this->failQueuedMailables(
            EmailVerificationMailable::class,
            new RuntimeException('Mail transport is unavailable.'),
        );

        $delivery = NotificationDelivery::query()->sole();
        $this->assertSame(NotificationDelivery::STATUS_FAILED, $delivery->status);
        $this->assertSame(InvitationDeliveryService::NOTIFICATION_TYPE_ACCOUNT_ACTIVATION, $delivery->notification_type);
        $this->assertSame($user->getKey(), $delivery->user_id);
    }

    public function test_forced_password_reset_records_success_and_never_stores_the_token(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $token = 'password-reset-token-value';

        $this->service()->sendForcedPasswordReset($user, $token);

        Mail::assertQueued(
            PasswordResetMailable::class,
            fn (PasswordResetMailable $mail): bool => $mail->hasTo($user->email)
                && str_contains($mail->resetUrl, $token),
        );

        $this->assertSame(1, $this->workQueuedMailables(PasswordResetMailable::class));

        $delivery = NotificationDelivery::query()->sole();
        $this->assertSame(InvitationDeliveryService::NOTIFICATION_TYPE_FORCED_PASSWORD_RESET, $delivery->notification_type);
        $this->assertSame(NotificationDelivery::STATUS_DELIVERED, $delivery->status);
        $this->assertSame($user->email, $delivery->recipient_email);
        $this->assertSame($user->getKey(), $delivery->user_id);
        $this->assertStringNotContainsString($token, json_encode($delivery->context, JSON_THROW_ON_ERROR));

        $body = (new PasswordResetMailable(
            resetUrl: route('password-reset.show', ['token' => $token]),
            expiresInMinutes: 60,
        ))->render();

        $this->assertStringContainsString($token, $body);
        $this->assertStringContainsString('UAC', $body);
    }

    public function test_forced_password_reset_failure_is_recorded_and_never_throws(): void
    {
        Mail::fake();

        $user = User::factory()->create();

        $this->service()->sendForcedPasswordReset($user, 'password-reset-token-value');

        Mail::assertQueued(PasswordResetMailable::class);
        $this->failQueuedMailables(
            PasswordResetMailable::class,
            new RuntimeException('Mail transport is unavailable.'),
        );

        $delivery = NotificationDelivery::query()->sole();
        $this->assertSame(NotificationDelivery::STATUS_FAILED, $delivery->status);
        $this->assertSame(InvitationDeliveryService::NOTIFICATION_TYPE_FORCED_PASSWORD_RESET, $delivery->notification_type);
        $this->assertSame($user->getKey(), $delivery->user_id);
    }

    public function test_email_change_cancellation_records_success(): void
    {
        Mail::fake();
        $user = User::factory()->create();

        $this->service()->sendEmailChangeCancellation($user, 'pending@example.test', 'Requested by support.');

        Mail::assertQueued(
            EmailChangeCancelledMailable::class,
            fn (EmailChangeCancelledMailable $mail): bool => $mail->hasTo($user->email)
                && $mail->currentEmail === $user->email,
        );

        $this->assertSame(1, $this->workQueuedMailables(EmailChangeCancelledMailable::class));

        $delivery = NotificationDelivery::query()->sole();
        $this->assertSame(InvitationDeliveryService::NOTIFICATION_TYPE_EMAIL_CHANGE_CANCELLED, $delivery->notification_type);
        $this->assertSame(NotificationDelivery::STATUS_DELIVERED, $delivery->status);
        $this->assertSame($user->email, $delivery->recipient_email);
        $this->assertSame($user->getKey(), $delivery->user_id);

        $body = (new EmailChangeCancelledMailable(currentEmail: $user->email))->render();
        $this->assertStringContainsString($user->email, $body);
        $this->assertStringContainsString('UAC', $body);
    }

    public function test_email_change_cancellation_failure_is_recorded_and_never_throws(): void
    {
        Mail::fake();

        $user = User::factory()->create();

        $this->service()->sendEmailChangeCancellation($user);

        Mail::assertQueued(EmailChangeCancelledMailable::class);
        $this->failQueuedMailables(
            EmailChangeCancelledMailable::class,
            new RuntimeException('Mail transport is unavailable.'),
        );

        $failed = NotificationDelivery::query()->sole();
        $this->assertSame(NotificationDelivery::STATUS_FAILED, $failed->status);
        $this->assertSame(InvitationDeliveryService::NOTIFICATION_TYPE_EMAIL_CHANGE_CANCELLED, $failed->notification_type);
        $this->assertSame($user->getKey(), $failed->user_id);
    }

    public function test_generic_retry_path_rejects_the_new_notification_types(): void
    {
        $this->seed(UacFoundationSeeder::class);
        $admin = User::factory()->create();
        $system = System::query()->where('system_code', 'UAC')->firstOrFail();
        UserLevelAssignment::query()->create([
            'system_id' => $system->system_id,
            'user_id' => $admin->getKey(),
            'user_level_id' => UserLevel::ADMIN_ID,
            'assigned_by' => $admin->getKey(),
        ]);

        foreach ([
            InvitationDeliveryService::NOTIFICATION_TYPE_INVITATION_LINK,
            InvitationDeliveryService::NOTIFICATION_TYPE_DIRECT_ACCOUNT_SETUP,
            InvitationDeliveryService::NOTIFICATION_TYPE_ACCOUNT_ACTIVATION,
            InvitationDeliveryService::NOTIFICATION_TYPE_EMAIL_CHANGE_VERIFICATION,
            InvitationDeliveryService::NOTIFICATION_TYPE_EMAIL_CHANGE_CANCELLED,
            InvitationDeliveryService::NOTIFICATION_TYPE_FORCED_PASSWORD_RESET,
        ] as $type) {
            $delivery = NotificationDelivery::factory()->failed()->create([
                'notification_type' => $type,
            ]);

            $this->actingAs($admin)
                ->from(route('list.Notifications.php'))
                ->post(route('admin.Notifications.php', $delivery))
                ->assertRedirect(route('list.Notifications.php'))
                ->assertSessionHasErrors('retry');
        }

        $this->assertDatabaseCount('notification_delivery_retries', 0);
    }

    private function service(): InvitationDeliveryService
    {
        return $this->app->make(InvitationDeliveryService::class);
    }

    private function registerTemporaryRoutes(): void
    {
        $routes = [
            'invitations.accept.show' => '/__test/invitations/{token}',
            'email-verification.show' => '/__test/email-verification/{token}',
            'email-change.confirm.show' => '/__test/email-change/{token}',
            'password-reset.show' => '/__test/password-reset/{token}',
        ];

        foreach ($routes as $name => $uri) {
            if (! Route::has($name)) {
                Route::get($uri, fn (): string => 'ok')->name($name);
            }
        }

        Route::getRoutes()->refreshNameLookups();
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
            'credential_generation' => 1,
        ]);
    }

    private function makeLinkRequest(
        UserInvitation $invitation,
        string $method = InvitationLinkRequest::METHOD_INVITATION_LINK,
    ): InvitationLinkRequest {
        return InvitationLinkRequest::query()->create([
            'user_invitation_id' => $invitation->getKey(),
            'recipient_email' => $invitation->invited_email,
            'credential_generation' => $invitation->credential_generation,
            'method' => $method,
            'token_hash' => hash('sha256', uniqid('', true)),
            'expires_at' => now()->addHour(),
        ]);
    }

    private function makeVerificationRequest(
        User $user,
        string $purpose,
        ?string $email = null,
    ): EmailVerificationRequest {
        return EmailVerificationRequest::query()->create([
            'user_id' => $user->getKey(),
            'purpose' => $purpose,
            'email' => $email ?? $user->email,
            'token_hash' => hash('sha256', uniqid('', true)),
            'state' => EmailVerificationRequest::STATE_ISSUED,
            'expires_at' => now()->addMinutes(5),
            'issued_at' => now(),
        ]);
    }
}
