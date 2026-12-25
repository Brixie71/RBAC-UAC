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
     * Log out a user whose session was revoked after it was created.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null) {
            if (
                ! $request->session()->has(ForceLogout::EPOCH_SESSION_KEY)
                && Auth::guard('web')->viaRemember()
            ) {
                $this->forceLogout->stampSession($user, $request->session());
            }

            $reason = $this->forceLogout->revocationReason($user, $request->session());

            if ($reason !== null) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                $message = $reason === ForceLogout::REASON_ACCESS_CHANGED
                    ? 'Your account access was changed by an administrator.'
                    : 'Your session has ended. Please sign in again.';

                return redirect()->route('login')->with('error', $message);
            }
        }

        return $next($request);
    }
}
