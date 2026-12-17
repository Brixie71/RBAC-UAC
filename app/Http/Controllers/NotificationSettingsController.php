<?php

namespace App\Http\Controllers;

use App\Models\NotificationDelivery;
use App\Models\UserNotificationPreference;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The signed-in user's own notification preferences and recent delivery
 * activity. Only user-safe delivery fields are rendered; internal transport
 * diagnostics and retry controls stay out.
 */
class NotificationSettingsController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('notifications.settings', [
            'notificationPreferences' => $user->notificationPreference,
            'notificationDeliveries' => NotificationDelivery::query()
                ->where('user_id', $user->getKey())
                ->with('retries')
                ->orderByDesc('id')
                ->limit(10)
                ->get(),
        ]);
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        $request->validate([
            'system_announcements_enabled' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();

        UserNotificationPreference::query()->updateOrCreate(
            ['user_id' => $user->getKey()],
            [
                'system_announcements_enabled' => $request->boolean('system_announcements_enabled'),
            ],
        );

        return redirect()
            ->route('notifications.settings')
            ->with('status', 'Your notification preferences were updated.');
    }
}
