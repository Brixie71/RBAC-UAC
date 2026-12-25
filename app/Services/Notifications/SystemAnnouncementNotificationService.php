<?php

namespace App\Services\Notifications;

use App\Mail\SystemAnnouncementMailable;
use App\Models\User;
use App\Models\UserNotificationPreference;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * The optional-category sender: system announcements composed by an
 * administrator and queued to the chosen UAC accounts.
 *
 * The sender is never a recipient of their own announcement. Instead, one
 * Delivered history row is recorded for the sender. The stored preference is
 * resolved immediately before each queued delivery. A recipient who disabled
 * the category is recorded as a suppressed delivery (never a failure) and
 * receives nothing. Mail is queued per recipient so fan-out returns promptly;
 * each queued mailable records its delivered or failed outcome in the worker.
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
     * @return array{recipients: int, queued: int, suppressed: int}
     */
    public function sendToAudience(
        User $sender,
        string $subject,
        string $body,
        string $recipientMode = self::RECIPIENT_MODE_ALL,
        array $recipientIds = [],
    ): array {
        $counts = ['recipients' => 0, 'queued' => 0, 'suppressed' => 0];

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
            ['queued' => true, 'recipients' => $counts['recipients']],
            $sender,
        );
        $sentCopy?->markAsRead();

        return $counts;
    }

    /**
     * @return 'queued'|'suppressed'
     */
    private function deliver(User $sender, User $recipient, string $subject, string $body): string
    {
        $recipientEmail = (string) $recipient->email;

        if (! $this->preferenceChecker->allows($recipient, UserNotificationPreference::CATEGORY_SYSTEM_ANNOUNCEMENTS)) {
            $this->recorder->recordSuppressed($recipient, $recipientEmail, self::NOTIFICATION_TYPE);

            return 'suppressed';
        }

        $this->inbox->record($recipient, self::NOTIFICATION_TYPE, $subject, $body, null, null, $sender);

        $mailable = new SystemAnnouncementMailable($subject, $body);
        $mailable->recordDelivery($recipient, $recipientEmail, self::NOTIFICATION_TYPE);

        try {
            Mail::to($recipientEmail)->send($mailable);
        } catch (Throwable $exception) {
            report($exception);
            $mailable->failed($exception);
        }

        return 'queued';
    }
}
