<?php

namespace App\Http\Middleware;

use App\Services\Authorization\Allow;
use App\Services\Authorization\PermissionResolver;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use LogicException;
use Symfony\Component\HttpFoundation\Response;

class PermissionMiddleware
{
    /**
     * Route-name action to permission bit map.
     *
     * @var array<string, Allow>
     */
    private const ACTION_BITS = [
        'view' => Allow::VIEW,
        'edit' => Allow::EDIT,
        'update' => Allow::EDIT,
        'add' => Allow::ADD,
        'create' => Allow::ADD,
        'store' => Allow::ADD,
        'delete' => Allow::DELETE,
        'destroy' => Allow::DELETE,
        'search' => Allow::SEARCH,
        'query' => Allow::SEARCH,
        'list' => Allow::LIST,
        'report' => Allow::LIST,
        'import' => Allow::IMPORT,
        'export' => Allow::EXPORT,
        'lookup' => Allow::LOOKUP,
        'push' => Allow::PUSH,
        'admin' => Allow::ADMIN,
        'permission' => Allow::ADMIN,
        'apply' => Allow::EDIT,
    ];

    public function __construct(private readonly PermissionResolver $permissions) {}

    /**
     * Handle an incoming request.
     *
     * Route names use the "action.table" form, e.g. "list.users".
     */
    public function handle(Request $request, Closure $next): Response
    {
        $routeName = $request->route()?->getName();

        if (! is_string($routeName) || ! str_contains($routeName, '.')) {
            throw new LogicException('Routes using the permission middleware must be named "action.table".');
        }

        [$action, $table] = explode('.', $routeName, 2);

        if (! isset(self::ACTION_BITS[$action])) {
            throw new LogicException("Unknown permission action [{$action}] for route [{$routeName}].");
        }

        $bit = self::ACTION_BITS[$action];
        $user = $request->user();

        if ($user !== null && $this->permissions->allows($user, $table, $bit)) {
            return $next($request);
        }

        $message = 'You do not have permission to access this page.';

        if ($user !== null) {
            if (
                $action !== 'list'
                && $this->permissions->allows($user, $table, Allow::LIST)
                && Route::has('list.'.$table)
                && $routeName !== 'list.'.$table
            ) {
                return redirect()->route('list.'.$table)->with('error', $message);
            }

            if (
                $routeName !== 'view.Home.php'
                && $this->permissions->allows($user, 'Home.php', Allow::VIEW)
            ) {
                return redirect()->route('view.Home.php')->with('error', $message);
            }
        }

        return redirect()->route('login')->with('error', $message);
    }
}
