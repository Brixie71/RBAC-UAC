<?php

namespace App\Services\Auth;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\Authorization\ForceLogout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PendingTwoFactorLogin
{
    public const SESSION_KEY = 'two_factor_login';

    public function __construct(private readonly ForceLogout $forceLogout) {}

    public function start(Request $request, User $user, bool $remember = false): void
    {
        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, [
            'user_id' => $user->getKey(),
            'remember' => $remember,
        ]);
    }

    public function user(Request $request): ?User
    {
        $payload = $request->session()->get(self::SESSION_KEY);

        if (! is_array($payload) || ! isset($payload['user_id'])) {
            return null;
        }

        $user = User::query()->find($payload['user_id']);

        if ($user === null) {
            $this->clear($request);
        }

        return $user;
    }

    public function remember(Request $request): bool
    {
        $payload = $request->session()->get(self::SESSION_KEY);

        return is_array($payload) && (bool) ($payload['remember'] ?? false);
    }

    /**
     * @return array<int, string>
     */
    public function setupCodes(Request $request): array
    {
        $payload = $request->session()->get(self::SESSION_KEY);

        if (! is_array($payload) || ! isset($payload['setup_codes']) || ! is_array($payload['setup_codes'])) {
            return [];
        }

        return array_values(array_filter($payload['setup_codes'], 'is_string'));
    }

    /**
     * @param  array<int, string>  $codes
     */
    public function storeSetupCodes(Request $request, array $codes): void
    {
        $payload = $request->session()->get(self::SESSION_KEY);

        if (! is_array($payload) || ! isset($payload['user_id'])) {
            return;
        }

        $payload['setup_codes'] = array_values($codes);
        $request->session()->put(self::SESSION_KEY, $payload);
    }

    public function clear(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEY);
    }

    public function complete(Request $request): ?User
    {
        $user = $this->user($request);

        if ($user === null) {
            return null;
        }

        $remember = $this->remember($request);

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $this->clear($request);
        $request->session()->put('auth_established_at', microtime(true));
        $this->forceLogout->stampSession($user, $request->session());

        AuditLog::query()->create([
            'user_id' => $user->getKey(),
            'action' => 'auth.login',
            'subject_type' => User::class,
            'subject_id' => $user->getKey(),
            'description' => 'Signed in',
            'old_values' => null,
            'new_values' => null,
        ]);

        return $user;
    }
}
