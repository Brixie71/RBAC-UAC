<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Set up two-factor authentication - {{ config('app.name', 'UAC') }}</title>
    @include('partials.theme-bootstrap')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-slate-50 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    <div class="flex w-full flex-1 items-center justify-center px-4 py-8">
    <div class="w-full max-w-lg">
        <div class="mb-6 text-center">
            <h1 class="text-2xl font-semibold tracking-tight text-indigo-700 dark:text-indigo-400">{{ config('app.name', 'UAC') }}</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Set up two-factor authentication</p>
        </div>

        <div class="space-y-6 rounded-lg border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div>
                <h2 class="text-base font-semibold text-slate-800 dark:text-slate-200">1. Add this account to your authenticator app</h2>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Enter this manual setup key in your authenticator app.</p>
                <code class="mt-2 block break-all rounded-md bg-slate-100 px-3 py-2 font-mono text-sm text-slate-800 dark:bg-slate-800 dark:text-slate-200">{{ $secret }}</code>
                <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">Provisioning URI:</p>
                <code class="mt-1 block break-all rounded-md bg-slate-50 px-3 py-2 font-mono text-xs text-slate-600 dark:bg-slate-950/60 dark:text-slate-400">{{ $provisioningUri }}</code>
            </div>

            <div>
                <h2 class="text-base font-semibold text-slate-800 dark:text-slate-200">2. Save your backup codes</h2>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Each code can be used once. Store them somewhere safe; they will not be shown again.</p>
                <ul class="mt-2 grid grid-cols-2 gap-2 rounded-md border border-slate-200 bg-slate-50 p-3 font-mono text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-200">
                    @foreach ($backupCodes as $backupCode)
                        <li>{{ $backupCode }}</li>
                    @endforeach
                </ul>
            </div>

            <div>
                <h2 class="text-base font-semibold text-slate-800 dark:text-slate-200">3. Confirm the code from your app</h2>

                <form method="POST" action="{{ route('two-factor.setup.confirm') }}" class="mt-3 space-y-4">
                    @csrf

                    <div>
                        <label for="code" class="block text-sm font-medium text-slate-700 dark:text-slate-300">6-digit authentication code</label>
                        <input id="code" name="code" type="text" value="{{ old('code') }}" required autofocus autocomplete="one-time-code"
                            class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100 dark:placeholder:text-slate-500">
                        @error('code')
                            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="w-full rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-400">
                        Confirm and sign in
                    </button>
                </form>
            </div>

            <form method="POST" action="{{ route('two-factor.cancel') }}">
                @csrf
                <button type="submit" class="w-full rounded-md border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                    Cancel and return to sign in
                </button>
            </form>
        </div>
    </div>
    </div>

    <x-site-footer />

    <x-theme-toggle />
    @include('partials.flash-toasts')
</body>
</html>
