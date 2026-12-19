<?php

namespace App\Http\Controllers;

use App\Models\NotificationDelivery;
use App\Models\UserNotificationPreference;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
        $validated = $request->validate([
            'system_announcements_enabled' => ['nullable', 'boolean'],
            'notification_popup_enabled' => ['nullable', 'boolean'],
            'notification_popup_duration_seconds' => [
                'nullable',
                'integer',
                'min:'.UserNotificationPreference::MIN_POPUP_DURATION_SECONDS,
                'max:'.UserNotificationPreference::MAX_POPUP_DURATION_SECONDS,
            ],
            'notification_popup_stack_size' => [
                'nullable',
                'integer',
                'min:'.UserNotificationPreference::MIN_POPUP_STACK_SIZE,
                'max:'.UserNotificationPreference::MAX_POPUP_STACK_SIZE,
            ],
            'notification_popup_width_px' => [
                'nullable',
                'integer',
                'min:'.UserNotificationPreference::MIN_POPUP_WIDTH_PX,
                'max:'.UserNotificationPreference::MAX_POPUP_WIDTH_PX,
            ],
            'notification_sound' => [
                'nullable',
                'string',
                Rule::in(UserNotificationPreference::NOTIFICATION_SOUNDS),
            ],
        ]);

        $user = $request->user();
        $current = UserNotificationPreference::query()
            ->where('user_id', $user->getKey())
            ->first();

        $popupEnabled = $request->has('notification_popup_enabled')
            ? $request->boolean('notification_popup_enabled')
            : (bool) ($current?->notification_popup_enabled ?? UserNotificationPreference::DEFAULT_POPUP_ENABLED);

        UserNotificationPreference::query()->updateOrCreate(
            ['user_id' => $user->getKey()],
            [
                'system_announcements_enabled' => $request->boolean('system_announcements_enabled'),
                'notification_popup_enabled' => $popupEnabled,
                'notification_popup_duration_seconds' => (int) ($validated['notification_popup_duration_seconds']
                    ?? $current?->notification_popup_duration_seconds
                    ?? UserNotificationPreference::DEFAULT_POPUP_DURATION_SECONDS),
                'notification_popup_stack_size' => (int) ($validated['notification_popup_stack_size']
                    ?? $current?->notification_popup_stack_size
                    ?? UserNotificationPreference::DEFAULT_POPUP_STACK_SIZE),
                'notification_popup_width_px' => (int) ($validated['notification_popup_width_px']
                    ?? $current?->notification_popup_width_px
                    ?? UserNotificationPreference::DEFAULT_POPUP_WIDTH_PX),
                'notification_sound' => $validated['notification_sound']
                    ?? $current?->notification_sound
                    ?? UserNotificationPreference::DEFAULT_NOTIFICATION_SOUND,
            ],
        );

        return redirect()
            ->route('notifications.settings')
            ->with('status', 'Your notification preferences were updated.');
    }
}
