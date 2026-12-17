<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\NotificationDelivery;
use App\Models\User;
use App\Services\Notifications\SystemAnnouncementNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Administrator system announcements: compose a maintenance notice or
 * release announcement and deliver it to every UAC account.
 *
 * Delivery respects each recipient's system-announcement preference at send
 * time; suppressed recipients are recorded and counted, never treated as
 * failures. The audit entry stores the subject and aggregate outcome only,
 * never the message body.
 */
class AnnouncementController extends Controller
{
    public function __construct(
        private readonly SystemAnnouncementNotificationService $announcements,
    ) {}

    public function index(): View
    {
        return view('notifications.announcements', [
            'recipientCount' => User::query()->count(),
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
        ]);

        $outcome = $this->announcements->sendToAllUsers(
            $validated['subject'],
            $validated['body'],
        );

        AuditLog::query()->create([
            'user_id' => $request->user()->getKey(),
            'action' => 'announcement.sent',
            'subject_type' => null,
            'subject_id' => null,
            'description' => 'System Announcement',
            'old_values' => [],
            'new_values' => [
                'subject' => $validated['subject'],
                'recipients' => $outcome['recipients'],
                'delivered' => $outcome['delivered'],
                'suppressed' => $outcome['suppressed'],
                'failed' => $outcome['failed'],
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
