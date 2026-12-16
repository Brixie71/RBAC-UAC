<?php

namespace App\Http\Middleware;

use App\Services\Authorization\ForceLogout;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSessionNotRevoked
{
    public function __construct(private readonly ForceLogout $forceLogout) {}

    /**
     * Log out a user whose access was changed after their session was created.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null) {
            $establishedAt = $request->session()->get('auth_established_at');

            if (is_numeric($establishedAt) && $this->forceLogout->isRevoked($user, (float) $establishedAt)) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->with('error', 'Your account access was changed by an administrator.');
            }
        }

        return $next($request);
    }
}
