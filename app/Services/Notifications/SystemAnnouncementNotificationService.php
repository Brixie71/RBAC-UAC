<?php

namespace App\Services\Notifications;

use App\Mail\SystemAnnouncementMailable;
use App\Models\User;
use App\Models\UserNotificationPreference;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * The optional-category sender: system announcements composed by an
 * administrator and delivered to every UAC account.
 *
 * The stored preference is resolved immediately before each delivery. A
 * recipient who disabled the category is recorded as a suppressed delivery
 * (never a failure) and receives nothing. Delivery is synchronous and a mail
 * failure is recorded per recipient without interrupting the remaining
 * audience.
 */
class SystemAnnouncementNotificationService
{
    public const NOTIFICATION_TYPE = 'system_announcement';

    public function __construct(
        private readonly NotificationPreferenceChecker $preferenceChecker,
        private readonly NotificationDeliveryRecorder $recorder,
        private readonly UserNotificationRecorder $inbox,
    ) {}

    /**
     * @return array{recipients: int, delivered: int, suppressed: int, failed: int}
     */
    public function sendToAllUsers(string $subject, string $body): array
    {
        $counts = ['recipients' => 0, 'delivered' => 0, 'suppressed' => 0, 'failed' => 0];

        User::query()
            ->chunkById(200, function ($users) use ($subject, $body, &$counts): void {
                foreach ($users as $user) {
                    $outcome = $this->send($user, $subject, $body);

                    $counts['recipients']++;
                    $counts[$outcome]++;
                }
            });

        return $counts;
    }

    /**
     * @return 'delivered'|'suppressed'|'failed'
     */
    public function send(User $user, string $subject, string $body): string
    {
        $recipient = (string) $user->email;

        if (! $this->preferenceChecker->allows($user, UserNotificationPreference::CATEGORY_SYSTEM_ANNOUNCEMENTS)) {
            $this->recorder->recordSuppressed($user, $recipient, self::NOTIFICATION_TYPE);

            return 'suppressed';
        }

        $this->inbox->record($user, self::NOTIFICATION_TYPE, $subject, $body);

        try {
            Mail::to($recipient)->send(new SystemAnnouncementMailable($subject, $body));

            $this->recorder->recordSuccess($user, $recipient, self::NOTIFICATION_TYPE);

            return 'delivered';
        } catch (Throwable $exception) {
            $this->recorder->recordFailure($user, $recipient, self::NOTIFICATION_TYPE, $exception);

            return 'failed';
        }
    }
}
