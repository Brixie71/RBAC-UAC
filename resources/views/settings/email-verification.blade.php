@extends('layouts.app')

@section('title', 'Email Verification')

@section('content')
    @php
        $invitationValue = (int) old('invitation_link_expiration_minutes', $expirations[\App\Services\Settings\AccountLinkExpirationSettings::KEY_INVITATION_LINK]);
        $recoveryValue = (int) old('recovery_code_expiration_minutes', $expirations[\App\Services\Settings\AccountLinkExpirationSettings::KEY_RECOVERY_CODE]);
        $verificationValue = (int) old('email_verification_expiration_minutes', $expirations[\App\Services\Settings\AccountLinkExpirationSettings::KEY_EMAIL_VERIFICATION]);
        $ipLimitValue = (int) old('email_verification_ip_hourly_limit', $ipHourlyLimit);
        $runtimeValue = (bool) old('email_verification_enabled', $runtimeEnabled);
    @endphp

    <div class="mx-auto w-full max-w-5xl space-y-6">
        <header class="space-y-1.5">
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">Email Verification</h1>
            <p class="text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                Control the account creation and email verification module, link expiration durations, and rate limits.
            </p>
        </header>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-500/25 bg-rose-500/10 px-4 py-3 text-sm text-rose-700 dark:text-rose-400">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-500/25 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-400">
                {{ session('status') }}
            </div>
        @endif

        @unless ($configEnabled)
            <div role="status" class="rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-800 dark:text-amber-300">
                <p class="font-semibold">Locked by the environment configuration</p>
                <p class="mt-1">
                    The master switch <code class="rounded bg-amber-500/10 px-1 py-0.5 font-mono text-xs">UAC_EMAIL_VERIFICATION_ENABLED</code>
                    is off. The runtime toggle below cannot enable email verification until the environment switch is turned on.
                </p>
            </div>
        @endunless

        <form method="POST" action="{{ route('update.EmailVerification.php') }}" class="space-y-6">
            @csrf
            @method('PUT')

            <section aria-labelledby="email-verification-module-heading" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                    <h2 id="email-verification-module-heading" class="text-base font-semibold text-slate-900 dark:text-white">Module state</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        Environment master switch:
                        <span class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-medium {{ $configEnabled
                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/70 dark:bg-emerald-500/10 dark:text-emerald-400'
                            : 'border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300' }}">
                            {{ $configEnabled ? 'Enabled' : 'Disabled' }}
                        </span>
                    </p>
                </div>

                <div class="px-5 py-5">
                    <label for="email-verification-enabled" class="flex cursor-pointer items-start justify-between gap-4 rounded-xl border border-slate-200 bg-white px-4 py-3 transition-colors hover:border-slate-300 hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-slate-700 dark:hover:bg-slate-800/40">
                        <span class="min-w-0">
                            <span class="block text-sm font-medium text-slate-700 dark:text-slate-300">Enable email verification at runtime</span>
                            <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">
                                Invitations, email verification, forced password resets, and self-service profile become active when both this toggle and the environment switch are on.
                            </span>
                        </span>
                        <span class="relative mt-0.5 inline-flex h-6 w-11 shrink-0 items-center">
                            <input type="hidden" name="email_verification_enabled" value="0">
                            <input
                                id="email-verification-enabled"
                                type="checkbox"
                                name="email_verification_enabled"
                                value="1"
                                @checked($runtimeValue)
                                class="peer sr-only"
                            >
                            <span class="absolute inset-0 rounded-full bg-slate-200 transition-colors peer-checked:bg-indigo-600 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 peer-focus-visible:ring-offset-2 dark:bg-slate-700 dark:peer-focus-visible:ring-offset-slate-900" aria-hidden="true"></span>
                            <span class="pointer-events-none absolute left-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-5" aria-hidden="true"></span>
                        </span>
                    </label>
                </div>
            </section>

            <section aria-labelledby="email-verification-expiry-heading" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                    <h2 id="email-verification-expiry-heading" class="text-base font-semibold text-slate-900 dark:text-white">Link expiration</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        How long each emailed link or code stays valid before it expires.
                    </p>
                </div>

                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <label for="invitation-link-expiration-minutes" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Invitation link expiration</label>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Minutes before invitation and password-setup links expire (1 to 60).</p>
                        </div>
                        <input
                            id="invitation-link-expiration-minutes"
                            type="number"
                            name="invitation_link_expiration_minutes"
                            min="1"
                            max="60"
                            required
                            value="{{ $invitationValue }}"
                            class="w-full shrink-0 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 sm:w-32"
                        >
                    </div>

                    <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <label for="recovery-code-expiration-minutes" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Recovery code expiration</label>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Minutes before invitation recovery codes expire (1 to 30).</p>
                        </div>
                        <input
                            id="recovery-code-expiration-minutes"
                            type="number"
                            name="recovery_code_expiration_minutes"
                            min="1"
                            max="30"
                            required
                            value="{{ $recoveryValue }}"
                            class="w-full shrink-0 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 sm:w-32"
                        >
                    </div>

                    <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <label for="email-verification-expiration-minutes" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Email verification expiration</label>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Minutes before activation and email-change verification links expire (1 to 60).</p>
                        </div>
                        <input
                            id="email-verification-expiration-minutes"
                            type="number"
                            name="email_verification_expiration_minutes"
                            min="1"
                            max="60"
                            required
                            value="{{ $verificationValue }}"
                            class="w-full shrink-0 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 sm:w-32"
                        >
                    </div>
                </div>
            </section>

            <section aria-labelledby="email-verification-limits-heading" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                    <h2 id="email-verification-limits-heading" class="text-base font-semibold text-slate-900 dark:text-white">Rate limits</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        Limits that protect verification and invitation endpoints.
                    </p>
                </div>

                <div class="px-5 py-4">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <label for="email-verification-ip-hourly-limit" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Email verification IP hourly limit</label>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Maximum verification link issuances per IP address per hour (1 to 100).</p>
                        </div>
                        <input
                            id="email-verification-ip-hourly-limit"
                            type="number"
                            name="email_verification_ip_hourly_limit"
                            min="1"
                            max="100"
                            required
                            value="{{ $ipLimitValue }}"
                            class="w-full shrink-0 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 sm:w-32"
                        >
                    </div>
                </div>
            </section>

            <div class="flex justify-end">
                <button
                    type="submit"
                    class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900"
                >
                    Save
                </button>
            </div>
        </form>
    </div>
@endsection
