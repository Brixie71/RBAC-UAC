<?php

namespace App\Services\Notifications;

use App\Mail\AccessChangedMailable;
use App\Mail\PasswordChangedMailable;
use App\Models\NotificationDelivery;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends mandatory account-security notifications: password changes and
 * access or role changes.
 *
 * These notifications cannot be disabled by users, are sent synchronously,
 * and are recorded through the immutable notification delivery recorder. A
 * send never throws: every outcome is persisted as one delivery row, so a
 * mail failure can never roll back the account operation that triggered it.
 */
class AccountSecurityNotificationService
{
    public const NOTIFICATION_TYPE_PASSWORD_CHANGED = 'password_changed';

    public const NOTIFICATION_TYPE_ACCESS_CHANGED = 'access_changed';

    public function __construct(
        private readonly NotificationDeliveryRecorder $recorder,
        private readonly UserNotificationRecorder $inbox,
    ) {}

    public function sendPasswordChanged(User $user): ?NotificationDelivery
    {
        return $this->send(
            $user,
            new PasswordChangedMailable(accountEmail: (string) $user->email),
            self::NOTIFICATION_TYPE_PASSWORD_CHANGED,
            'Your password was changed',
            sprintf(
                'Your %s password was changed. If this was not you, contact an administrator immediately.',
                (string) config('app.name', 'UAC'),
            ),
        );
    }

    /**
     * @param  array<int, string>  $previousLevelNames
     * @param  array<int, string>  $newLevelNames
     */
    public function sendAccessChanged(
        User $user,
        array $previousLevelNames,
        array $newLevelNames,
        ?string $roleName = null,
    ): ?NotificationDelivery {
        $previous = array_values($previousLevelNames);
        $new = array_values($newLevelNames);
        $body = sprintf(
            'Your access was changed from %s to %s.',
            implode(', ', $previous) ?: 'no access',
            implode(', ', $new) ?: 'no access',
        );

        if ($roleName !== null) {
            $body .= sprintf(' Role: %s.', $roleName);
        }

        return $this->send(
            $user,
            new AccessChangedMailable(
                previousLevelNames: $previous,
                newLevelNames: $new,
                roleName: $roleName,
            ),
            self::NOTIFICATION_TYPE_ACCESS_CHANGED,
            'Your access was changed',
            $body,
            [
                'previous_levels' => $previous,
                'new_levels' => $new,
                'role_name' => $roleName,
            ],
        );
    }

    /**
     * @param  array<string, mixed>|null  $context
     */
    private function send(
        User $user,
        Mailable $mailable,
        string $notificationType,
        string $title,
        string $body,
        ?array $context = null,
    ): ?NotificationDelivery {
        $recipient = (string) $user->email;

        $this->inbox->record($user, $notificationType, $title, $body, null, $context);

        try {
            Mail::to($recipient)->send($mailable);

            return $this->recorder->recordSuccess($user, $recipient, $notificationType, $context);
        } catch (Throwable $exception) {
            return $this->recorder->recordFailure($user, $recipient, $notificationType, $exception, $context);
        }
    }
}
