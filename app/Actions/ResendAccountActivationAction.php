<?php

namespace App\Actions;

use App\Models\User;
use App\Services\Auth\EmailVerificationRateLimitException;
use App\Services\Auth\EmailVerificationService;
use App\Services\Notifications\InvitationDeliveryService;

/**
 * Re-send the account activation link for an accepted-but-unactivated
 * account.
 *
 * Every ineligible address (unknown, active, already verified, not yet
 * accepted) and every rate-limited resend produces the same silent no-op so
 * the guest page never reveals whether an account exists or its state.
 */
class ResendAccountActivationAction
{
    public function __construct(
        private readonly EmailVerificationService $verificationService,
        private readonly InvitationDeliveryService $deliveryService,
    ) {}

    public function execute(string $email, ?string $ipAddress = null): void
    {
        $email = strtolower(trim($email));

        $user = User::query()
            ->where('email', $email)
            ->where('account_status', 'invited')
            ->first();

        if ($user === null || $user->email_verified_at !== null) {
            return;
        }

        $latestInvitation = $user->invitations()->latest('id')->first();

        if ($latestInvitation === null || ! $latestInvitation->isAccepted()) {
            return;
        }

        $hasVerifiedActivation = $user->emailVerificationRequests()
            ->where('purpose', EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION)
            ->where('state', EmailVerificationService::STATE_CONSUMED)
            ->exists();

        if ($hasVerifiedActivation) {
            return;
        }

        try {
            $issued = $this->verificationService->issue(
                $user,
                EmailVerificationService::PURPOSE_ACCOUNT_ACTIVATION,
                (string) $user->email,
                null,
                $ipAddress,
            );
        } catch (EmailVerificationRateLimitException) {
            return;
        }

        $this->deliveryService->sendEmailVerification(
            $issued['request'],
            $issued['token'],
        );
    }
}
