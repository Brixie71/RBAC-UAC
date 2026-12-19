<?php

namespace App\Services\Auth;

use App\Models\UserEmailAddress;
use Illuminate\Support\Facades\DB;

/**
 * Backfill the account lifecycle for users that predate the feature.
 *
 * Existing credentials, access assignments, two-factor records, sessions, and
 * remember tokens are deliberately left untouched.
 */
class LegacyAccountBackfill
{
    public static function run(): void
    {
        $timestamp = now();

        DB::table('users')
            ->whereNull('email_verified_at')
            ->update([
                'email_verified_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)'),
            ]);

        DB::table('users')->update([
            'account_status' => 'active',
        ]);

        DB::table('users')
            ->select(['id', 'email', 'email_verified_at', 'created_at'])
            ->orderBy('id')
            ->chunk(500, function ($users) use ($timestamp): void {
                foreach ($users as $user) {
                    DB::table('user_email_addresses')->updateOrInsert(
                        [
                            'user_id' => $user->id,
                            'email' => $user->email,
                        ],
                        [
                            'status' => UserEmailAddress::STATUS_CURRENT,
                            'verified_at' => $user->email_verified_at ?? $user->created_at ?? $timestamp,
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ],
                    );
                }
            });
    }
}
