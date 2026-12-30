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
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    @include('partials.site-announcements', [
        'announcements' => ($siteAnnouncements['top'] ?? collect()),
        'variant' => 'top',
    ])

    <header class="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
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

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-600 shadow-sm transition-colors hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-slate-100"
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-7.5A2.25 2.25 0 003.75 5.25v13.5A2.25 2.25 0 006 21h7.5a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                        </svg>
                        Log out
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="mb-8">
            <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600 dark:text-indigo-400">Module launcher</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl">Welcome, {{ $user->name }}</h1>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">Choose a module to continue.</p>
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
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3" data-module-grid>
                @foreach ($modules as $module)
                    <a
                        href="{{ $module['url'] }}"
                        @if ($module['open_in_new_tab']) target="_blank" rel="noopener noreferrer" @endif
                        class="group flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition-colors hover:border-indigo-300 hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-indigo-700"
                        data-module="{{ $module['key'] }}"
                    >
                        <div class="flex items-start justify-between gap-4">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl {{ $accentStyles[$module['accent']] ?? $accentStyles['indigo'] }}">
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

                        <div class="mt-4">
                            <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">{{ $module['name'] }}</h2>
                            @if ($module['description'] !== '')
                                <p class="mt-1.5 text-sm leading-relaxed text-slate-600 dark:text-slate-400">{{ $module['description'] }}</p>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        @else
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center dark:border-slate-700 dark:bg-slate-900">
                <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">No modules available</h2>
                <p class="mx-auto mt-2 max-w-md text-sm text-slate-600 dark:text-slate-400">
                    Your account does not have access to any modules yet. Contact an administrator to request access.
                </p>
            </div>
        @endif

        @if (! empty($branding['footer_text'] ?? null) || ! empty($branding['support_url'] ?? null))
            <footer class="mt-10 border-t border-slate-200 pt-4 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                @if (! empty($branding['footer_text'] ?? null))
                    <span>{{ $branding['footer_text'] }}</span>
                @endif
                @if (! empty($branding['support_url'] ?? null))
                    <a href="{{ $branding['support_url'] }}" class="ml-1 font-medium text-indigo-600 hover:underline dark:text-indigo-400" target="_blank" rel="noopener noreferrer">Support</a>
                @endif
            </footer>
        @endif
    </main>

    <x-theme-toggle />
    @include('partials.flash-toasts')
</body>
</html>
