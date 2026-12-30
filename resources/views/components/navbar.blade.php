{{-- Global authenticated top navigation bar.
     Left: mobile sidebar toggle + branding. Right: notifications + user menu. --}}
@php
    $user = auth()->user();
    $userInitial = mb_strtoupper(mb_substr(trim((string) $user?->name), 0, 1)) ?: 'U';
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

<header class="sticky top-0 z-40 border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
    <div class="flex h-16 items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
        <div class="flex min-w-0 items-center gap-2">
            {{-- Mobile sidebar toggle --}}
            <button
                type="button"
                id="sidebar-toggle"
                aria-controls="app-sidebar"
                aria-expanded="false"
                aria-label="Open navigation menu"
                class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100 lg:hidden"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                </svg>
            </button>

            {{-- Application branding --}}
            @php
                $brandLogoLight = $branding['logo_light_url'] ?? null;
                $brandLogoDark = $branding['logo_dark_url'] ?? null;
                $brandName = $appBrandName ?? config('app.name', 'UAC');
            @endphp
            <a href="{{ route('view.Home.php') }}" class="flex items-center gap-2.5 rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                @if ($brandLogoLight || $brandLogoDark)
                    @if ($brandLogoLight)
                        <img src="{{ $brandLogoLight }}" alt="" class="h-8 w-auto dark:hidden">
                    @endif
                    @if ($brandLogoDark)
                        <img src="{{ $brandLogoDark }}" alt="" class="hidden h-8 w-auto dark:block">
                    @endif
                @else
                    <svg class="h-8 w-8 shrink-0" viewBox="0 0 40 40" fill="none" aria-hidden="true">
                        <defs>
                            <linearGradient id="uac-mark-navbar" x1="4" y1="2" x2="36" y2="38" gradientUnits="userSpaceOnUse">
                                <stop stop-color="#6366F1" />
                                <stop offset="1" stop-color="#4F46E5" />
                            </linearGradient>
                        </defs>
                        <rect width="40" height="40" rx="10" fill="url(#uac-mark-navbar)" />
                        <path d="M12 20.75L17.25 26L28 14.75" stroke="#FFFFFF" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                @endif
                <p class="text-base font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    {{ $brandName }}
                </p>
            </a>
        </div>

        <div class="flex items-center gap-2 sm:gap-3">
            @auth
                {{-- Notifications: the recipient's own in-app inbox, split into new
                     and earlier, with the unread count on the bell. --}}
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
                        class="relative inline-flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 shadow-sm transition-colors hover:bg-slate-50 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200"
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
            @endauth

            <div class="relative">
                <button
                    type="button"
                    id="user-menu-trigger"
                    aria-controls="user-menu"
                    aria-expanded="false"
                    class="flex items-center gap-2.5 rounded-lg border border-slate-200 bg-white py-1.5 pl-1.5 pr-2.5 text-sm font-medium text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                >
                    <span aria-hidden="true" class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-indigo-600 text-xs font-semibold text-white">
                        {{ $userInitial }}
                    </span>
                    <span class="max-w-[10rem] truncate">{{ $user?->name }}</span>
                    <svg class="h-4 w-4 shrink-0 text-slate-400 dark:text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                    </svg>
                </button>

                <div
                    id="user-menu"
                    class="absolute right-0 z-50 mt-2 hidden w-52 overflow-hidden rounded-xl border border-slate-200 bg-white py-1.5 shadow-lg shadow-slate-900/5 focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:shadow-black/30"
                >
                    {{-- Module launcher entry inside the user dropdown --}}
                    <a
                        href="{{ route('portal.index') }}"
                        class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm text-slate-700 transition-colors hover:bg-slate-50 focus:bg-slate-50 focus:outline-none dark:text-slate-200 dark:hover:bg-slate-800 dark:focus:bg-slate-800"
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                        </svg>
                        Home
                    </a>

                    {{-- Existing POST logout flow with CSRF --}}
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm text-red-600 transition-colors hover:bg-red-50 focus:bg-red-50 focus:outline-none dark:text-red-400 dark:hover:bg-red-500/10 dark:focus:bg-red-500/10"
                        >
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-7.5A2.25 2.25 0 003.75 5.25v13.5A2.25 2.25 0 006 21h7.5a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                            </svg>
                            Log out
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Full notification view: the panel only shows a truncated line, this
         modal shows the whole announcement. Populated and opened by
         notifications.js; closes on the buttons, the backdrop, or Escape. --}}
    <div
        id="notification-modal"
        class="fixed inset-0 z-[70] hidden"
        role="dialog"
        aria-modal="true"
        aria-labelledby="notification-modal-title"
    >
        <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" data-notification-modal-close></div>

        <div class="absolute left-1/2 top-1/2 w-[min(34rem,calc(100vw-2rem))] -translate-x-1/2 -translate-y-1/2 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900">
            <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-4 dark:border-slate-700">
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-indigo-600 dark:text-indigo-400">Notification</p>
                    <h2 id="notification-modal-title" data-notification-modal-title class="mt-1 break-words text-base font-semibold text-slate-900 dark:text-white"></h2>
                    <p data-notification-modal-time class="mt-1 text-xs text-slate-500 dark:text-slate-400"></p>
                </div>

                <button
                    type="button"
                    data-notification-modal-close
                    aria-label="Close notification"
                    class="shrink-0 rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="max-h-[50vh] overflow-y-auto px-5 py-4">
                <p data-notification-modal-body class="whitespace-pre-line break-words text-sm leading-relaxed text-slate-600 dark:text-slate-300"></p>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-slate-200 px-5 py-3 dark:border-slate-700">
                <a
                    data-notification-modal-link
                    href="#"
                    class="hidden rounded-lg bg-indigo-600 px-3 py-1.5 text-sm font-semibold text-white transition-colors hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                >
                    Open
                </a>

                <button
                    type="button"
                    data-notification-modal-close
                    class="rounded-lg border border-slate-200 px-3 py-1.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                >
                    Close
                </button>
            </div>
        </div>
    </div>
</header>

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
        setupMenu('user-menu-trigger', 'user-menu');
    })();
</script>
