{{-- Portal bell and panel: a copy of the shell navbar notifications, rendered
     inside the portal header. The modal lives in portal-notification-modal so the
     header backdrop blur does not trap the fixed overlay. --}}
@php
    $user = auth()->user();
    $preferences = $user?->notificationPreference;
    $inbox = $user?->userNotifications()
        ->received()
        ->latest('id')
        ->take(10)
        ->get() ?? collect();
    $unreadCount = $user?->userNotifications()->received()->unread()->count() ?? 0;
    $unreadItems = $inbox->whereNull('read_at')->values();
    $readItems = $inbox->whereNotNull('read_at')->values();
    $latestNotificationId = (int) ($inbox->max('id') ?? 0);
    $popupDuration = (int) ($preferences?->notification_popup_duration_seconds
        ?? \App\Models\UserNotificationPreference::DEFAULT_POPUP_DURATION_SECONDS);
    $popupDuration = max(
        \App\Models\UserNotificationPreference::MIN_POPUP_DURATION_SECONDS,
        min(\App\Models\UserNotificationPreference::MAX_POPUP_DURATION_SECONDS, $popupDuration),
    );
    $popupEnabled = (bool) ($preferences?->notification_popup_enabled
        ?? \App\Models\UserNotificationPreference::DEFAULT_POPUP_ENABLED);
    $popupStackSize = max(
        \App\Models\UserNotificationPreference::MIN_POPUP_STACK_SIZE,
        min(
            \App\Models\UserNotificationPreference::MAX_POPUP_STACK_SIZE,
            (int) ($preferences?->notification_popup_stack_size
                ?? \App\Models\UserNotificationPreference::DEFAULT_POPUP_STACK_SIZE),
        ),
    );
    $popupWidth = (int) ($preferences?->notification_popup_width_px
        ?? \App\Models\UserNotificationPreference::DEFAULT_POPUP_WIDTH_PX);
    $popupWidth = max(
        \App\Models\UserNotificationPreference::MIN_POPUP_WIDTH_PX,
        min(\App\Models\UserNotificationPreference::MAX_POPUP_WIDTH_PX, $popupWidth),
    );
    $popupSound = (string) ($preferences?->notification_sound
        ?? \App\Models\UserNotificationPreference::DEFAULT_NOTIFICATION_SOUND);
    if (! in_array($popupSound, \App\Models\UserNotificationPreference::NOTIFICATION_SOUNDS, true)) {
        $popupSound = \App\Models\UserNotificationPreference::DEFAULT_NOTIFICATION_SOUND;
    }
@endphp

<div class="relative">
    <button
        type="button"
        id="notification-menu-trigger"
        data-notification-bell
        data-feed-url="{{ route('notifications.feed') }}"
        data-last-notification-id="{{ $latestNotificationId }}"
        data-user-id="{{ $user?->getKey() }}"
        data-popup-duration="{{ $popupDuration }}"
        data-popup-enabled="{{ $popupEnabled ? 'true' : 'false' }}"
        data-popup-stack="{{ $popupStackSize }}"
        data-popup-width="{{ $popupWidth }}"
        data-popup-sound="{{ $popupSound }}"
        aria-controls="notification-menu"
        aria-expanded="false"
        class="relative inline-flex h-10 w-10 items-center justify-center rounded-lg border border-white/60 bg-white/80 text-slate-600 shadow-sm backdrop-blur transition-all hover:border-indigo-300 hover:bg-white hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-white/10 dark:bg-slate-900/70 dark:text-slate-300 dark:hover:border-indigo-500/50 dark:hover:bg-slate-900 dark:hover:text-slate-100"
    >
        <span class="sr-only">Notifications</span>
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
        </svg>
        <span
            data-notification-badge
            class="{{ $unreadCount === 0 ? 'hidden' : 'inline-flex' }} absolute -right-1.5 -top-1.5 min-w-[1.15rem] items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold leading-[1.15rem] text-white ring-2 ring-white dark:ring-slate-900"
        >{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
    </button>

    <div
        id="notification-menu"
        class="absolute right-0 z-50 mt-2 hidden w-[22rem] max-w-[calc(100vw-1.5rem)] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg shadow-slate-900/5 focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:shadow-black/30 sm:w-[26rem]"
    >
        <div class="flex items-start justify-between gap-3 border-b border-slate-200 px-4 py-3 dark:border-slate-700">
            <div class="min-w-0">
                <p class="text-sm font-semibold text-slate-900 dark:text-white">Notifications</p>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                    <span data-notification-unread-label>{{ $unreadCount }}</span> unread
                </p>
            </div>

            <form method="POST" action="{{ route('notifications.read-all') }}" class="{{ $unreadCount === 0 ? 'hidden' : '' }}" data-notification-read-all>
                @csrf
                <button
                    type="submit"
                    class="rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 transition-colors hover:bg-indigo-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-indigo-900/70 dark:bg-indigo-500/10 dark:text-indigo-300 dark:hover:bg-indigo-500/20"
                >
                    Mark all read
                </button>
            </form>
        </div>

        <div data-notification-scroll class="max-h-[26rem] overflow-y-auto">
            @if ($unreadItems->isNotEmpty())
                <p data-notification-unread-heading class="bg-slate-50 px-4 py-1.5 text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">New</p>
                <ul data-notification-unread-list class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach ($unreadItems as $notification)
                        @include('components.notification-item', ['notification' => $notification, 'unread' => true])
                    @endforeach
                </ul>
            @endif

            @if ($readItems->isNotEmpty())
                <p data-notification-read-heading class="border-t border-slate-100 bg-slate-50 px-4 py-1.5 text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400">Earlier</p>
                <ul data-notification-read-list class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach ($readItems as $notification)
                        @include('components.notification-item', ['notification' => $notification, 'unread' => false])
                    @endforeach
                </ul>
            @endif

            @if ($inbox->isEmpty())
                <p data-notification-empty class="px-4 py-8 text-center text-sm text-slate-500 dark:text-slate-400">No notifications yet.</p>
            @endif
        </div>

        <div class="border-t border-slate-200 bg-slate-50/70 p-2 dark:border-slate-700 dark:bg-slate-950/40">
            <a
                href="{{ route('notifications.index') }}"
                class="flex w-full items-center justify-center rounded-lg px-3 py-2 text-sm font-semibold text-indigo-600 transition-colors hover:bg-indigo-50 hover:text-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-indigo-400 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300"
            >
                All Notifications
            </a>
        </div>
    </div>
</div>

<script>
    (function () {
        function setupMenu(triggerId, menuId) {
            var trigger = document.getElementById(triggerId);
            var menu = document.getElementById(menuId);

            if (!trigger || !menu) {
                return null;
            }

            function isOpen() {
                return !menu.classList.contains('hidden');
            }

            function closeMenu(returnFocus) {
                menu.classList.add('hidden');
                trigger.setAttribute('aria-expanded', 'false');

                if (returnFocus) {
                    trigger.focus();
                }
            }

            trigger.addEventListener('click', function () {
                if (isOpen()) {
                    closeMenu(false);
                } else {
                    menu.classList.remove('hidden');
                    trigger.setAttribute('aria-expanded', 'true');
                }
            });

            document.addEventListener('click', function (event) {
                var withinNotificationModal = menuId === 'notification-menu'
                    && document.getElementById('notification-modal')?.contains(event.target);

                if (isOpen() && !trigger.contains(event.target) && !menu.contains(event.target) && !withinNotificationModal) {
                    closeMenu(false);
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && isOpen()) {
                    closeMenu(true);
                }
            });

            return { closeMenu: closeMenu, isOpen: isOpen };
        }

        setupMenu('notification-menu-trigger', 'notification-menu');
    })();
</script>
