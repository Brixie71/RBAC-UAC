<?php

namespace App\Services\Notifications;

use App\Mail\SystemAnnouncementMailable;
use App\Models\User;
use App\Models\UserNotificationPreference;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * The optional-category sender: system announcements composed by an
 * administrator and delivered to the chosen UAC accounts.
 *
 * The sender is never a recipient of their own announcement. Instead, one
 * Delivered history row is recorded for the sender. The stored preference is
 * resolved immediately before each delivery. A recipient who disabled the
 * category is recorded as a suppressed delivery (never a failure) and receives
 * nothing. Delivery is synchronous and a mail failure is recorded per
 * recipient without interrupting the remaining audience.
 */
class SystemAnnouncementNotificationService
{
    public const NOTIFICATION_TYPE = 'system_announcement';

    public const RECIPIENT_MODE_ALL = 'all';

    public const RECIPIENT_MODE_SELECTED = 'selected';

    public function __construct(
        private readonly NotificationPreferenceChecker $preferenceChecker,
        private readonly NotificationDeliveryRecorder $recorder,
        private readonly UserNotificationRecorder $inbox,
    ) {}

    /**
     * @param  array<int, int|string>  $recipientIds
     * @return array{recipients: int, delivered: int, suppressed: int, failed: int}
     */
    public function sendToAudience(
        User $sender,
        string $subject,
        string $body,
        string $recipientMode = self::RECIPIENT_MODE_ALL,
        array $recipientIds = [],
    ): array {
        $counts = ['recipients' => 0, 'delivered' => 0, 'suppressed' => 0, 'failed' => 0];

        $query = User::query()->where('id', '!=', $sender->getKey());

        if ($recipientMode === self::RECIPIENT_MODE_SELECTED) {
            $query->whereIn('id', array_map('intval', $recipientIds));
        }

        $query->chunkById(200, function ($users) use ($sender, $subject, $body, &$counts): void {
            foreach ($users as $user) {
                $outcome = $this->deliver($sender, $user, $subject, $body);

                $counts['recipients']++;
                $counts[$outcome]++;
            }
        });

        $sentCopy = $this->inbox->record(
            $sender,
            self::NOTIFICATION_TYPE,
            $subject,
            $body,
            null,
            ['delivered' => true, 'recipients' => $counts['recipients']],
            $sender,
        );
        $sentCopy?->markAsRead();

        return $counts;
    }

    /**
     * @return 'delivered'|'suppressed'|'failed'
     */
    private function deliver(User $sender, User $recipient, string $subject, string $body): string
    {
        $recipientEmail = (string) $recipient->email;

        if (! $this->preferenceChecker->allows($recipient, UserNotificationPreference::CATEGORY_SYSTEM_ANNOUNCEMENTS)) {
            $this->recorder->recordSuppressed($recipient, $recipientEmail, self::NOTIFICATION_TYPE);

            return 'suppressed';
        }

        $this->inbox->record($recipient, self::NOTIFICATION_TYPE, $subject, $body, null, null, $sender);

        try {
            Mail::to($recipientEmail)->send(new SystemAnnouncementMailable($subject, $body));

            $this->recorder->recordSuccess($recipient, $recipientEmail, self::NOTIFICATION_TYPE);

            return 'delivered';
        } catch (Throwable $exception) {
            $this->recorder->recordFailure($recipient, $recipientEmail, self::NOTIFICATION_TYPE, $exception);

            return 'failed';
        }
    }
}
