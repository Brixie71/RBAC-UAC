<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @include('partials.theme-html-attributes')>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Home') - {{ $appBrandName ?? config('app.name', 'UAC') }}</title>
    @if (! empty($branding['favicon_url'] ?? null))
        <link rel="icon" href="{{ $branding['favicon_url'] }}">
    @endif
    @include('partials.theme-bootstrap')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if (! empty($brandStyle ?? null))
        <style>{!! $brandStyle !!}</style>
    @endif
    @stack('styles')
</head>
<body class="flex min-h-screen flex-col bg-slate-50 font-sans text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    {{-- Keyboard accessibility: skip past the navigation chrome --}}
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-indigo-600 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
        Skip to main content
    </a>

    {{-- Top navigation bar --}}
    <x-navbar />

    {{-- Mobile sidebar backdrop (drawer only, never shown on desktop) --}}
    <div id="sidebar-backdrop" aria-hidden="true" class="fixed inset-0 z-20 hidden bg-slate-950/50 lg:hidden"></div>

    {{-- Sidebar + main content --}}
    <div class="flex min-h-[calc(100dvh-4rem)] flex-1">
        <x-sidebar :nav="$nav ?? []" :menu-config="$menuConfig ?? []" :collapse-labels="(bool) ($appSettings['layout.sidebar_collapse_labels'] ?? false)" />

        <div class="flex min-w-0 flex-1 flex-col">
            <main id="main-content" class="min-w-0 flex-1">
                <div class="space-y-6 px-4 py-8 sm:px-6 lg:px-8">
                    @yield('content')
                </div>
            </main>

            <x-site-footer />
        </div>
    </div>

    {{-- Mobile sidebar drawer behaviour - vanilla JS, no framework required --}}
    <script>
        (function () {
            var sidebar = document.getElementById('app-sidebar');
            var backdrop = document.getElementById('sidebar-backdrop');
            var toggle = document.getElementById('sidebar-toggle');

            if (!sidebar || !backdrop || !toggle) {
                return;
            }

            var desktopQuery = window.matchMedia('(min-width: 1024px)');

            function isOpen() {
                return !sidebar.classList.contains('-translate-x-full');
            }

            function openSidebar() {
                sidebar.classList.remove('-translate-x-full', 'invisible');
                backdrop.classList.remove('hidden');
                toggle.setAttribute('aria-expanded', 'true');
                toggle.setAttribute('aria-label', 'Close navigation menu');
                document.body.style.overflow = 'hidden';
            }

            function closeSidebar() {
                sidebar.classList.add('-translate-x-full', 'invisible');
                backdrop.classList.add('hidden');
                toggle.setAttribute('aria-expanded', 'false');
                toggle.setAttribute('aria-label', 'Open navigation menu');
                document.body.style.overflow = '';
            }

            toggle.addEventListener('click', function () {
                if (isOpen()) {
                    closeSidebar();
                } else {
                    openSidebar();
                }
            });

            backdrop.addEventListener('click', closeSidebar);

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && isOpen() && !desktopQuery.matches) {
                    closeSidebar();
                    toggle.focus();
                }
            });

            // If the viewport grows to desktop while the drawer is open,
            // reset the mobile-only state (scroll lock, backdrop, aria).
            desktopQuery.addEventListener('change', function (event) {
                if (event.matches) {
                    closeSidebar();
                }
            });
        })();
    </script>

    @auth
        <div
            id="idle-warning-modal"
            class="fixed inset-0 z-[80] hidden"
            role="dialog"
            aria-modal="true"
            aria-labelledby="idle-warning-title"
            aria-describedby="idle-warning-description"
            data-idle-warning
            data-timeout-minutes="{{ $sessionTimeoutMinutes ?? 120 }}"
            data-warning-seconds="{{ $idleWarningSeconds ?? 60 }}"
            data-heartbeat-url="{{ route('session.heartbeat') }}"
        >
            <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm"></div>
            <div class="absolute left-1/2 top-1/2 w-[min(28rem,calc(100vw-2rem))] -translate-x-1/2 -translate-y-1/2 rounded-2xl border border-amber-200 bg-white p-6 shadow-2xl dark:border-amber-500/30 dark:bg-slate-900">
                <h2 id="idle-warning-title" class="text-base font-semibold text-slate-900 dark:text-white">Are you still there?</h2>
                <p id="idle-warning-description" class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                    You will be signed out in <span class="font-semibold tabular-nums" data-idle-countdown>{{ $idleWarningSeconds ?? 60 }}</span> seconds because of inactivity.
                </p>
                <div class="mt-5 flex justify-end">
                    <button
                        type="button"
                        data-idle-stay
                        class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900"
                    >
                        Stay signed in
                    </button>
                </div>
            </div>
        </div>
    @endauth

    @include('partials.flash-toasts')
    @stack('scripts')

    {{-- Floating theme card (global component) --}}
    <x-theme-toggle />
</body>
</html>
