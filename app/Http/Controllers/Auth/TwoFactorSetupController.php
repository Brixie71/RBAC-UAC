<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\UserTwoFactorAuthentication;
use App\Services\Auth\PendingTwoFactorLogin;
use App\Services\Auth\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorSetupController extends Controller
{
    public function __construct(
        private readonly PendingTwoFactorLogin $pending,
        private readonly TwoFactorService $twoFactor,
    ) {}

    public function create(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('view.Home.php');
        }

        $user = $this->pending->user($request);

        if ($user === null) {
            return redirect()->route('login')
                ->with('error', 'Your sign-in session has expired. Please sign in again.');
        }

        if ($this->twoFactor->hasConfirmed($user)) {
            return redirect()->route('two-factor.challenge');
        }

        $record = UserTwoFactorAuthentication::query()->where('user_id', $user->getKey())->first();
        $backupCodes = $this->pending->setupCodes($request);

        if ($record === null || $record->confirmed_at !== null || $backupCodes === []) {
            $setup = $this->twoFactor->beginSetup($user);
            $record = $setup['record'];
            $backupCodes = $setup['backup_codes'];
            $this->pending->storeSetupCodes($request, $backupCodes);
        }

        return view('auth.two-factor-setup', [
            'secret' => $record->secret,
            'provisioningUri' => $this->twoFactor->provisioningUri($user, $record->secret),
            'backupCodes' => $backupCodes,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32'],
        ]);

        $user = $this->pending->user($request);

        if ($user === null) {
            return redirect()->route('login')
                ->with('error', 'Your sign-in session has expired. Please sign in again.');
        }

        if ($this->twoFactor->hasConfirmed($user)) {
            return redirect()->route('two-factor.challenge');
        }

        if (! $this->twoFactor->confirmSetup($user, $validated['code'])) {
            throw ValidationException::withMessages([
                'code' => 'The authentication code is invalid. Check that your authenticator app is using the correct time and enter the current code.',
            ]);
        }

        $authenticated = $this->pending->complete($request);

        if ($authenticated === null) {
            return redirect()->route('login')
                ->with('error', 'Your sign-in session has expired. Please sign in again.');
        }

        return redirect()->intended(route('view.Home.php'));
    }

    public function cancel(Request $request): RedirectResponse
    {
        $this->pending->clear($request);

        return redirect()->route('login')->with('status', 'Sign-in cancelled.');
    }
}
