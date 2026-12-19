<?php

namespace App\Actions;

use App\Models\User;
use App\Models\UserEmailAddress;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\EmailVerificationService;
use App\Services\Notifications\InvitationDeliveryService;
use App\Services\Users\UserLifecycleAuthorizer;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Cancel a pending self-service email change.
 *
 * The account holder cancels their own pending request after confirming
 * their current password; authorized administrators cancel another account's
 * request with a recorded reason, subject to the same protected-target rules
 * as the other administrative actions. Cancellation releases the pending
 * address, invalidates every outstanding verification token, and preserves
 * the current verified email. Administrative cancellations are notified to
 * the current verified address after the commit and never roll back on a
 * delivery failure.
 */
class CancelEmailChangeAction
{
    public function __construct(
        private readonly EmailVerificationService $verificationService,
        private readonly InvitationDeliveryService $deliveryService,
        private readonly UserLifecycleAuthorizer $authorizer,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @throws ValidationException When the confirmation password is wrong or
     *                             no pending change exists
     * @throws AuthorizationException When an administrator is not authorized
     */
    public function execute(
        User $actor,
        User $target,
        ?string $currentPassword = null,
        ?string $reason = null,
    ): void {
        $selfCancellation = $actor->is($target) && $currentPassword !== null;

        if ($selfCancellation) {
            if (! Hash::check((string) $currentPassword, (string) $actor->password)) {
                throw ValidationException::withMessages([
                    'current_password' => 'Your current password is incorrect.',
                ]);
            }
        } else {
            $this->authorizer->assertCanManageEmailChange($actor, $target);
        }

        /** @var array{user: User, cancelled_email: string} $result */
        $result = DB::transaction(function () use ($actor, $target, $selfCancellation, $reason): array {
            $lockedTarget = User::query()->lockForUpdate()->find($target->getKey());

            if ($lockedTarget === null) {
                throw ValidationException::withMessages([
                    'user' => 'This account no longer exists.',
                ]);
            }

            $pending = UserEmailAddress::query()
                ->where('user_id', $lockedTarget->getKey())
                ->where('status', UserEmailAddress::STATUS_PENDING)
                ->lockForUpdate()
                ->get();

            if ($pending->isEmpty()) {
                throw ValidationException::withMessages([
                    'email' => 'This account has no pending email change to cancel.',
                ]);
            }

            $cancelledEmail = (string) $pending->first()->email;

            foreach ($pending as $address) {
                $address->delete();
            }

            $this->verificationService->invalidateOutstanding(
                $lockedTarget,
                EmailVerificationService::PURPOSE_EMAIL_CHANGE,
            );

            $this->auditLogger->log(
                $selfCancellation ? $lockedTarget : $actor,
                $lockedTarget,
                $selfCancellation
                    ? 'user.email.change_cancelled'
                    : 'user.email.change_cancelled_by_admin',
                [],
                ['cancelled_email' => $cancelledEmail],
                $selfCancellation ? null : $reason,
            );

            return ['user' => $lockedTarget, 'cancelled_email' => $cancelledEmail];
        });

        if (! $selfCancellation) {
            // Notify the current verified address; a delivery failure is
            // recorded and never rolls back the cancellation.
            $this->deliveryService->sendEmailChangeCancellation($result['user']);
        }
    }
}
