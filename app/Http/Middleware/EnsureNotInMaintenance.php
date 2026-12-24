<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Authorization\PermissionResolver;
use App\Services\Settings\OperationalSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shows the configured maintenance message to non-administrators.
 *
 * Sign-in and two-factor routes stay reachable so an administrator can sign in
 * and continue working while maintenance mode is active.
 */
class EnsureNotInMaintenance
{
    public function __construct(
        private readonly OperationalSettings $settings,
        private readonly PermissionResolver $permissions,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $message = $this->settings->maintenanceMessage();

        if ($message === null) {
            return $next($request);
        }

        if ($request->routeIs('login', 'login.store', 'logout', 'two-factor.*')) {
            return $next($request);
        }

        $user = $request->user();

        if (
            $user instanceof User
            && (
                $this->permissions->holdsAdminLevel($user)
                || $this->permissions->isAdmin($user, 'AppearanceSettings.php')
            )
        ) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['message' => $message], 503);
        }

        return response()->view('errors.maintenance', [
            'message' => $message,
        ], 503);
    }
}
