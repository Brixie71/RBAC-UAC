<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Auth\PendingTwoFactorLogin;
use App\Services\Auth\TwoFactorService;
use App\Services\Authorization\Allow;
use App\Services\Authorization\PermissionResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(
        private readonly PermissionResolver $permissions,
        private readonly TwoFactorService $twoFactor,
        private readonly PendingTwoFactorLogin $pending,
    ) {}

    public function create(): View|RedirectResponse
    {
        $user = Auth::user();

        if ($user !== null && $this->permissions->allows($user, 'Home.php', Allow::VIEW)) {
            return redirect()->route('view.Home.php');
        }

        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');

        if (! config('uac.two_factor.enabled')) {
            if (! Auth::attempt($credentials, $remember)) {
                throw ValidationException::withMessages([
                    'email' => trans('auth.failed'),
                ]);
            }

            $request->session()->regenerate();
            $request->session()->put('auth_established_at', microtime(true));

            $user = $request->user();

            if ($user instanceof User) {
                $this->logAuthEvent($user, 'auth.login', 'Signed in');
            }

            return redirect()->intended(route('view.Home.php'));
        }

        $provider = Auth::guard('web')->getProvider();
        $user = $provider->retrieveByCredentials($credentials);

        if (! $user instanceof User || ! $provider->validateCredentials($user, $credentials)) {
            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        if ($this->twoFactor->hasConfirmed($user)) {
            $this->pending->start($request, $user, $remember);

            return redirect()->route('two-factor.challenge');
        }

        if (config('uac.two_factor.forced', true)) {
            $this->pending->start($request, $user, $remember);

            return redirect()->route('two-factor.setup');
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->put('auth_established_at', microtime(true));
        $this->logAuthEvent($user, 'auth.login', 'Signed in');

        return redirect()->intended(route('view.Home.php'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($user instanceof User) {
            $this->logAuthEvent($user, 'auth.logout', 'Signed out');
        }

        return redirect()->route('login')->with('status', 'You have been logged out.');
    }

    private function logAuthEvent(User $user, string $action, string $description): void
    {
        AuditLog::query()->create([
            'user_id' => $user->getKey(),
            'action' => $action,
            'subject_type' => User::class,
            'subject_id' => $user->getKey(),
            'description' => $description,
            'old_values' => null,
            'new_values' => null,
        ]);
    }
}
