<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @include('partials.theme-html-attributes')>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Home - {{ $appBrandName ?? config('app.name', 'UAC') }}</title>
    @if (! empty($branding['favicon_url'] ?? null))
        <link rel="icon" href="{{ $branding['favicon_url'] }}">
    @endif
    @include('partials.theme-bootstrap')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if (! empty($brandStyle ?? null))
        <style>{!! $brandStyle !!}</style>
    @endif
</head>
<body class="relative min-h-screen bg-slate-50 font-sans text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    @php
        $portalSlides = array_values((array) ($branding['portal_slide_urls'] ?? []));
        $portalTransition = (string) ($branding['portal_slide_transition'] ?? 'fade');
        $portalVideoUrl = ! empty($branding['portal_background_is_video']) ? ($branding['portal_background_url'] ?? null) : null;
        $portalImageUrl = $portalVideoUrl === null ? ($branding['portal_background_url'] ?? null) : null;
        $hasPortalSlides = $portalSlides !== [];
        $hasPortalMedia = $hasPortalSlides || $portalVideoUrl !== null || $portalImageUrl !== null;
    @endphp

    <div class="pointer-events-none fixed inset-0 z-0 overflow-hidden" aria-hidden="true" data-portal-background>
        @if ($hasPortalSlides)
            <div class="portal-slides" data-portal-slides data-interval="6000" data-transition="{{ $portalTransition }}">
                @foreach ($portalSlides as $slideUrl)
                    <img src="{{ $slideUrl }}" alt="" class="portal-slide{{ $loop->first ? ' is-active' : '' }}" loading="{{ $loop->first ? 'eager' : 'lazy' }}">
                @endforeach
            </div>
        @elseif ($portalVideoUrl !== null)
            <video class="portal-media" autoplay muted loop playsinline preload="metadata">
                <source src="{{ $portalVideoUrl }}" type="{{ str_ends_with(strtolower($portalVideoUrl), '.webm') ? 'video/webm' : 'video/mp4' }}">
            </video>
        @elseif ($portalImageUrl !== null)
            <img src="{{ $portalImageUrl }}" alt="" class="portal-media">
        @else
            <div class="absolute inset-0 bg-gradient-to-br from-white via-indigo-50/70 to-slate-100 dark:from-slate-950 dark:via-indigo-950/40 dark:to-slate-950"></div>
            <div class="portal-grid absolute inset-0"></div>
            <div class="absolute -top-32 left-1/4 h-96 w-96 rounded-full bg-indigo-400/20 blur-3xl dark:bg-indigo-500/20"></div>
            <div class="absolute -bottom-40 right-1/4 h-96 w-96 rounded-full bg-indigo-300/20 blur-3xl dark:bg-indigo-700/20"></div>
        @endif

        @if ($hasPortalMedia)
            <div class="portal-vignette"></div>
        @endif
    </div>

    <div class="relative z-10 flex min-h-screen flex-col">
        <header class="relative z-40 border-b border-white/50 bg-white/70 backdrop-blur-xl dark:border-white/5 dark:bg-slate-950/50">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
                <div class="flex min-w-0 items-center gap-3">
                    @if (! empty($branding['logo_light_url'] ?? null) || ! empty($branding['logo_dark_url'] ?? null))
                        @if (! empty($branding['logo_light_url'] ?? null))
                            <img src="{{ $branding['logo_light_url'] }}" alt="" class="h-8 w-auto dark:hidden">
                        @endif
                        @if (! empty($branding['logo_dark_url'] ?? null))
                            <img src="{{ $branding['logo_dark_url'] }}" alt="" class="hidden h-8 w-auto dark:block">
                        @endif
                    @else
                        <svg class="h-8 w-8 shrink-0" viewBox="0 0 40 40" fill="none" aria-hidden="true">
                            <defs>
                                <linearGradient id="uac-mark-portal" x1="4" y1="2" x2="36" y2="38" gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#6366F1" />
                                    <stop offset="1" stop-color="#4F46E5" />
                                </linearGradient>
                            </defs>
                            <rect width="40" height="40" rx="10" fill="url(#uac-mark-portal)" />
                            <path d="M12 20.75L17.25 26L28 14.75" stroke="#FFFFFF" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    @endif
                    <span class="truncate text-base font-bold tracking-tight text-slate-900 dark:text-slate-100">
                        {{ $appBrandName ?? config('app.name', 'UAC') }}
                    </span>
                </div>

                <div class="flex items-center gap-3">
                    <div class="hidden text-right sm:block">
                        <p class="max-w-[14rem] truncate text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $user->name }}</p>
                        <p class="max-w-[14rem] truncate text-xs text-slate-500 dark:text-slate-400">{{ $user->email }}</p>
                    </div>

                    @php
                        $portalAnnouncements = $announcements ?? collect();
                        $portalHasMaintenance = filled($maintenanceMessage ?? null);
                        $portalShowsAnnouncements = $portalAnnouncements->isNotEmpty() || $portalHasMaintenance;
                    @endphp

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-white/60 bg-white/80 px-3 py-2 text-sm font-semibold text-slate-600 shadow-sm backdrop-blur transition-all hover:border-indigo-300 hover:bg-white hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-white/10 dark:bg-slate-900/70 dark:text-slate-300 dark:hover:border-indigo-500/50 dark:hover:bg-slate-900 dark:hover:text-slate-100"
                        >
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-7.5A2.25 2.25 0 003.75 5.25v13.5A2.25 2.25 0 006 21h7.5a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                            </svg>
                            Log out
                        </button>
                    </form>

                    @include('partials.portal-notification-bell')

                    @if ($portalShowsAnnouncements)
                        <button
                            type="button"
                            data-announcements-open
                            aria-controls="portal-announcements-panel"
                            aria-expanded="false"
                            aria-label="Announcements"
                            class="relative inline-flex h-10 w-10 items-center justify-center rounded-lg border border-white/60 bg-white/80 text-slate-600 shadow-sm backdrop-blur transition-all hover:border-indigo-300 hover:bg-white hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-white/10 dark:bg-slate-900/70 dark:text-slate-300 dark:hover:border-indigo-500/50 dark:hover:bg-slate-900 dark:hover:text-slate-100"
                        >
                            <span class="sr-only">Announcements</span>
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 1 1 0-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 0 1-1.44-4.282m3.102.069a18.03 18.03 0 0 1-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 0 1 8.835 2.535M10.34 6.66a23.847 23.847 0 0 0 8.835-2.535m0 0A23.74 23.74 0 0 0 18.795 3m.38 1.125a23.91 23.91 0 0 1 1.014 5.395m-1.014 8.855c-.118.38-.245.754-.38 1.125m.38-1.125a23.91 23.91 0 0 0 1.014-5.395m0-3.46c.495.413.811 1.035.811 1.73 0 .695-.316 1.317-.811 1.73m0-3.46a24.347 24.347 0 0 1 0 3.46" />
                            </svg>
                            <span data-announcements-unseen class="hidden absolute -right-1.5 -top-1.5">
                                <span
                                    class="inline-flex min-w-[1.15rem] items-center justify-center rounded-full bg-indigo-600 px-1 text-[10px] font-bold leading-[1.15rem] text-white ring-2 ring-white dark:ring-slate-900"
                                    aria-live="polite"
                                >
                                    <span data-announcements-unseen-count>0</span>
                                </span>
                            </span>
                        </button>
                    @endif
                </div>
            </div>
        </header>

        @include('partials.portal-announcements', [
            'announcements' => $announcements ?? collect(),
            'maintenanceMessage' => $maintenanceMessage ?? null,
        ])
        @include('partials.portal-notification-modal')

        <main class="mx-auto flex w-full max-w-6xl flex-1 flex-col justify-center px-4 py-12 sm:px-6 lg:px-8">
            <div class="mb-10 text-center">
                <p class="inline-flex items-center gap-2 rounded-full border border-white/60 bg-white/75 px-3 py-1 text-xs font-semibold uppercase tracking-widest text-indigo-600 shadow-sm backdrop-blur dark:border-white/10 dark:bg-slate-900/60 dark:text-indigo-300">
                    <span class="relative flex h-1.5 w-1.5">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-indigo-400 opacity-75"></span>
                        <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-indigo-500"></span>
                    </span>
                    Module launcher
                </p>
                <h1 class="portal-welcome mt-4 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl dark:text-white">
                    Welcome, {{ $user->name }}
                </h1>
            </div>

            @php
                $accentStyles = [
                    'indigo' => 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400',
                    'violet' => 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-400',
                    'sky' => 'bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-400',
                    'teal' => 'bg-teal-50 text-teal-600 dark:bg-teal-500/10 dark:text-teal-400',
                    'slate' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
                    'light-green' => 'bg-green-50 text-green-600 dark:bg-green-500/10 dark:text-green-400',
                ];
            @endphp

            @if (count($modules) > 0)
                <div class="flex flex-wrap justify-center gap-5" data-module-grid>
                    @foreach ($modules as $module)
                        <a
                            href="{{ $module['url'] }}"
                            @if ($module['open_in_new_tab']) target="_blank" rel="noopener noreferrer" @endif
                            class="group relative flex w-full flex-col overflow-hidden rounded-3xl border border-white/60 bg-white/75 p-6 shadow-xl shadow-slate-900/5 backdrop-blur-xl transition-all duration-300 hover:-translate-y-1 hover:border-indigo-300/80 hover:shadow-2xl hover:shadow-indigo-500/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 sm:w-[calc(50%-0.625rem)] lg:w-[calc(33.333%-0.834rem)] dark:border-white/10 dark:bg-slate-900/60 dark:shadow-black/20 dark:hover:border-indigo-400/40"
                            data-module="{{ $module['key'] }}"
                        >
                            <span class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-white/80 to-transparent dark:via-white/20" aria-hidden="true"></span>
                            <span class="pointer-events-none absolute -right-12 -top-12 h-32 w-32 rounded-full bg-indigo-400/10 blur-2xl transition-opacity duration-300 group-hover:bg-indigo-400/20" aria-hidden="true"></span>

                            <div class="relative flex items-start justify-between gap-4">
                                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl {{ $accentStyles[$module['accent']] ?? $accentStyles['indigo'] }} ring-1 ring-inset ring-white/50 dark:ring-white/10">
                                    @if ($module['icon'] !== null)
                                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $module['icon'] }}" />
                                        </svg>
                                    @else
                                        <span class="text-sm font-bold">{{ $module['initials'] }}</span>
                                    @endif
                                </span>

                                <span class="inline-flex items-center gap-1 text-sm font-semibold text-indigo-600 dark:text-indigo-400">
                                    Open
                                    <svg class="h-4 w-4 shrink-0 transition-transform group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                    </svg>
                                </span>
                            </div>

                            <div class="relative mt-5">
                                <h2 class="text-lg font-semibold tracking-tight text-slate-900 dark:text-slate-100">{{ $module['name'] }}</h2>
                                @if ($module['description'] !== '')
                                    <p class="mt-1.5 text-sm leading-relaxed text-slate-600 dark:text-slate-400">{{ $module['description'] }}</p>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            @else
                <div class="rounded-3xl border border-dashed border-slate-300/80 bg-white/75 p-10 text-center shadow-xl shadow-slate-900/5 backdrop-blur-xl dark:border-white/10 dark:bg-slate-900/60 dark:shadow-black/20">
                    <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">No modules available</h2>
                    <p class="mx-auto mt-2 max-w-md text-sm text-slate-600 dark:text-slate-400">
                        Your account does not have access to any modules yet. Contact an administrator to request access.
                    </p>
                </div>
            @endif
        </main>

        <x-site-footer />
    </div>

    <x-theme-toggle />
    @include('partials.flash-toasts')

    <script>
        (function () {
            var container = document.querySelector('[data-portal-slides]');
            if (!container) { return; }

            var slides = container.querySelectorAll('.portal-slide');
            if (slides.length < 2) { return; }

            var reduceMotion = document.documentElement.getAttribute('data-reduce-motion') === 'true'
                || (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
            if (reduceMotion) { return; }

            var interval = parseInt(container.dataset.interval, 10) || 6000;
            var index = 0;

            window.setInterval(function () {
                slides[index].classList.remove('is-active');
                index = (index + 1) % slides.length;
                slides[index].classList.add('is-active');
            }, interval);
        })();
    </script>
</body>
</html>
