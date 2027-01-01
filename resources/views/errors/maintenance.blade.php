<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-accent="{{ $themePreferences['accent'] ?? 'default' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Maintenance - {{ $appBrandName ?? config('app.name', 'UAC') }}</title>
    @if (! empty($branding['favicon_url'] ?? null))
        <link rel="icon" href="{{ $branding['favicon_url'] }}">
    @endif
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen flex-col bg-slate-50 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    <main class="my-auto w-[calc(100%-2rem)] max-w-lg self-center rounded-xl border border-amber-200 bg-white p-6 shadow-sm dark:border-amber-500/30 dark:bg-slate-900">
        <p class="text-xs font-semibold uppercase tracking-wide text-amber-600 dark:text-amber-400">Scheduled maintenance</p>
        <h1 class="mt-2 text-xl font-semibold">{{ $appBrandName ?? config('app.name', 'UAC') }} is temporarily unavailable</h1>
        <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ $message }}</p>
        <p class="mt-4 text-xs text-slate-500 dark:text-slate-400">Administrators can still sign in to manage settings.</p>
        <a href="{{ route('login') }}" class="mt-5 inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">Sign in</a>
    </main>

    <x-site-footer />
</body>
</html>
