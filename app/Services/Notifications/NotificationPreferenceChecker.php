<?php

namespace App\Services\Notifications;

use App\Models\User;
use App\Models\UserNotificationPreference;

/**
 * Resolves the current notification preference immediately before delivery.
 *
 * Only optional categories consult the stored preference. Mandatory security
 * notifications are always allowed, and an unrecognized category fails open
 * so a naming mistake can never silence mandatory mail. A user without a
 * preference row receives system announcements by default.
 */
class NotificationPreferenceChecker
{
    public function allows(User $user, string $category): bool
    {
        $preferences = $user->notificationPreference()->first();

        return match ($category) {
            UserNotificationPreference::CATEGORY_SYSTEM_ANNOUNCEMENTS => $preferences?->system_announcements_enabled ?? true,
            default => true,
        };
    }
}
