<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Models\UserTwoFactorAuthentication;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class TwoFactorService
{
    public function __construct(private readonly TwoFactorAuthenticator $authenticator) {}

    public function hasConfirmed(User $user): bool
    {
        $record = $this->findForUser($user);

        return $record !== null
            && $record->confirmed_at !== null
            && is_string($record->secret)
            && $record->secret !== '';
    }

    public function findForUser(User $user): ?UserTwoFactorAuthentication
    {
        return UserTwoFactorAuthentication::query()
            ->where('user_id', $user->getKey())
            ->first();
    }

    /**
     * @return array{record: UserTwoFactorAuthentication, backup_codes: array<int, string>}
     */
    public function beginSetup(User $user): array
    {
        $secret = $this->authenticator->generateSecret();
        $backupCodes = $this->authenticator->generateBackupCodes(
            (int) config('uac.two_factor.backup_code_count', 10),
            (int) config('uac.two_factor.backup_code_length', 8),
        );

        $hashedCodes = array_map(
            fn (string $code): string => Hash::make($code),
            $backupCodes,
        );

        $record = UserTwoFactorAuthentication::query()->updateOrCreate(
            ['user_id' => $user->getKey()],
            [
                'secret' => $secret,
                'recovery_codes' => $hashedCodes,
                'confirmed_at' => null,
                'last_used_timestep' => null,
            ],
        );

        return [
            'record' => $record,
            'backup_codes' => $backupCodes,
        ];
    }

    public function confirmSetup(User $user, string $code): bool
    {
        $record = $this->findForUser($user);

        if ($record === null || $record->confirmed_at !== null) {
            return false;
        }

        $timestep = $this->authenticator->verifyCode(
            $record->secret,
            $code,
            now()->timestamp,
            $this->window(),
            $this->digits(),
            $this->period(),
        );

        if ($timestep === null) {
            return false;
        }

        $record->update([
            'confirmed_at' => now(),
            'last_used_timestep' => $timestep,
        ]);

        return true;
    }

    public function verifyChallenge(User $user, string $code): bool
    {
        return DB::transaction(function () use ($user, $code): bool {
            $record = UserTwoFactorAuthentication::query()
                ->where('user_id', $user->getKey())
                ->lockForUpdate()
                ->first();

            if ($record === null || $record->confirmed_at === null || ! is_string($record->secret)) {
                return false;
            }

            $normalized = trim($code);
            $timestep = $this->authenticator->verifyCode(
                $record->secret,
                $normalized,
                now()->timestamp,
                $this->window(),
                $this->digits(),
                $this->period(),
            );

            if ($timestep !== null
                && ($record->last_used_timestep === null || $timestep > $record->last_used_timestep)) {
                $record->update(['last_used_timestep' => $timestep]);

                return true;
            }

            $backupCode = strtoupper(preg_replace('/\s+/', '', $normalized) ?? '');
            $hashes = is_array($record->recovery_codes) ? $record->recovery_codes : [];

            foreach ($hashes as $index => $hash) {
                if (is_string($hash) && $backupCode !== '' && Hash::check($backupCode, $hash)) {
                    unset($hashes[$index]);
                    $record->update(['recovery_codes' => array_values($hashes)]);

                    return true;
                }
            }

            return false;
        });
    }

    public function provisioningUri(User $user, string $secret): string
    {
        $issuer = (string) (config('uac.two_factor.issuer') ?: config('app.name', 'UAC'));

        return $this->authenticator->otpauthUri(
            $issuer,
            $user->email,
            $secret,
            $this->digits(),
            $this->period(),
        );
    }

    private function digits(): int
    {
        return (int) config('uac.two_factor.code_length', 6);
    }

    private function period(): int
    {
        return (int) config('uac.two_factor.period', 30);
    }

    private function window(): int
    {
        return (int) config('uac.two_factor.window', 1);
    }
}
