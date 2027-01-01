@php
    $announcements = $announcements ?? collect();
    $hasMaintenance = filled($maintenanceMessage ?? null);
    $showPanel = $announcements->isNotEmpty() || $hasMaintenance;
    $announcementCount = $announcements->count();
@endphp

@if ($showPanel)
    <div class="fixed right-4 top-4 z-30">
        <button
            type="button"
            data-announcements-open
            aria-controls="login-announcements-panel"
            aria-expanded="false"
            class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
        >
            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 1 1 0-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 0 1-1.44-4.282m3.102.069a18.03 18.03 0 0 1-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 0 1 8.835 2.535M10.34 6.66a23.847 23.847 0 0 0 8.835-2.535m0 0A23.74 23.74 0 0 0 18.795 3m.38 1.125a23.91 23.91 0 0 1 1.014 5.395m-1.014 8.855c-.118.38-.245.754-.38 1.125m.38-1.125a23.91 23.91 0 0 0 1.014-5.395m0-3.46c.495.413.811 1.035.811 1.73 0 .695-.316 1.317-.811 1.73m0-3.46a24.347 24.347 0 0 1 0 3.46" />
            </svg>
            <span>Announcements</span>
            <span data-announcements-unseen class="hidden">
                <span
                    class="inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-semibold text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300"
                    aria-live="polite"
                >
                    <span data-announcements-unseen-count>0</span> new
                </span>
            </span>
        </button>
    </div>

    <div
        id="login-announcements-backdrop"
        data-announcements-backdrop
        class="fixed inset-0 z-40 hidden bg-slate-950/40"
        aria-hidden="true"
    ></div>

    <aside
        id="login-announcements-panel"
        data-announcements-panel
        role="dialog"
        aria-modal="true"
        aria-labelledby="login-announcements-title"
        class="invisible fixed inset-y-0 right-0 z-50 flex w-full max-w-md translate-x-full flex-col border-l border-slate-200 bg-white shadow-2xl transition-[transform,visibility] duration-200 ease-out dark:border-slate-800 dark:bg-slate-900"
    >
        <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-4 dark:border-slate-800">
            <div>
                <h2 id="login-announcements-title" class="text-base font-semibold text-slate-900 dark:text-white">
                    Public announcements
                </h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    {{ $announcementCount }} {{ $announcementCount === 1 ? 'announcement' : 'announcements' }}
                </p>
            </div>
            <button
                type="button"
                data-announcements-close
                aria-label="Close announcements"
                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <ul class="flex-1 divide-y divide-slate-100 overflow-y-auto dark:divide-slate-800">
            @if ($hasMaintenance)
                <li class="border-l-4 border-amber-400 bg-amber-50/70 px-5 py-4 dark:border-amber-500/60 dark:bg-amber-500/10">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/20 dark:text-amber-200">
                            Maintenance
                        </span>
                        <span class="text-xs text-amber-700 dark:text-amber-300">Active now</span>
                    </div>
                    <p class="mt-2 whitespace-pre-line break-words text-sm leading-relaxed text-amber-900 dark:text-amber-100">{{ $maintenanceMessage }}</p>
                </li>
            @endif

            @foreach ($announcements as $announcement)
                <li
                    class="login-announcement"
                    data-announcement-item
                    data-announcement-id="{{ $announcement->getKey() }}"
                    data-state="new"
                >
                    <button
                        type="button"
                        data-announcement-mark-read
                        class="block w-full px-5 py-4 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-indigo-500"
                    >
                        <span class="flex flex-wrap items-center gap-2">
                            <span class="login-announcement-title text-sm font-semibold">{{ $announcement->subject }}</span>
                            <span class="login-announcement-new inline-flex items-center rounded-full bg-indigo-600 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white dark:bg-indigo-400 dark:text-slate-950">
                                New
                            </span>
                        </span>
                        <time
                            class="login-announcement-meta mt-1 block text-xs"
                            datetime="{{ $announcement->created_at?->toIso8601String() }}"
                        >
                            <x-local-time :at="$announcement->created_at" format="M d, Y h:i A" fallback="-" />
                        </time>
                        <span class="login-announcement-body mt-2 block whitespace-pre-line break-words text-sm leading-relaxed">{{ $announcement->body }}</span>
                    </button>
                </li>
            @endforeach
        </ul>

        <div class="border-t border-slate-200 px-5 py-3 text-xs leading-relaxed text-slate-500 dark:border-slate-800 dark:text-slate-400">
            Click an announcement to mark it as read. Read status is saved on this browser only.
        </div>
    </aside>

    <script>
        (function () {
            var openButton = document.querySelector('[data-announcements-open]');
            var panel = document.querySelector('[data-announcements-panel]');
            var backdrop = document.querySelector('[data-announcements-backdrop]');
            var closeButton = document.querySelector('[data-announcements-close]');
            var unseenBadge = document.querySelector('[data-announcements-unseen]');
            var unseenCount = document.querySelector('[data-announcements-unseen-count]');

            if (!openButton || !panel || !backdrop || !closeButton) {
                return;
            }

            var storageKey = 'uac-login-announcements-seen';
            var maxSeen = 100;
            var maxAgeMs = 30 * 24 * 60 * 60 * 1000;
            var items = Array.prototype.slice.call(panel.querySelectorAll('[data-announcement-item]'));

            function loadSeen() {
                var parsed = {};
                var now = Date.now();
                var cleaned = {};

                try {
                    parsed = JSON.parse(localStorage.getItem(storageKey) || '{}');
                } catch (error) {
                    parsed = {};
                }

                if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) {
                    parsed = {};
                }

                Object.keys(parsed).forEach(function (id) {
                    var seenAt = Number(parsed[id]);

                    if (Number.isFinite(seenAt) && now - seenAt < maxAgeMs) {
                        cleaned[id] = seenAt;
                    }
                });

                Object.keys(cleaned)
                    .sort(function (a, b) {
                        return cleaned[b] - cleaned[a];
                    })
                    .slice(maxSeen)
                    .forEach(function (id) {
                        delete cleaned[id];
                    });

                return cleaned;
            }

            function saveSeen(seen) {
                var trimmed = {};
                var ids = Object.keys(seen)
                    .sort(function (a, b) {
                        return seen[b] - seen[a];
                    })
                    .slice(0, maxSeen);

                ids.forEach(function (id) {
                    trimmed[id] = seen[id];
                });

                try {
                    localStorage.setItem(storageKey, JSON.stringify(trimmed));
                } catch (error) {}
            }

            var seen = loadSeen();

            function renderState() {
                var unseen = 0;

                items.forEach(function (item) {
                    var id = item.getAttribute('data-announcement-id');
                    var isSeen = id !== null && Object.prototype.hasOwnProperty.call(seen, id);

                    item.setAttribute('data-state', isSeen ? 'seen' : 'new');

                    if (!isSeen) {
                        unseen++;
                    }
                });

                if (unseenBadge && unseenCount) {
                    unseenCount.textContent = String(unseen);
                    unseenBadge.classList.toggle('hidden', unseen === 0);
                }
            }

            items.forEach(function (item) {
                var trigger = item.querySelector('[data-announcement-mark-read]');
                var id = item.getAttribute('data-announcement-id');

                if (!trigger || id === null) {
                    return;
                }

                trigger.addEventListener('click', function () {
                    if (Object.prototype.hasOwnProperty.call(seen, id)) {
                        return;
                    }

                    seen[id] = Date.now();
                    saveSeen(seen);
                    renderState();
                });
            });

            window.addEventListener('storage', function (event) {
                if (event.key === storageKey) {
                    seen = loadSeen();
                    renderState();
                }
            });

            renderState();

            function openPanel() {
                panel.classList.remove('invisible', 'translate-x-full');
                backdrop.classList.remove('hidden');
                openButton.setAttribute('aria-expanded', 'true');
                document.body.style.overflow = 'hidden';
                closeButton.focus();
            }

            function closePanel() {
                panel.classList.add('invisible', 'translate-x-full');
                backdrop.classList.add('hidden');
                openButton.setAttribute('aria-expanded', 'false');
                document.body.style.overflow = '';
                openButton.focus();
            }

            openButton.addEventListener('click', openPanel);
            closeButton.addEventListener('click', closePanel);
            backdrop.addEventListener('click', closePanel);

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && !panel.classList.contains('invisible')) {
                    closePanel();
                }
            });
        })();
    </script>
@endif
