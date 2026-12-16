<?php

namespace App\Services\Authorization;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ForceLogout
{
    private const CACHE_PREFIX = 'uac:force-logout:';

    /**
     * Revoke the user's remembered login, database sessions, and active session stamps.
     */
    public function force(User $user): void
    {
        $user->forceFill(['remember_token' => Str::random(60)])->save();

        Cache::forever(self::CACHE_PREFIX.$user->getKey(), microtime(true));

        if (Schema::hasTable(config('session.table', 'sessions'))) {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->getKey())
                ->delete();
        }
    }

    /**
     * Determine whether a session established at the given timestamp has been revoked.
     */
    public function isRevoked(User $user, float $establishedAt): bool
    {
        $revokedAt = Cache::get(self::CACHE_PREFIX.$user->getKey());

        return is_numeric($revokedAt) && $establishedAt <= (float) $revokedAt;
    }
}
