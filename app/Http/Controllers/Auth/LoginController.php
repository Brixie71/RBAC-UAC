<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Auth\PendingTwoFactorLogin;
use App\Services\Auth\TwoFactorService;
use App\Services\Authorization\ForceLogout;
use App\Services\Settings\EmailVerificationGate;
use App\Services\Settings\OperationalSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(
        private readonly TwoFactorService $twoFactor,
        private readonly PendingTwoFactorLogin $pending,
        private readonly EmailVerificationGate $emailVerification,
        private readonly ForceLogout $forceLogout,
        private readonly OperationalSettings $operations,
    ) {}

    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('portal.index');
        }

        return view('auth.login', [
            'announcements' => Announcement::query()
                ->orderByDesc('id')
                ->limit(10)
                ->get(),
            'maintenanceMessage' => $this->operations->maintenanceMessage(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');

        $provider = Auth::guard('web')->getProvider();
        $user = $provider->retrieveByCredentials($credentials);

        if (! $user instanceof User || ! $provider->validateCredentials($user, $credentials)) {
            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        if ($user->account_status !== 'active') {
            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        if ($user->password_reset_required) {
            throw ValidationException::withMessages([
                'email' => 'Your password must be reset before signing in. Please use the password reset link emailed to you.',
            ]);
        }

        if ($this->emailVerification->isEnabled() && $user->email_verified_at === null) {
            throw ValidationException::withMessages([
                'email' => 'Please verify your email address before signing in using the verification link emailed to you. If you need a new link, visit '.route('email-verification.resend.show').'.',
            ]);
        }

        if (! config('uac.two_factor.enabled')) {
            Auth::login($user, $remember);
            $request->session()->regenerate();
            $request->session()->put('auth_established_at', microtime(true));
            $this->forceLogout->stampSession($user, $request->session());
            $this->logAuthEvent($user, 'auth.login', 'Signed in');

            return redirect()->route('portal.index');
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
        $this->forceLogout->stampSession($user, $request->session());
        $this->logAuthEvent($user, 'auth.login', 'Signed in');

        return redirect()->route('portal.index');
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
