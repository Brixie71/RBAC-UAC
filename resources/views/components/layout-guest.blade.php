@props(['title' => 'Account', 'backgroundUrl' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @include('partials.theme-html-attributes')>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} - {{ $appBrandName ?? config('app.name', 'UAC') }}</title>
    @if (! empty($branding['favicon_url'] ?? null))
        <link rel="icon" href="{{ $branding['favicon_url'] }}">
    @endif
    @include('partials.theme-bootstrap')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if (! empty($brandStyle ?? null))
        <style>{!! $brandStyle !!}</style>
    @endif
</head>
<body
    class="flex min-h-screen flex-col items-center justify-center bg-slate-50 px-4 py-10 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100"
    @if ($backgroundUrl)
        style="background-image: linear-gradient(rgba(248, 250, 252, 0.86), rgba(248, 250, 252, 0.92)), url('{{ $backgroundUrl }}'); background-size: cover; background-position: center;"
    @endif
>
    @include('partials.site-announcements', [
        'announcements' => ($siteAnnouncements['top'] ?? collect()),
        'variant' => 'top',
    ])

    <div class="w-full max-w-md">
        <div class="mb-6 text-center">
            @if (! empty($branding['logo_light_url'] ?? null) || ! empty($branding['logo_dark_url'] ?? null))
                @if (! empty($branding['logo_light_url'] ?? null))
                    <img src="{{ $branding['logo_light_url'] }}" alt="{{ $appBrandName ?? config('app.name', 'UAC') }}" class="mx-auto h-12 w-auto dark:hidden">
                @endif
                @if (! empty($branding['logo_dark_url'] ?? null))
                    <img src="{{ $branding['logo_dark_url'] }}" alt="{{ $appBrandName ?? config('app.name', 'UAC') }}" class="mx-auto hidden h-12 w-auto dark:block">
                @endif
            @endif
            <h1 class="mt-3 text-2xl font-semibold tracking-tight text-indigo-700 dark:text-indigo-400">{{ $appBrandName ?? config('app.name', 'UAC') }}</h1>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            {{ $slot }}
        </div>

        @if (! empty($branding['footer_text'] ?? null) || ! empty($branding['support_url'] ?? null))
            <footer class="mt-6 text-center text-xs text-slate-500 dark:text-slate-400">
                @if (! empty($branding['footer_text'] ?? null))
                    <span>{{ $branding['footer_text'] }}</span>
                @endif
                @if (! empty($branding['support_url'] ?? null))
                    <a href="{{ $branding['support_url'] }}" class="font-medium text-indigo-600 hover:underline dark:text-indigo-400" target="_blank" rel="noopener noreferrer">Support</a>
                @endif
            </footer>
        @endif
    </div>

    <x-theme-toggle />
    @include('partials.flash-toasts')
</body>
</html>
