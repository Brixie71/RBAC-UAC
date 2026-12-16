<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\PendingTwoFactorLogin;
use App\Services\Auth\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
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

        if (! $this->twoFactor->hasConfirmed($user)) {
            return redirect()->route('two-factor.setup');
        }

        return view('auth.two-factor-challenge');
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

        if (! $this->twoFactor->hasConfirmed($user)) {
            return redirect()->route('two-factor.setup');
        }

        if (! $this->twoFactor->verifyChallenge($user, $validated['code'])) {
            throw ValidationException::withMessages([
                'code' => 'The authentication code is invalid or has already been used. Try a new code from your authenticator app.',
            ]);
        }

        $authenticated = $this->pending->complete($request);

        if ($authenticated === null) {
            return redirect()->route('login')
                ->with('error', 'Your sign-in session has expired. Please sign in again.');
        }

        return redirect()->intended(route('view.Home.php'));
    }
}
