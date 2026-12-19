<?php

namespace App\View\Composers;

use App\Services\Authorization\Allow;
use App\Services\Authorization\PermissionResolver;
use App\Services\Settings\EmailVerificationGate;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LayoutComposer
{
    public function __construct(
        private readonly PermissionResolver $permissions,
        private readonly EmailVerificationGate $emailVerification,
    ) {}

    public function compose(View $view): void
    {
        $user = Auth::user();

        $view->with('nav', [
            'profile' => $user !== null && $this->emailVerification->isEnabled(),
            'users' => $user !== null && $this->permissions->allows($user, 'users', Allow::LIST),
            'user_access' => $user !== null && $this->permissions->allows($user, 'UserAccess.php', Allow::LIST),
            'role_access' => $user !== null && $this->permissions->allows($user, 'RoleAccess.php', Allow::LIST),
            'audit_logs' => $user !== null && $this->permissions->allows($user, 'AuditLogs.php', Allow::LIST),
            'notifications' => $user !== null && $this->permissions->allows($user, 'Notifications.php', Allow::LIST),
            'notification_announcements' => $user !== null && $this->permissions->allows($user, 'Notifications.php', Allow::ADD),
            'email_verification_settings' => $user !== null && $this->permissions->allows($user, 'EmailVerification.php', Allow::LIST),
        ]);
    }
}
