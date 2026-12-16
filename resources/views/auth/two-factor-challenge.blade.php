<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Two-factor authentication - {{ config('app.name', 'UAC') }}</title>
    @include('partials.theme-bootstrap')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-50 px-4 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    <div class="w-full max-w-md">
        <div class="mb-6 text-center">
            <h1 class="text-2xl font-semibold tracking-tight text-indigo-700 dark:text-indigo-400">{{ config('app.name', 'UAC') }}</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Two-factor authentication</p>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            @if (session('error'))
                <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
                    {{ session('error') }}
                </div>
            @endif

            <p class="mb-4 text-sm text-slate-600 dark:text-slate-400">
                Enter the 6-digit code from your authenticator app, or use one of your recovery codes.
            </p>

            <form method="POST" action="{{ route('two-factor.challenge.verify') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="code" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Authentication or recovery code</label>
                    <input id="code" name="code" type="text" value="{{ old('code') }}" required autofocus autocomplete="one-time-code"
                        class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100 dark:placeholder:text-slate-500">
                    @error('code')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="w-full rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-400">
                    Verify and sign in
                </button>
            </form>

            <form method="POST" action="{{ route('two-factor.cancel') }}" class="mt-4">
                @csrf
                <button type="submit" class="w-full rounded-md border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                    Cancel and return to sign in
                </button>
            </form>
        </div>
    </div>

    <x-theme-toggle />
</body>
</html>
