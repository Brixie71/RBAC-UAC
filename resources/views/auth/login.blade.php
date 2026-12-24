<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @include('partials.theme-html-attributes')>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sign in - {{ $appBrandName ?? config('app.name', 'UAC') }}</title>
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
    class="flex min-h-screen items-center justify-center bg-slate-50 px-4 py-10 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100"
    @if (! empty($branding['login_background_url'] ?? null))
        style="background-image: linear-gradient(rgba(248, 250, 252, 0.86), rgba(248, 250, 252, 0.92)), url('{{ $branding['login_background_url'] }}'); background-size: cover; background-position: center;"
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
                    <img src="{{ $branding['logo_light_url'] }}" alt="{{ $appBrandName ?? config('app.name', 'UAC') }}" data-logo-size="{{ $branding['login_logo_size'] ?? 'medium' }}" class="login-logo dark:hidden">
                @endif
                @if (! empty($branding['logo_dark_url'] ?? null))
                    <img src="{{ $branding['logo_dark_url'] }}" alt="{{ $appBrandName ?? config('app.name', 'UAC') }}" data-logo-size="{{ $branding['login_logo_size'] ?? 'medium' }}" class="login-logo hidden dark:block">
                @endif
            @endif
            <h1 class="mt-3 text-2xl font-semibold tracking-tight text-indigo-700 dark:text-indigo-400">{{ $appBrandName ?? config('app.name', 'UAC') }}</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ $branding['login_welcome_text'] ?? 'Sign in to manage users, permissions and roles.' }}</p>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                        class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100 dark:placeholder:text-slate-500">
                    @error('email')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Password</label>
                    <input id="password" name="password" type="password" required
                        class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100 dark:placeholder:text-slate-500">
                    @error('password')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <label class="inline-flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                    <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 dark:border-slate-600 dark:bg-slate-950">
                    Remember me
                </label>

                <button type="submit" class="w-full rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-400">
                    Sign in
                </button>
            </form>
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
