<?php

namespace App\Services\Authorization;

use App\Models\User;
use App\Models\UserSessionRevocation;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class ForceLogout
{
    public const EPOCH_SESSION_KEY = 'auth_session_epoch';

    public const REASON_ACCESS_CHANGED = 'access_changed';

    public const REASON_OWN_PASSWORD_CHANGED = 'own_password_changed';

    public const REASON_PASSWORD_SET = 'password_set';

    public const REASON_FORCED_RESET = 'forced_reset';

    /**
     * Revoke all of the user's sessions because access changed.
     */
    public function force(User $user): void
    {
        $this->revokeAll($user, self::REASON_ACCESS_CHANGED);
    }

    /**
     * Revoke every session of the user, including any previous exemption.
     */
    public function revokeAll(User $user, string $reason): int
    {
        return $this->revoke($user, null, $reason);
    }

    /**
     * Revoke every session of the user except the given current session.
     */
    public function revokeOthers(User $user, string $currentSessionId, string $reason): int
    {
        return $this->revoke($user, $currentSessionId, $reason);
    }

    /**
     * Current revocation epoch, or 0 when the user has never been revoked.
     */
    public function currentEpoch(User $user): int
    {
        return (int) (UserSessionRevocation::query()
            ->whereKey($user->getKey())
            ->value('epoch') ?? 0);
    }

    /**
     * Stamp the user's current revocation epoch into the active session.
     */
    public function stampSession(User $user, Session $session): void
    {
        $session->put(self::EPOCH_SESSION_KEY, $this->currentEpoch($user));
    }

    /**
     * Return null when the session is allowed, or the revocation reason when
     * the session must be logged out.
     */
    public function revocationReason(User $user, Session $session): ?string
    {
        $state = UserSessionRevocation::query()->find($user->getKey());

        if ($state === null) {
            return null;
        }

        $epoch = $session->get(self::EPOCH_SESSION_KEY);
        $sessionEpoch = is_numeric($epoch) ? (int) $epoch : 0;

        if ($sessionEpoch === (int) $state->epoch) {
            return null;
        }

        if (
            is_string($state->exempt_session_id)
            && $state->exempt_session_id !== ''
            && hash_equals($state->exempt_session_id, $session->getId())
        ) {
            return null;
        }

        return $state->reason ?? '';
    }

    private function revoke(User $user, ?string $exemptSessionId, string $reason): int
    {
        return DB::transaction(function () use ($user, $exemptSessionId, $reason): int {
            $lockedUser = User::query()->lockForUpdate()->find($user->getKey());

            if ($lockedUser === null) {
                throw new RuntimeException('Cannot revoke sessions for an account that no longer exists.');
            }

            $state = UserSessionRevocation::query()
                ->lockForUpdate()
                ->find($lockedUser->getKey());

            $epoch = (int) ($state?->epoch ?? 0) + 1;

            UserSessionRevocation::query()->updateOrCreate(
                ['user_id' => $lockedUser->getKey()],
                [
                    'epoch' => $epoch,
                    'exempt_session_id' => $exemptSessionId,
                    'reason' => $reason,
                ],
            );

            $token = Str::random(60);
            $lockedUser->forceFill(['remember_token' => $token])->save();

            $user->forceFill(['remember_token' => $token]);
            $user->syncOriginalAttribute('remember_token');

            return $epoch;
        });
    }
}
