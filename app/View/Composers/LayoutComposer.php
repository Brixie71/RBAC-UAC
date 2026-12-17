<?php

namespace App\View\Composers;

use App\Services\Authorization\Allow;
use App\Services\Authorization\PermissionResolver;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LayoutComposer
{
    public function __construct(private readonly PermissionResolver $permissions) {}

    public function compose(View $view): void
    {
        $user = Auth::user();

        $view->with('nav', [
            'users' => $user !== null && $this->permissions->allows($user, 'users', Allow::LIST),
            'user_access' => $user !== null && $this->permissions->allows($user, 'UserAccess.php', Allow::LIST),
            'role_access' => $user !== null && $this->permissions->allows($user, 'RoleAccess.php', Allow::LIST),
            'audit_logs' => $user !== null && $this->permissions->allows($user, 'AuditLogs.php', Allow::LIST),
            'notifications' => $user !== null && $this->permissions->allows($user, 'Notifications.php', Allow::LIST),
            'notification_announcements' => $user !== null && $this->permissions->allows($user, 'Notifications.php', Allow::ADD),
        ]);
    }
}
