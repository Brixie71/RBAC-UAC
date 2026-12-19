<?php

namespace App\Actions;

use App\Models\PasswordResetRequest;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\PasswordResetException;
use App\Services\Auth\PasswordResetService;
use App\Services\Notifications\InvitationDeliveryService;
use App\Services\Users\UserLifecycleAuthorizer;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Force a user account to complete a password reset through an email link.
 *
 * Inside one transaction: the target is marked `password_reset_required`
 * (blocking logins until completion), a single-use time-limited reset
 * request is issued (superseding any outstanding one), the target's
 * database sessions are invalidated, and the issuance is audited. The reset
 * email sends after the commit through the immutable notification delivery
 * recorder; a transport failure is recorded as a failed delivery and never
 * rolls back the forced-reset state. The raw token is never persisted,
 * logged, or audited, and the new password is chosen later by the user,
 * never by the administrator.
 */
class ForceUserPasswordResetAction
{
    public function __construct(
        private readonly UserLifecycleAuthorizer $authorizer,
        private readonly PasswordResetService $passwordResetService,
        private readonly InvitationDeliveryService $deliveryService,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @throws ValidationException When the target state is invalid
     * @throws AuthorizationException When the actor is not authorized
     * @throws PasswordResetException When the issuance cooldown or hourly
     *                                limit is exhausted
     */
    public function execute(User $actor, User $target): void
    {
        $token = DB::transaction(function () use ($actor, $target): string {
            $actor = User::query()->lockForUpdate()->find($actor->getKey());
            $target = User::query()->lockForUpdate()->find($target->getKey());

            if ($actor === null) {
                throw new AuthorizationException(
                    'You are not authorized to manage user passwords.',
                );
            }

            if ($target === null) {
                throw ValidationException::withMessages([
                    'user' => 'This account no longer exists.',
                ]);
            }

            $this->authorizer->assertCanManagePassword($actor, $target);

            if ($target->account_status !== 'active') {
                throw ValidationException::withMessages([
                    'user' => 'Activate or complete this account before forcing a password reset.',
                ]);
            }

            /** @var array{request: PasswordResetRequest, token: string} $issued */
            $issued = $this->passwordResetService->issue($target, now());

            $target->forceFill(['password_reset_required' => true])->save();

            $this->auditLogger->log(
                $actor,
                $target,
                'user.password.reset_forced',
                [],
                ['password_reset_required' => true],
                'Forced password reset issued.',
            );

            DB::connection(config('session.connection'))
                ->table(config('session.table'))
                ->where('user_id', $target->getKey())
                ->delete();

            return $issued['token'];
        });

        $this->deliveryService->sendForcedPasswordReset($target, $token);
    }
}
