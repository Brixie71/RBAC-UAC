<?php

namespace App\Services\Notifications;

use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Str;
use Throwable;

/**
 * Writes the in-app copy of a notification for one recipient.
 *
 * The email delivery record stays the audit trail; this is the recipient's
 * inbox entry. Creation never throws and never stores secrets: callers pass
 * the same recipient-safe wording the email already carries.
 */
class UserNotificationRecorder
{
    /**
     * @param  array<string, mixed>|null  $data
     */
    public function record(
        User $user,
        string $type,
        string $title,
        ?string $body = null,
        ?string $url = null,
        ?array $data = null,
        ?User $sender = null,
    ): ?UserNotification {
        try {
            return UserNotification::query()->create([
                'user_id' => $user->getKey(),
                'sender_id' => $sender?->getKey(),
                'type' => Str::limit($type, 60, ''),
                'title' => Str::limit($title, 250),
                'body' => $body,
                'url' => $url,
                'data' => $data,
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }
}
