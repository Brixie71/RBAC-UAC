@extends('layouts.app')

@section('title', 'Notification settings')

@section('content')
    @php
        $popupDurationMin = \App\Models\UserNotificationPreference::MIN_POPUP_DURATION_SECONDS;
        $popupDurationMax = \App\Models\UserNotificationPreference::MAX_POPUP_DURATION_SECONDS;
        $popupDurationValue = (int) old(
            'notification_popup_duration_seconds',
            $notificationPreferences?->notification_popup_duration_seconds
                ?? \App\Models\UserNotificationPreference::DEFAULT_POPUP_DURATION_SECONDS,
        );
        $popupDurationValue = max($popupDurationMin, min($popupDurationMax, $popupDurationValue));

        $popupStackMin = \App\Models\UserNotificationPreference::MIN_POPUP_STACK_SIZE;
        $popupStackMax = \App\Models\UserNotificationPreference::MAX_POPUP_STACK_SIZE;
        $popupStackValue = (int) old(
            'notification_popup_stack_size',
            $notificationPreferences?->notification_popup_stack_size
                ?? \App\Models\UserNotificationPreference::DEFAULT_POPUP_STACK_SIZE,
        );
        $popupStackValue = max($popupStackMin, min($popupStackMax, $popupStackValue));

        $popupWidthMin = \App\Models\UserNotificationPreference::MIN_POPUP_WIDTH_PX;
        $popupWidthMax = \App\Models\UserNotificationPreference::MAX_POPUP_WIDTH_PX;
        $popupWidthValue = (int) old(
            'notification_popup_width_px',
            $notificationPreferences?->notification_popup_width_px
                ?? \App\Models\UserNotificationPreference::DEFAULT_POPUP_WIDTH_PX,
        );
        $popupWidthValue = max($popupWidthMin, min($popupWidthMax, $popupWidthValue));
    @endphp

    <div class="mx-auto w-full max-w-5xl space-y-6">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-1.5">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">Notification settings</h1>
                <p class="text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                    Choose which optional emails you receive and review recent delivery activity for your account.
                </p>
            </div>

            @if ($nav['notifications'] ?? false)
                <a
                    href="{{ route('list.Notifications.php') }}"
                    class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                >
                    Delivery history
                </a>
            @endif
        </header>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-500/25 bg-rose-500/10 px-4 py-3 text-sm text-rose-700 dark:text-rose-400">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section aria-labelledby="notification-preferences-heading" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                <h2 id="notification-preferences-heading" class="text-base font-semibold text-slate-900 dark:text-white">Notification preferences</h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Choose which optional emails you receive and how in-app pop-up notifications appear and sound.
                </p>
            </div>

            <div class="space-y-3 px-5 py-5">
                <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3 dark:border-slate-800 dark:bg-slate-950/40">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-slate-700 dark:text-slate-300">Security and account activity</p>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            Password changes and access or role changes.
                        </p>
                    </div>
                    <span class="inline-flex shrink-0 items-center rounded-full border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-600 shadow-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                        Always on
                    </span>
                </div>

                <form method="POST" action="{{ route('notifications.preferences.update') }}" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <label for="notification-system-announcements" class="flex cursor-pointer items-start justify-between gap-4 rounded-xl border border-slate-200 bg-white px-4 py-3 transition-colors hover:border-slate-300 hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-slate-700 dark:hover:bg-slate-800/40">
                        <span class="min-w-0">
                            <span class="block text-sm font-medium text-slate-700 dark:text-slate-300">System announcements</span>
                            <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">
                                Maintenance notices and release announcements.
                            </span>
                        </span>
                        <span class="relative mt-0.5 inline-flex h-6 w-11 shrink-0 items-center">
                            <input
                                id="notification-system-announcements"
                                type="checkbox"
                                name="system_announcements_enabled"
                                value="1"
                                @checked((bool) old('system_announcements_enabled', $notificationPreferences?->system_announcements_enabled ?? true))
                                class="peer sr-only"
                            >
                            <span class="absolute inset-0 rounded-full bg-slate-200 transition-colors peer-checked:bg-indigo-600 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 peer-focus-visible:ring-offset-2 dark:bg-slate-700 dark:peer-focus-visible:ring-offset-slate-900" aria-hidden="true"></span>
                            <span class="pointer-events-none absolute left-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-5" aria-hidden="true"></span>
                        </span>
                    </label>

                    <fieldset class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                        <legend class="sr-only">Pop-up notifications</legend>

                        <div class="flex flex-col gap-3 border-b border-slate-200 px-4 py-3.5 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-900 dark:text-white">Pop-up notifications</p>
                                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                    Configure how in-app pop-ups appear and sound. Use the test button to preview them with the current values.
                                </p>
                            </div>
                            <button
                                type="button"
                                data-notification-test-trigger
                                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-sm font-semibold text-indigo-700 transition-colors hover:bg-indigo-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:border-indigo-500/40 dark:bg-indigo-500/10 dark:text-indigo-300 dark:hover:bg-indigo-500/20 dark:focus-visible:ring-offset-slate-900"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M8 5.14v14l11-7-11-7z" />
                                </svg>
                                Test Notification
                            </button>
                        </div>

                        <div class="divide-y divide-slate-100 dark:divide-slate-800">
                            <div class="flex items-start justify-between gap-4 px-4 py-3 transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/30">
                                <label for="notification-popup-enabled" class="flex min-w-0 flex-1 cursor-pointer items-start justify-between gap-4">
                                    <span class="min-w-0">
                                        <span class="block text-sm font-medium text-slate-700 dark:text-slate-300">Notification pop-ups</span>
                                        <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">
                                            Show new notifications as a card that drops down from the top of the screen.
                                        </span>
                                    </span>
                                    <span class="relative mt-0.5 inline-flex h-6 w-11 shrink-0 items-center">
                                        <input type="hidden" name="notification_popup_enabled" value="0">
                                        <input
                                            id="notification-popup-enabled"
                                            type="checkbox"
                                            name="notification_popup_enabled"
                                            value="1"
                                            @checked((bool) old('notification_popup_enabled', $notificationPreferences?->notification_popup_enabled ?? \App\Models\UserNotificationPreference::DEFAULT_POPUP_ENABLED))
                                            class="peer sr-only"
                                        >
                                        <span class="absolute inset-0 rounded-full bg-slate-200 transition-colors peer-checked:bg-indigo-600 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 peer-focus-visible:ring-offset-2 dark:bg-slate-700 dark:peer-focus-visible:ring-offset-slate-900" aria-hidden="true"></span>
                                        <span class="pointer-events-none absolute left-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-5" aria-hidden="true"></span>
                                    </span>
                                </label>
                                <button
                                    type="button"
                                    data-notification-reset="notification-popup-enabled"
                                    data-default-checked="{{ \App\Models\UserNotificationPreference::DEFAULT_POPUP_ENABLED ? 'true' : 'false' }}"
                                    title="Reset notification pop-ups to default"
                                    aria-label="Reset notification pop-ups to default"
                                    class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition-colors hover:bg-slate-50 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                                    </svg>
                                </button>
                            </div>

                            <div class="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <label for="notification-popup-duration" class="block text-sm font-medium text-slate-700 dark:text-slate-300">
                                        Pop-up notification duration
                                    </label>
                                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                        How long a new in-app notification stays on screen before closing automatically ({{ $popupDurationMin }} to {{ $popupDurationMax }} seconds).
                                    </p>
                                </div>
                                <div class="flex w-full shrink-0 items-center gap-2 sm:w-72">
                                    <input
                                        id="notification-popup-duration"
                                        type="range"
                                        name="notification_popup_duration_seconds"
                                        min="{{ $popupDurationMin }}"
                                        max="{{ $popupDurationMax }}"
                                        step="1"
                                        value="{{ $popupDurationValue }}"
                                        data-notification-range
                                        data-notification-range-output="notification-popup-duration-value"
                                        data-unit-singular="second"
                                        data-unit-plural="seconds"
                                        style="--notification-range-progress: {{ (($popupDurationValue - $popupDurationMin) / ($popupDurationMax - $popupDurationMin)) * 100 }}%;"
                                        class="notification-settings-range min-w-0 flex-1"
                                    >
                                    <output
                                        id="notification-popup-duration-value"
                                        for="notification-popup-duration"
                                        class="w-20 shrink-0 text-right text-sm font-medium text-slate-600 dark:text-slate-300"
                                    >
                                        {{ $popupDurationValue }} {{ $popupDurationValue === 1 ? 'second' : 'seconds' }}
                                    </output>
                                    <button
                                        type="button"
                                        data-notification-reset="notification-popup-duration"
                                        data-default-value="{{ \App\Models\UserNotificationPreference::DEFAULT_POPUP_DURATION_SECONDS }}"
                                        title="Reset pop-up duration to default"
                                        aria-label="Reset pop-up duration to default"
                                        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition-colors hover:bg-slate-50 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                                    >
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <div class="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <label for="notification-popup-stack-size" class="block text-sm font-medium text-slate-700 dark:text-slate-300">
                                        Number of stacked pop-ups
                                    </label>
                                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                        Maximum cards kept on screen at once ({{ $popupStackMin }} to {{ $popupStackMax }}). When another arrives, the oldest card fades out.
                                    </p>
                                </div>
                                <div class="flex w-full shrink-0 items-center gap-2 sm:w-72">
                                    <input
                                        id="notification-popup-stack-size"
                                        type="range"
                                        name="notification_popup_stack_size"
                                        min="{{ $popupStackMin }}"
                                        max="{{ $popupStackMax }}"
                                        step="1"
                                        value="{{ $popupStackValue }}"
                                        data-notification-range
                                        data-notification-range-output="notification-popup-stack-size-value"
                                        data-unit-singular="card"
                                        data-unit-plural="cards"
                                        style="--notification-range-progress: {{ (($popupStackValue - $popupStackMin) / ($popupStackMax - $popupStackMin)) * 100 }}%;"
                                        class="notification-settings-range min-w-0 flex-1"
                                    >
                                    <output
                                        id="notification-popup-stack-size-value"
                                        for="notification-popup-stack-size"
                                        class="w-20 shrink-0 text-right text-sm font-medium text-slate-600 dark:text-slate-300"
                                    >
                                        {{ $popupStackValue }} {{ $popupStackValue === 1 ? 'card' : 'cards' }}
                                    </output>
                                    <button
                                        type="button"
                                        data-notification-reset="notification-popup-stack-size"
                                        data-default-value="{{ \App\Models\UserNotificationPreference::DEFAULT_POPUP_STACK_SIZE }}"
                                        title="Reset stacked pop-ups to default"
                                        aria-label="Reset stacked pop-ups to default"
                                        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition-colors hover:bg-slate-50 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                                    >
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <div class="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <label for="notification-popup-width" class="block text-sm font-medium text-slate-700 dark:text-slate-300">
                                        Pop-up notification width
                                    </label>
                                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                        Maximum width of each pop-up card in pixels ({{ $popupWidthMin }} to {{ $popupWidthMax }}). Cards still shrink to fit smaller screens.
                                    </p>
                                </div>
                                <div class="flex w-full shrink-0 items-center gap-2 sm:w-72">
                                    <input
                                        id="notification-popup-width"
                                        type="range"
                                        name="notification_popup_width_px"
                                        min="{{ $popupWidthMin }}"
                                        max="{{ $popupWidthMax }}"
                                        step="32"
                                        value="{{ $popupWidthValue }}"
                                        data-notification-range
                                        data-notification-range-output="notification-popup-width-value"
                                        data-unit-singular="px"
                                        data-unit-plural="px"
                                        style="--notification-range-progress: {{ (($popupWidthValue - $popupWidthMin) / ($popupWidthMax - $popupWidthMin)) * 100 }}%;"
                                        class="notification-settings-range min-w-0 flex-1"
                                    >
                                    <output
                                        id="notification-popup-width-value"
                                        for="notification-popup-width"
                                        class="w-20 shrink-0 text-right text-sm font-medium text-slate-600 dark:text-slate-300"
                                    >
                                        {{ $popupWidthValue }} px
                                    </output>
                                    <button
                                        type="button"
                                        data-notification-reset="notification-popup-width"
                                        data-default-value="{{ \App\Models\UserNotificationPreference::DEFAULT_POPUP_WIDTH_PX }}"
                                        title="Reset pop-up width to default"
                                        aria-label="Reset pop-up width to default"
                                        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition-colors hover:bg-slate-50 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                                    >
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <div class="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <label for="notification-sound" class="block text-sm font-medium text-slate-700 dark:text-slate-300">
                                        Notification sound
                                    </label>
                                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                        Sound played when a new notification arrives in the notification bell.
                                    </p>
                                </div>
                                <div class="flex w-full shrink-0 items-center gap-2 sm:w-auto">
                                    <select
                                        id="notification-sound"
                                        name="notification_sound"
                                        class="w-40 shrink-0 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                                    >
                                        @foreach ([
                                            \App\Models\UserNotificationPreference::NOTIFICATION_SOUND_CHIME => 'Chime',
                                            \App\Models\UserNotificationPreference::NOTIFICATION_SOUND_BELL => 'Bell',
                                            \App\Models\UserNotificationPreference::NOTIFICATION_SOUND_PING => 'Ping',
                                            \App\Models\UserNotificationPreference::NOTIFICATION_SOUND_POP => 'Pop',
                                            \App\Models\UserNotificationPreference::NOTIFICATION_SOUND_NONE => 'Silent',
                                        ] as $soundValue => $soundLabel)
                                            <option value="{{ $soundValue }}" @selected(old('notification_sound', $notificationPreferences?->notification_sound ?? \App\Models\UserNotificationPreference::DEFAULT_NOTIFICATION_SOUND) === $soundValue)>
                                                {{ $soundLabel }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <button
                                        type="button"
                                        data-notification-reset="notification-sound"
                                        data-default-value="{{ \App\Models\UserNotificationPreference::DEFAULT_NOTIFICATION_SOUND }}"
                                        title="Reset notification sound to default"
                                        aria-label="Reset notification sound to default"
                                        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition-colors hover:bg-slate-50 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                                    >
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </fieldset>

                    <div class="flex justify-end">
                        <button
                            type="submit"
                            class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900"
                        >
                            Save preferences
                        </button>
                    </div>
                </form>
            </div>
        </section>

        <section aria-labelledby="notification-activity-heading" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                <h2 id="notification-activity-heading" class="text-base font-semibold text-slate-900 dark:text-white">Notification activity</h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Recent emails sent to your account. Internal delivery diagnostics are never shown here.
                </p>
            </div>

            @if ($notificationDeliveries->isNotEmpty())
                <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach ($notificationDeliveries as $delivery)
                        @php
                            $status = $delivery->effectiveStatus();
                        @endphp
                        <li class="flex flex-col gap-2 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-slate-700 dark:text-slate-300">
                                    {{ str_replace('_', ' ', ucfirst($delivery->notification_type)) }}
                                </p>
                                @if ($status === \App\Models\NotificationDelivery::STATUS_FAILED)
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        {{ $delivery->user_message ?: 'Your email could not be delivered. Please try again later.' }}
                                    </p>
                                @elseif ($status === \App\Models\NotificationDelivery::STATUS_SUPPRESSED)
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        {{ $delivery->suppressionReasonLabel() ?? 'Not sent.' }}.
                                    </p>
                                @endif
                            </div>
                            <div class="flex shrink-0 items-center gap-3">
                                @if ($status === \App\Models\NotificationDelivery::STATUS_DELIVERED)
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:border-emerald-900/70 dark:bg-emerald-500/10 dark:text-emerald-400">Delivered</span>
                                @elseif ($status === \App\Models\NotificationDelivery::STATUS_SUPPRESSED)
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">Suppressed</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-medium text-red-700 dark:border-red-900/70 dark:bg-red-500/10 dark:text-red-400">Failed</span>
                                @endif
                                <time class="whitespace-nowrap text-xs text-slate-500 dark:text-slate-400" datetime="{{ $delivery->created_at?->toIso8601String() }}">
                                    <x-local-time :at="$delivery->created_at" fallback="-" />
                                </time>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="px-5 py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                    No notifications sent to your account yet.
                </p>
            @endif
        </section>
    </div>
@endsection
