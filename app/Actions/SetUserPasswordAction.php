<?php

namespace App\Actions;

use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\PasswordPolicy;
use App\Services\Users\UserLifecycleAuthorizer;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Administratively set a user account's password.
 *
 * The acting administrator must confirm their own current password. The new
 * password must satisfy the approved password policy and is hashed by the
 * User model's `hashed` cast; it is never logged, emailed, or audited in
 * plaintext. The target's database sessions are invalidated inside the same
 * transaction, and the change is audited as `user.password.set` with no
 * password material of any kind. No security notice is sent.
 */
class SetUserPasswordAction
{
    public function __construct(
        private readonly UserLifecycleAuthorizer $authorizer,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @throws ValidationException When the confirmation, policy, or target
     *                             state is invalid
     * @throws AuthorizationException When the actor is not authorized
     */
    public function execute(
        User $actor,
        User $target,
        string $actorCurrentPassword,
        string $newPassword,
    ): void {
        if (! Hash::check($actorCurrentPassword, (string) $actor->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Your current password is incorrect.',
            ]);
        }

        (new PasswordPolicy)->validate('new password', $newPassword, function (string $message): void {
            throw ValidationException::withMessages(['password' => $message]);
        });

        DB::transaction(function () use ($actor, $target, $newPassword): void {
            // The participants may have been loaded before the transaction;
            // reload them so the checks use current database state.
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
                    'user' => 'Activate or complete this account before managing its password.',
                ]);
            }

            $target->forceFill(['password' => $newPassword])->save();

            $this->auditLogger->log(
                $actor,
                $target,
                'user.password.set',
                [],
                [],
                'Administrative password reset.',
            );

            DB::connection(config('session.connection'))
                ->table(config('session.table'))
                ->where('user_id', $target->getKey())
                ->delete();
        });
    }
}
