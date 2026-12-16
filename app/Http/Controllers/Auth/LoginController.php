<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Authorization\Allow;
use App\Services\Authorization\PermissionResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(private readonly PermissionResolver $permissions) {}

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

        if (config('uac.two_factor.enabled')) {
            throw ValidationException::withMessages([
                'email' => 'Two-factor authentication is enabled but not yet implemented. Disable UAC_TWO_FACTOR_ENABLED until the challenge flow is built.',
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        $request->session()->regenerate();
        $request->session()->put('auth_established_at', microtime(true));

        return redirect()->intended(route('view.Home.php'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been logged out.');
    }
}
