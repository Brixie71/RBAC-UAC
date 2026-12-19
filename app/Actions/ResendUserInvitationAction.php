<?php

namespace App\Actions;

use App\Models\InvitationLinkRequest;
use App\Models\User;
use App\Models\UserInvitation;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\CredentialHasher;
use App\Services\Auth\InvitationCredentialGenerator;
use App\Services\Auth\InvitationLinkException;
use App\Services\Auth\InvitationLinkRequestIssuer;
use App\Services\Auth\InvitationRateLimiter;
use App\Services\Auth\InvitationRateLimitException;
use App\Services\Settings\AccountLinkExpirationSettings;
use Illuminate\Support\Facades\DB;

/**
 * Rotate an invitation's credentials and issue a fresh emailed link.
 *
 * Used for resend requests: every resend creates fresh invitation
 * credentials. The rolling rate limit and the single-transaction rotation
 * guarantee that concurrent resends cannot bypass the 60-second cooldown
 * or the hourly limits.
 */
class ResendUserInvitationAction
{
    public function __construct(
        private readonly InvitationCredentialGenerator $generator,
        private readonly CredentialHasher $hasher,
        private readonly InvitationLinkRequestIssuer $issuer,
        private readonly InvitationRateLimiter $rateLimiter,
        private readonly AccountLinkExpirationSettings $settings,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  bool  $consumeRecoveryCode  When true (invitation recovery),
     *                                     the recovery code is consumed
     *                                     in the same rotation
     *                                     transaction so it cannot be
     *                                     reused after a successful
     *                                     recovery. Administrative
     *                                     resends keep the code because
     *                                     a fresh one is never issued.
     * @return array{invitation: UserInvitation, linkRequest: InvitationLinkRequest, token: string}
     *
     * @throws InvitationLinkException When the invitation is cancelled or
     *                                 already accepted.
     * @throws InvitationRateLimitException When the
     *                                      cooldown or hourly limits are exhausted.
     */
    public function execute(
        UserInvitation $invitation,
        ?User $requestedBy = null,
        ?string $ipAddress = null,
        bool $consumeRecoveryCode = false,
    ): array {
        $this->assertLive($invitation, 'This invitation can no longer receive a fresh link.');

        $now = now();

        $this->rateLimiter->assertRequestAllowed($invitation, $ipAddress, $now);

        $newToken = $this->generator->generateToken();

        /** @var array{invitation: UserInvitation, linkRequest: InvitationLinkRequest, token: string} $result */
        $result = DB::transaction(function () use (
            $invitation,
            $requestedBy,
            $ipAddress,
            $newToken,
            $now,
            $consumeRecoveryCode
        ): array {
            $locked = UserInvitation::query()
                ->whereKey($invitation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertLive($locked, 'This invitation can no longer receive a fresh link.');

            $previousGeneration = (int) $locked->credential_generation;

            $rotation = [
                'token_hash' => $this->hasher->hash($newToken),
                'expires_at' => $now->copy()->addMinutes(
                    $this->settings->getMinutes(AccountLinkExpirationSettings::KEY_INVITATION_LINK),
                ),
                'credential_generation' => $previousGeneration + 1,
                'recovery_attempts' => 0,
            ];

            if ($consumeRecoveryCode) {
                // Single-use: a consumed recovery code can never
                // authenticate another recovery request.
                $rotation['recovery_code_hash'] = null;
                $rotation['recovery_code_expires_at'] = null;
            }

            $locked->forceFill($rotation)->save();

            $issuedLink = $this->issuer->issue($locked, $requestedBy, $ipAddress, $now);

            $this->auditLogger->log(
                $requestedBy,
                $locked->user,
                'invitation.resent',
                ['credential_generation' => $previousGeneration],
                ['credential_generation' => (int) $locked->credential_generation],
            );

            return [
                'invitation' => $locked,
                'token' => $issuedLink['token'],
                'linkRequest' => $issuedLink['linkRequest'],
            ];
        });

        return $result;
    }

    private function assertLive(UserInvitation $invitation, string $message): void
    {
        if ($invitation->isCancelled()) {
            throw InvitationLinkException::cancelled();
        }

        if ($invitation->isAccepted()) {
            throw InvitationLinkException::alreadyAccepted();
        }
    }
}
