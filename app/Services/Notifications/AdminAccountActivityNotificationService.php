<?php

namespace App\Services\Notifications;

use App\Models\User;

/**
 * Records in-app account-activity notifications for the administrator who
 * added a user.
 *
 * The recipient is always the user's recorded `added_by` account. Notifications
 * are written to the existing inbox feed only (no email delivery rows), so the
 * existing bell and popup stack display them automatically. Missing or deleted
 * adders are skipped rather than broadcast to other administrators.
 */
class AdminAccountActivityNotificationService
{
    public const NOTIFICATION_TYPE_USER_ADDED = 'admin_user_added';

    public const NOTIFICATION_TYPE_PASSWORD_SET = 'admin_user_password_set';

    public const NOTIFICATION_TYPE_ACCOUNT_VERIFIED = 'admin_user_verified';

    public function __construct(
        private readonly UserNotificationRecorder $inbox,
    ) {}

    public function userAdded(User $user): void
    {
        $status = $user->account_status === 'invited'
            ? ' and is pending activation'
            : '';

        $this->notify(
            $user,
            self::NOTIFICATION_TYPE_USER_ADDED,
            'New user added',
            sprintf(
                '%s (%s) has been added%s.',
                $this->displayName($user),
                (string) $user->email,
                $status,
            ),
        );
    }

    public function passwordSet(User $user): void
    {
        $this->notify(
            $user,
            self::NOTIFICATION_TYPE_PASSWORD_SET,
            'User set up password',
            sprintf(
                '%s (%s) has set up their password and is pending email verification.',
                $this->displayName($user),
                (string) $user->email,
            ),
        );
    }

    public function accountVerified(User $user): void
    {
        $this->notify(
            $user,
            self::NOTIFICATION_TYPE_ACCOUNT_VERIFIED,
            'User verified account',
            sprintf(
                '%s (%s) has verified their account and is now active.',
                $this->displayName($user),
                (string) $user->email,
            ),
        );
    }

    private function notify(User $user, string $type, string $title, string $body): void
    {
        $addedBy = $user->added_by;

        if ($addedBy === null) {
            return;
        }

        $recipient = User::query()->find((int) $addedBy);

        if ($recipient === null) {
            return;
        }

        $this->inbox->record(
            $recipient,
            $type,
            $title,
            $body,
            route('edit.users', $user),
            [
                'target_user_id' => (int) $user->getKey(),
                'target_email' => (string) $user->email,
            ],
        );
    }

    private function displayName(User $user): string
    {
        $name = trim((string) $user->name);

        return $name !== '' ? $name : (string) $user->email;
    }
}
