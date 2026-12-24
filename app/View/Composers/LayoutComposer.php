<?php

namespace App\View\Composers;

use App\Models\Announcement;
use App\Services\Authorization\Allow;
use App\Services\Authorization\PermissionResolver;
use App\Services\Settings\EmailVerificationGate;
use App\Services\Theme\ThemePolicyService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LayoutComposer
{
    public function __construct(
        private readonly PermissionResolver $permissions,
        private readonly EmailVerificationGate $emailVerification,
        private readonly ThemePolicyService $themes,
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
            'appearance_settings' => $user !== null && (
                $this->permissions->holdsAdminLevel($user)
                || $this->permissions->allows($user, 'AppearanceSettings.php', Allow::LIST)
            ),
        ]);

        $view->with('menuConfig', $this->themes->menuConfiguration($user));
        $view->with('dashboardWidgets', $this->themes->dashboardConfiguration($user));

        $announcementsQuery = Announcement::query()
            ->orderByDesc('id')
            ->limit(10);

        if ($user !== null) {
            $announcementsQuery->whereDoesntHave(
                'dismissedBy',
                fn ($query) => $query->where('users.id', $user->getKey()),
            );
        }

        $announcements = $announcementsQuery->get();

        $view->with('siteAnnouncements', [
            'top' => $announcements->where('position', 'top')->values(),
            'inline' => $announcements->where('position', 'inline')->values(),
        ]);
    }
}
