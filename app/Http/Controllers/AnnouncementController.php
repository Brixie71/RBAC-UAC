<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\NotificationDelivery;
use App\Models\User;
use App\Services\Notifications\SystemAnnouncementNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Administrator system announcements: compose a maintenance notice or release
 * announcement and deliver it to all other UAC accounts or a selected list.
 *
 * The signed-in sender is never delivered their own announcement; one
 * Delivered history row is recorded for them instead. Delivery respects each
 * recipient's system-announcement preference at send time; suppressed
 * recipients are recorded and counted, never treated as failures. The audit
 * entry stores the subject and aggregate outcome only, never the message body.
 */
class AnnouncementController extends Controller
{
    public function __construct(
        private readonly SystemAnnouncementNotificationService $announcements,
    ) {}

    public function index(Request $request): View
    {
        $senderId = $request->user()->getKey();

        return view('notifications.announcements', [
            'recipientCount' => User::query()->where('id', '!=', $senderId)->count(),
            'recipients' => User::query()
                ->where('id', '!=', $senderId)
                ->orderBy('name')
                ->get(['id', 'name', 'email']),
            'recentDeliveries' => NotificationDelivery::query()
                ->where('notification_type', SystemAnnouncementNotificationService::NOTIFICATION_TYPE)
                ->orderByDesc('id')
                ->limit(10)
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:5000'],
            'recipient_mode' => [
                'nullable',
                Rule::in([
                    SystemAnnouncementNotificationService::RECIPIENT_MODE_ALL,
                    SystemAnnouncementNotificationService::RECIPIENT_MODE_SELECTED,
                ]),
            ],
            'recipient_ids' => ['nullable', 'array'],
            'recipient_ids.*' => ['integer', 'exists:users,id'],
            'style' => ['nullable', Rule::in(Announcement::STYLES)],
            'position' => ['nullable', Rule::in(Announcement::POSITIONS)],
            'dismissible' => ['sometimes', 'boolean'],
        ]);

        $sender = $request->user();
        $recipientMode = $validated['recipient_mode']
            ?? SystemAnnouncementNotificationService::RECIPIENT_MODE_ALL;

        $recipientIds = array_values(array_unique(array_map(
            'intval',
            $validated['recipient_ids'] ?? [],
        )));
        $recipientIds = array_values(array_filter(
            $recipientIds,
            fn (int $id): bool => $id !== (int) $sender->getKey(),
        ));

        if (
            $recipientMode === SystemAnnouncementNotificationService::RECIPIENT_MODE_SELECTED
            && $recipientIds === []
        ) {
            throw ValidationException::withMessages([
                'recipient_ids' => 'Select at least one recipient other than yourself.',
            ]);
        }

        $style = $validated['style'] ?? 'info';
        $position = $validated['position'] ?? 'top';
        $dismissible = array_key_exists('dismissible', $validated)
            ? filter_var($validated['dismissible'], FILTER_VALIDATE_BOOLEAN)
            : true;

        Announcement::query()->create([
            'subject' => $validated['subject'],
            'body' => $validated['body'],
            'style' => $style,
            'position' => $position,
            'dismissible' => $dismissible,
            'created_by' => $sender->getKey(),
        ]);

        $outcome = $this->announcements->sendToAudience(
            $sender,
            $validated['subject'],
            $validated['body'],
            $recipientMode,
            $recipientIds,
        );

        AuditLog::query()->create([
            'user_id' => $sender->getKey(),
            'action' => 'announcement.sent',
            'subject_type' => null,
            'subject_id' => null,
            'description' => 'System Announcement',
            'old_values' => [],
            'new_values' => [
                'subject' => $validated['subject'],
                'recipient_mode' => $recipientMode,
                'recipients' => $outcome['recipients'],
                'delivered' => $outcome['delivered'],
                'suppressed' => $outcome['suppressed'],
                'failed' => $outcome['failed'],
                'style' => $style,
                'position' => $position,
                'dismissible' => $dismissible,
            ],
        ]);

        return redirect()
            ->route('add.Notifications.php')
            ->with('status', sprintf(
                'Announcement processed for %d %s: %d delivered, %d suppressed by preferences, %d failed.',
                $outcome['recipients'],
                $outcome['recipients'] === 1 ? 'account' : 'accounts',
                $outcome['delivered'],
                $outcome['suppressed'],
                $outcome['failed'],
            ));
    }
}
