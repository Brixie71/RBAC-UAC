{{-- Global authenticated sidebar. Menu visibility/order comes from the shared
     menu configuration (global -> role), while existing permission checks
     passed via $nav remain the final gate for every link. --}}
@props(['nav' => [], 'menuConfig' => [], 'collapseLabels' => false])

@php
    $isActive = fn (string $pattern): bool => request()->routeIs($pattern);
    $menuConfig = is_array($menuConfig ?? null) ? $menuConfig : [];
    $menuMeta = static function (string $key) use ($menuConfig): array {
        $item = $menuConfig[$key] ?? [];

        return [
            'visible' => (bool) ($item['visible'] ?? true),
            'order' => (int) ($item['order'] ?? 100),
        ];
    };

    $candidates = [
        'home' => [
            'label' => 'Dashboard',
            'route' => 'view.Home.php',
            'active' => $isActive('view.Home.php'),
            'icon' => 'M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25',
            'allowed' => true,
            'children' => [],
        ],
        'profile' => [
            'label' => 'Profile',
            'route' => 'profile',
            'active' => $isActive('profile'),
            'icon' => 'M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z',
            'allowed' => (bool) ($nav['profile'] ?? false),
            'children' => [],
        ],
        'users' => [
            'label' => 'Users',
            'route' => 'list.users',
            'active' => request()->routeIs([
                'list.users',
                'add.users',
                'create.users',
                'edit.users',
                'update.users',
                'delete.users',
            ]),
            'icon' => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z',
            'allowed' => (bool) ($nav['users'] ?? false),
            'children' => [],
        ],
        'user_access' => [
            'label' => 'User Access',
            'route' => 'list.UserAccess.php',
            'active' => request()->routeIs('*UserAccess.php'),
            'icon' => 'M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z',
            'allowed' => (bool) ($nav['user_access'] ?? false),
            'children' => [],
        ],
        'role_access' => [
            'label' => 'Role Access',
            'route' => 'list.RoleAccess.php',
            'active' => request()->routeIs('*RoleAccess.php'),
            'icon' => 'M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z',
            'allowed' => (bool) ($nav['role_access'] ?? false),
            'children' => [],
        ],
        'notifications' => [
            'label' => 'Notification center',
            'route' => 'list.Notifications.php',
            'active' => request()->routeIs([
                'list.Notifications.php',
                'admin.Notifications.php',
                'notifications.index',
            ]),
            'icon' => 'M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0',
            'allowed' => (bool) ($nav['notifications'] ?? false),
            'children' => [],
        ],
        'notification_announcements' => [
            'label' => 'Announcements',
            'route' => 'add.Notifications.php',
            'active' => request()->routeIs(['add.Notifications.php', 'create.Notifications.php']),
            'icon' => 'M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 110-9h.74c.706 0 1.404-.03 2.091-.09M10.34 15.84l1.26 4.41a.75.75 0 01-.72.96h-1.8a.75.75 0 01-.72-.53l-1.2-4.2M10.34 15.84c2.4-.2 4.75-.68 7.01-1.42a.75.75 0 00.52-.66v-6.52a.75.75 0 00-.52-.66 24.5 24.5 0 00-7.01-1.42m0 10.68V5.16m7.53 2.24h.22a2.25 2.25 0 010 4.5h-.22',
            'allowed' => (bool) ($nav['notification_announcements'] ?? false),
            'children' => [],
        ],
        'audit_logs' => [
            'label' => 'Audit Logs',
            'route' => 'list.AuditLogs.php',
            'active' => request()->routeIs('*AuditLogs.php'),
            'icon' => 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z',
            'allowed' => (bool) ($nav['audit_logs'] ?? false),
            'children' => [],
        ],
    ];

    $items = [];

    foreach ($candidates as $key => $item) {
        $meta = $menuMeta($key);

        if ($item['allowed'] && $meta['visible']) {
            $item['order'] = $meta['order'];
            $items[] = $item;
        }
    }

    usort($items, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);

    $groups = [
        [
            'items' => $items,
        ],
    ];
@endphp

<aside
    id="app-sidebar"
    aria-label="Application sidebar"
    data-sidebar-collapse-labels="{{ ($collapseLabels ?? false) ? 'true' : 'false' }}"
    class="invisible fixed inset-y-0 left-0 z-30 flex w-64 shrink-0 -translate-x-full flex-col border-r border-slate-200 bg-white transition-[transform,visibility] duration-200 dark:border-slate-800 dark:bg-slate-900 lg:sticky lg:visible lg:bottom-auto lg:top-16 lg:z-auto lg:h-[calc(100vh-4rem)] lg:translate-x-0 lg:self-start"
>
    <nav aria-label="Main navigation" class="flex-1 overflow-y-auto px-3 py-4">
        <ul class="space-y-1">
            @foreach ($groups as $group)
                @foreach ($group['items'] as $item)
                    <li>
                        <a
                            href="{{ route($item['route']) }}"
                            @if ($item['active']) aria-current="page" @endif
                            @class([
                                'sidebar-item flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500',
                                'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300' => $item['active'],
                                'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100' => ! $item['active'],
                            ])
                        >
                            <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                            </svg>
                            <span class="sidebar-label">{{ $item['label'] }}</span>
                        </a>

                        @if (! empty($item['children']))
                            {{-- Future child pages render here, indented under the parent. --}}
                            <ul class="mt-1 ml-7 space-y-1">
                                @foreach ($item['children'] as $child)
                                    <li>
                                        <a href="{{ route($child['route']) }}" @if ($child['active']) aria-current="page" @endif
                                            class="block rounded-lg px-3 py-1.5 text-sm text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100">
                                            {{ $child['label'] }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            @endforeach
        </ul>

        @auth
            @php
                $appearanceSettingsActive = request()->routeIs('list.AppearanceSettings.php');
                $settingsActive = request()->routeIs('notifications.settings', 'list.EmailVerification.php') || $appearanceSettingsActive;
                $emailVerificationSettingsActive = request()->routeIs('list.EmailVerification.php');
            @endphp

            <div class="mt-4 border-t border-slate-200 pt-3 dark:border-slate-800">
                <button
                    type="button"
                    id="sidebar-settings-trigger"
                    aria-controls="sidebar-settings-menu"
                    aria-expanded="{{ $settingsActive ? 'true' : 'false' }}"
                    class="sidebar-settings-trigger flex w-full items-center justify-between gap-2 rounded-lg px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-slate-500 dark:hover:bg-slate-800 dark:hover:text-slate-300"
                >
                    <span class="sidebar-collapse-icon hidden shrink-0 items-center justify-center text-slate-400 dark:text-slate-500" aria-hidden="true">
                        <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 010 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 010-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </span>
                    <span class="sidebar-label">Settings</span>
                    <svg id="sidebar-settings-chevron" class="sidebar-collapse-chevron h-4 w-4 shrink-0 transition-transform {{ $settingsActive ? 'rotate-180' : '' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                    </svg>
                </button>

                <ul id="sidebar-settings-menu" class="{{ $settingsActive ? '' : 'hidden' }} mt-1 space-y-1">
                    <li>
                        <a
                            href="{{ route('notifications.settings') }}"
                            @if (request()->routeIs('notifications.settings')) aria-current="page" @endif
                            @class([
                                'sidebar-item flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500',
                                'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300' => request()->routeIs('notifications.settings'),
                                'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100' => ! request()->routeIs('notifications.settings'),
                            ])
                        >
                            <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                            </svg>
                            <span class="sidebar-label">Notification Settings</span>
                        </a>
                    </li>
                    @if ($nav['email_verification_settings'] ?? false)
                        <li>
                            <a
                                href="{{ route('list.EmailVerification.php') }}"
                                @if ($emailVerificationSettingsActive) aria-current="page" @endif
                                @class([
                                    'sidebar-item flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500',
                                    'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300' => $emailVerificationSettingsActive,
                                    'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100' => ! $emailVerificationSettingsActive,
                                ])
                            >
                                <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                                </svg>
                                <span class="sidebar-label">Email Verification</span>
                            </a>
                        </li>
                    @endif
                    @if ($nav['appearance_settings'] ?? false)
                        <li>
                            <a
                                href="{{ route('list.AppearanceSettings.php') }}"
                                @if ($appearanceSettingsActive) aria-current="page" @endif
                                @class([
                                    'sidebar-item flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500',
                                    'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300' => $appearanceSettingsActive,
                                    'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100' => ! $appearanceSettingsActive,
                                ])
                            >
                                <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.53 16.122a3 3 0 00-5.78 1.128 2.25 2.25 0 01-2.4 2.245 4.5 4.5 0 008.4-2.245c0-.399-.078-.78-.22-1.128zm0 0a15.998 15.998 0 003.388-1.62m-5.043-.025a15.994 15.994 0 011.622-3.395m3.42 3.42a15.995 15.995 0 004.764-4.648l3.876-5.814a1.151 1.151 0 00-1.597-1.597L14.146 6.32a15.996 15.996 0 00-4.649 4.763m3.42 3.42a6.776 6.776 0 00-3.42-3.42" />
                                </svg>
                                <span class="sidebar-label">Appearance &amp; Settings</span>
                            </a>
                        </li>
                    @endif
                </ul>
            </div>
        @endauth
    </nav>
</aside>

<script>
    (function () {
        var trigger = document.getElementById('sidebar-settings-trigger');
        var menu = document.getElementById('sidebar-settings-menu');
        var chevron = document.getElementById('sidebar-settings-chevron');

        if (!trigger || !menu) {
            return;
        }

        trigger.addEventListener('click', function () {
            var isOpen = !menu.classList.contains('hidden');

            menu.classList.toggle('hidden', isOpen);
            trigger.setAttribute('aria-expanded', isOpen ? 'false' : 'true');

            if (chevron) {
                chevron.classList.toggle('rotate-180', !isOpen);
            }
        });
    })();
</script>

<script>
    (function () {
        var sidebar = document.getElementById('app-sidebar');

        if (!sidebar || sidebar.getAttribute('data-sidebar-collapse-labels') !== 'true') {
            return;
        }

        var storageKey = 'uac-sidebar-expanded';
        var desktopQuery = window.matchMedia('(min-width: 1024px)');
        var expandedWidthRem = 16;

        function readStored() {
            try {
                var raw = window.sessionStorage.getItem(storageKey);

                if (!raw) {
                    return null;
                }

                var stored = JSON.parse(raw);

                return stored && typeof stored === 'object' ? stored : null;
            } catch (error) {
                return null;
            }
        }

        function writeStored(event) {
            if (!desktopQuery.matches || !event || typeof event.clientX !== 'number' || typeof event.clientY !== 'number') {
                return;
            }

            try {
                window.sessionStorage.setItem(storageKey, JSON.stringify({
                    x: event.clientX,
                    y: event.clientY
                }));
            } catch (error) {
                // Session storage may be unavailable; hover still works on this page.
            }
        }

        function clearStored() {
            try {
                window.sessionStorage.removeItem(storageKey);
            } catch (error) {
                // Session storage may be unavailable.
            }
        }

        function expand() {
            sidebar.setAttribute('data-sidebar-expanded', 'true');
        }

        function collapse() {
            sidebar.removeAttribute('data-sidebar-expanded');
        }

        function isExpanded() {
            return sidebar.getAttribute('data-sidebar-expanded') === 'true';
        }

        function rootFontSize() {
            return parseFloat(window.getComputedStyle(document.documentElement).fontSize) || 16;
        }

        function pointIsInsideSidebar(x, y, expanded) {
            if (typeof x !== 'number' || typeof y !== 'number') {
                return false;
            }

            var rect = sidebar.getBoundingClientRect();

            if (rect.width === 0 || rect.height === 0) {
                return false;
            }

            var right = expanded
                ? rect.left + expandedWidthRem * rootFontSize()
                : rect.right;

            return x >= rect.left
                && !(x > right)
                && y >= rect.top
                && !(y > rect.bottom);
        }

        function restoreExpanded() {
            sidebar.style.transition = 'none';
            expand();
            void sidebar.offsetWidth;

            window.requestAnimationFrame(function () {
                window.requestAnimationFrame(function () {
                    sidebar.style.transition = '';
                });
            });
        }

        if (desktopQuery.matches) {
            var stored = readStored();

            if (stored && pointIsInsideSidebar(stored.x, stored.y, true)) {
                restoreExpanded();
            } else {
                clearStored();
            }
        }

        sidebar.addEventListener('mouseenter', function (event) {
            if (!desktopQuery.matches) {
                return;
            }

            expand();
            writeStored(event);
        });

        sidebar.addEventListener('click', function (event) {
            if (!desktopQuery.matches) {
                return;
            }

            expand();
            writeStored(event);
        });

        document.addEventListener('mousemove', function (event) {
            if (!desktopQuery.matches || !isExpanded()) {
                return;
            }

            if (pointIsInsideSidebar(event.clientX, event.clientY, true)) {
                writeStored(event);

                return;
            }

            collapse();
            clearStored();
        }, { passive: true });

        if (typeof desktopQuery.addEventListener === 'function') {
            desktopQuery.addEventListener('change', function (event) {
                if (!event.matches) {
                    collapse();
                    clearStored();
                }
            });
        }
    })();
</script>
