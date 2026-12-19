<?php

namespace App\Services\Notifications;

use App\Mail\DirectAccountSetupMailable;
use App\Mail\EmailChangeCancelledMailable;
use App\Mail\EmailChangeVerificationMailable;
use App\Mail\EmailVerificationMailable;
use App\Mail\InvitationLinkMailable;
use App\Mail\PasswordResetMailable;
use App\Models\EmailVerificationRequest;
use App\Models\InvitationLinkRequest;
use App\Models\NotificationDelivery;
use App\Models\User;
use App\Services\Settings\AccountLinkExpirationSettings;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use Throwable;

/**
 * Sends invitation, direct-setup, verification, password-reset, and email
 * change cancellation emails through the immutable notification delivery
 * recorder.
 *
 * Raw tokens travel once through the mailable arguments; they are never
 * persisted, logged, or audited by this service. A send never throws: the
 * outcome — successful or classified failure — is recorded as an immutable
 * delivery row, and the returned delivery id is linked onto the generating
 * invitation link request without touching the existing
 * notification_deliveries semantics.
 */
class InvitationDeliveryService
{
    public const NOTIFICATION_TYPE_INVITATION_LINK = 'invitation_link';

    public const NOTIFICATION_TYPE_DIRECT_ACCOUNT_SETUP = 'direct_account_setup';

    public const NOTIFICATION_TYPE_ACCOUNT_ACTIVATION = 'account_activation';

    public const NOTIFICATION_TYPE_EMAIL_CHANGE_VERIFICATION = 'email_change_verification';

    public const NOTIFICATION_TYPE_EMAIL_CHANGE_CANCELLED = 'email_change_cancelled';

    public const NOTIFICATION_TYPE_FORCED_PASSWORD_RESET = 'forced_password_reset';

    /**
     * Forced password-reset links expire after sixty minutes.
     */
    private const PASSWORD_RESET_EXPIRES_IN_MINUTES = 60;

    public function __construct(
        private readonly NotificationDeliveryRecorder $recorder,
        private readonly AccountLinkExpirationSettings $settings,
    ) {}

    /**
     * Send the initial invitation link with the recovery code.
     */
    public function sendInvitationLink(
        InvitationLinkRequest $linkRequest,
        string $token,
        string $recoveryCode,
        ?int $recoveryExpiresInMinutes = null,
    ): ?NotificationDelivery {
        $expiresInMinutes = $this->settings
            ->getMinutes(AccountLinkExpirationSettings::KEY_INVITATION_LINK);

        return $this->sendInvitation(
            $linkRequest,
            new InvitationLinkMailable(
                acceptUrl: route('invitations.accept.show', ['token' => $token]),
                recoveryCode: $recoveryCode !== '' ? $recoveryCode : null,
                expiresInMinutes: $expiresInMinutes,
                recoveryExpiresInMinutes: $recoveryExpiresInMinutes,
            ),
            self::NOTIFICATION_TYPE_INVITATION_LINK,
        );
    }

    /**
     * Send a direct account password-setup link.
     */
    public function sendDirectAccountSetupLink(
        InvitationLinkRequest $linkRequest,
        string $token,
    ): ?NotificationDelivery {
        $expiresInMinutes = $this->settings
            ->getMinutes(AccountLinkExpirationSettings::KEY_INVITATION_LINK);

        return $this->sendInvitation(
            $linkRequest,
            new DirectAccountSetupMailable(
                setupUrl: route('invitations.accept.show', ['token' => $token]),
                expiresInMinutes: $expiresInMinutes,
            ),
            self::NOTIFICATION_TYPE_DIRECT_ACCOUNT_SETUP,
        );
    }

    /**
     * Send an email verification link, choosing the subject, view, route,
     * and notification type from the request purpose.
     */
    public function sendEmailVerification(
        EmailVerificationRequest $verificationRequest,
        string $token,
    ): ?NotificationDelivery {
        $expiresInMinutes = $this->settings
            ->getMinutes(AccountLinkExpirationSettings::KEY_EMAIL_VERIFICATION);

        $mailable = match ($verificationRequest->purpose) {
            EmailVerificationRequest::PURPOSE_ACCOUNT_ACTIVATION => new EmailVerificationMailable(
                verificationUrl: route('email-verification.show', ['token' => $token]),
                expiresInMinutes: $expiresInMinutes,
            ),
            EmailVerificationRequest::PURPOSE_EMAIL_CHANGE => new EmailChangeVerificationMailable(
                verificationUrl: route('email-change.confirm.show', ['token' => $token]),
                expiresInMinutes: $expiresInMinutes,
            ),
            default => throw new InvalidArgumentException(
                "Unsupported email verification purpose [{$verificationRequest->purpose}].",
            ),
        };

        $notificationType = match ($verificationRequest->purpose) {
            EmailVerificationRequest::PURPOSE_ACCOUNT_ACTIVATION => self::NOTIFICATION_TYPE_ACCOUNT_ACTIVATION,
            EmailVerificationRequest::PURPOSE_EMAIL_CHANGE => self::NOTIFICATION_TYPE_EMAIL_CHANGE_VERIFICATION,
        };

        $recipient = $verificationRequest->email;
        $user = $verificationRequest->user;
        $context = [
            'purpose' => $verificationRequest->purpose,
            'expires_at' => $verificationRequest->expires_at?->toIso8601String(),
        ];

        try {
            Mail::to($recipient)->send($mailable);

            return $this->recorder->recordSuccess(
                $user,
                $recipient,
                $notificationType,
                $context,
            );
        } catch (Throwable $exception) {
            return $this->recorder->recordFailure(
                $user,
                $recipient,
                $notificationType,
                $exception,
                $context,
            );
        }
    }

    /**
     * Send the forced password-reset email, recording the immutable delivery
     * outcome. The raw token travels only through the mailable argument; it
     * is never persisted, logged, or audited.
     */
    public function sendForcedPasswordReset(
        User $user,
        string $token,
    ): ?NotificationDelivery {
        $recipient = (string) $user->email;
        $mailable = new PasswordResetMailable(
            resetUrl: route('password-reset.show', ['token' => $token]),
            expiresInMinutes: self::PASSWORD_RESET_EXPIRES_IN_MINUTES,
        );
        $context = [
            'expires_at' => now()->addMinutes(self::PASSWORD_RESET_EXPIRES_IN_MINUTES)->toIso8601String(),
        ];

        try {
            Mail::to($recipient)->send($mailable);

            return $this->recorder->recordSuccess(
                $user,
                $recipient,
                self::NOTIFICATION_TYPE_FORCED_PASSWORD_RESET,
                $context,
            );
        } catch (Throwable $exception) {
            return $this->recorder->recordFailure(
                $user,
                $recipient,
                self::NOTIFICATION_TYPE_FORCED_PASSWORD_RESET,
                $exception,
                $context,
            );
        }
    }

    /**
     * Notify the account holder at their current verified address that a
     * pending email change was cancelled.
     */
    public function sendEmailChangeCancellation(
        User $user,
        ?string $pendingEmail = null,
        ?string $reason = null,
    ): ?NotificationDelivery {
        $recipient = (string) $user->email;

        try {
            Mail::to($recipient)->send(new EmailChangeCancelledMailable(
                currentEmail: $recipient,
                pendingEmail: $pendingEmail,
                reason: $reason,
            ));

            return $this->recorder->recordSuccess(
                $user,
                $recipient,
                self::NOTIFICATION_TYPE_EMAIL_CHANGE_CANCELLED,
            );
        } catch (Throwable $exception) {
            return $this->recorder->recordFailure(
                $user,
                $recipient,
                self::NOTIFICATION_TYPE_EMAIL_CHANGE_CANCELLED,
                $exception,
            );
        }
    }

    /**
     * Send one invitation mailable, record the outcome, and best-effort
     * link the delivery row onto the link request.
     */
    private function sendInvitation(
        InvitationLinkRequest $linkRequest,
        Mailable $mailable,
        string $notificationType,
    ): ?NotificationDelivery {
        $recipient = $linkRequest->recipient_email;
        $user = $linkRequest->invitation?->user;
        $context = $this->invitationContext($linkRequest);

        try {
            Mail::to($recipient)->send($mailable);

            $delivery = $this->recorder->recordSuccess(
                $user,
                $recipient,
                $notificationType,
                $context,
            );
        } catch (Throwable $exception) {
            $delivery = $this->recorder->recordFailure(
                $user,
                $recipient,
                $notificationType,
                $exception,
                $context,
            );
        }

        if ($delivery !== null) {
            try {
                $linkRequest->forceFill(['delivery_id' => $delivery->getKey()])->save();
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $delivery;
    }

    /**
     * Safe delivery metadata; never includes raw tokens or recovery codes.
     *
     * @return array<string, mixed>
     */
    private function invitationContext(InvitationLinkRequest $linkRequest): array
    {
        return array_filter([
            'invitation_id' => $linkRequest->invitation?->getKey(),
            'link_request_id' => $linkRequest->getKey(),
            'method' => $linkRequest->method,
            'generation' => $linkRequest->credential_generation,
            'expires_at' => $linkRequest->expires_at?->toIso8601String(),
        ], static fn (mixed $value): bool => $value !== null);
    }
}
