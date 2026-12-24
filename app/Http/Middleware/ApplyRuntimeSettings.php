<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Settings\OperationalSettings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies operational settings at runtime: session lifetime, idle timeout
 * handling, password-rule hints, and the shared maintenance message.
 */
class ApplyRuntimeSettings
{
    public function __construct(
        private readonly OperationalSettings $settings,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $values = $this->settings->all();
        $timeoutMinutes = (int) $values['session_timeout_minutes'];

        config([
            'session.lifetime' => $timeoutMinutes,
        ]);

        View::share([
            'operationalSettings' => $values,
            'passwordRulesSummary' => $this->settings->passwordRulesSummary(),
            'passwordMinLength' => $this->settings->passwordMinLength(),
            'sessionTimeoutMinutes' => $timeoutMinutes,
            'idleWarningSeconds' => (int) $values['idle_warning_seconds'],
        ]);

        $user = $request->user();

        if ($request->routeIs('logout')) {
            return $next($request);
        }

        $isBackgroundPoll = $request->routeIs('notifications.feed');

        if (
            $user instanceof User
            && $request->hasSession()
        ) {
            $lastActivity = $request->session()->get('uac.last_activity_at');
            $expired = is_numeric($lastActivity)
                && (microtime(true) - (float) $lastActivity) > ($timeoutMinutes * 60);

            if ($expired) {
                if ($request->expectsJson() || $request->is('api/*') || $isBackgroundPoll) {
                    return response()->json(['message' => 'Your session expired due to inactivity.'], 401);
                }

                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()
                    ->route('login')
                    ->with('error', 'Your session expired due to inactivity. Please sign in again.');
            }

            if (! $isBackgroundPoll) {
                $request->session()->put('uac.last_activity_at', microtime(true));
            }
        }

        return $next($request);
    }
}
