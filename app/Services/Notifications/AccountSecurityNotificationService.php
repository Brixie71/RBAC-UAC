<?php

namespace App\Services\Notifications;

use App\Mail\AccessChangedMailable;
use App\Mail\PasswordChangedMailable;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Queues mandatory account-security notifications: password changes and
 * access or role changes.
 *
 * These notifications cannot be disabled by users. The inbox row is written
 * immediately and the mailable records the delivery outcome from the
 * worker's success or failure path, so a mail failure can never roll back
 * the account operation that triggered it. Dispatching never throws.
 */
class AccountSecurityNotificationService
{
    public const NOTIFICATION_TYPE_PASSWORD_CHANGED = 'password_changed';

    public const NOTIFICATION_TYPE_ACCESS_CHANGED = 'access_changed';

    public function __construct(
        private readonly UserNotificationRecorder $inbox,
    ) {}

    public function sendPasswordChanged(User $user): void
    {
        $this->send(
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
    ): void {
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

        $this->send(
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
    ): void {
        $recipient = (string) $user->email;

        $this->inbox->record($user, $notificationType, $title, $body, null, $context);

        $mailable->recordDelivery($user, $recipient, $notificationType, $context);

        try {
            Mail::to($recipient)->send($mailable);
        } catch (Throwable $exception) {
            report($exception);
            $mailable->failed($exception);
        }
    }
}
