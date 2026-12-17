@extends('layouts.app')

@section('title', 'Notification settings')

@section('content')
    <div class="mx-auto w-full max-w-5xl space-y-6">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-1.5">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">Notification settings</h1>
                <p class="text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                    Choose which optional emails you receive and review recent delivery activity for your account.
                </p>
            </div>

            @if ($nav['notifications'] ?? false)
                <a
                    href="{{ route('list.Notifications.php') }}"
                    class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                >
                    Delivery history
                </a>
            @endif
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

        <section aria-labelledby="notification-preferences-heading" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                <h2 id="notification-preferences-heading" class="text-base font-semibold text-slate-900 dark:text-white">Email notifications</h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Security and account activity emails are always sent. Choose which optional categories you want to receive.
                </p>
            </div>

            <div class="space-y-3 px-5 py-5">
                <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3 dark:border-slate-800 dark:bg-slate-950/40">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-slate-700 dark:text-slate-300">Security and account activity</p>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            Password changes and access or role changes.
                        </p>
                    </div>
                    <span class="inline-flex shrink-0 items-center rounded-full border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-600 shadow-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                        Always on
                    </span>
                </div>

                <form method="POST" action="{{ route('notifications.preferences.update') }}" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <label for="notification-system-announcements" class="flex cursor-pointer items-start justify-between gap-4 rounded-xl border border-slate-200 bg-white px-4 py-3 transition-colors hover:border-slate-300 hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-slate-700 dark:hover:bg-slate-800/40">
                        <span class="min-w-0">
                            <span class="block text-sm font-medium text-slate-700 dark:text-slate-300">System announcements</span>
                            <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">
                                Maintenance notices and release announcements.
                            </span>
                        </span>
                        <span class="relative mt-0.5 inline-flex h-6 w-11 shrink-0 items-center">
                            <input
                                id="notification-system-announcements"
                                type="checkbox"
                                name="system_announcements_enabled"
                                value="1"
                                @checked((bool) old('system_announcements_enabled', $notificationPreferences?->system_announcements_enabled ?? true))
                                class="peer sr-only"
                            >
                            <span class="absolute inset-0 rounded-full bg-slate-200 transition-colors peer-checked:bg-indigo-600 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 peer-focus-visible:ring-offset-2 dark:bg-slate-700 dark:peer-focus-visible:ring-offset-slate-900" aria-hidden="true"></span>
                            <span class="pointer-events-none absolute left-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-5" aria-hidden="true"></span>
                        </span>
                    </label>

                    <div class="flex justify-end">
                        <button
                            type="submit"
                            class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900"
                        >
                            Save preferences
                        </button>
                    </div>
                </form>
            </div>
        </section>

        <section aria-labelledby="notification-activity-heading" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                <h2 id="notification-activity-heading" class="text-base font-semibold text-slate-900 dark:text-white">Notification activity</h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Recent emails sent to your account. Internal delivery diagnostics are never shown here.
                </p>
            </div>

            @if ($notificationDeliveries->isNotEmpty())
                <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach ($notificationDeliveries as $delivery)
                        @php
                            $status = $delivery->effectiveStatus();
                        @endphp
                        <li class="flex flex-col gap-2 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-slate-700 dark:text-slate-300">
                                    {{ str_replace('_', ' ', ucfirst($delivery->notification_type)) }}
                                </p>
                                @if ($status === \App\Models\NotificationDelivery::STATUS_FAILED)
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        {{ $delivery->user_message ?: 'Your email could not be delivered. Please try again later.' }}
                                    </p>
                                @elseif ($status === \App\Models\NotificationDelivery::STATUS_SUPPRESSED)
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        {{ $delivery->suppressionReasonLabel() ?? 'Not sent.' }}.
                                    </p>
                                @endif
                            </div>
                            <div class="flex shrink-0 items-center gap-3">
                                @if ($status === \App\Models\NotificationDelivery::STATUS_DELIVERED)
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:border-emerald-900/70 dark:bg-emerald-500/10 dark:text-emerald-400">Delivered</span>
                                @elseif ($status === \App\Models\NotificationDelivery::STATUS_SUPPRESSED)
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">Suppressed</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-medium text-red-700 dark:border-red-900/70 dark:bg-red-500/10 dark:text-red-400">Failed</span>
                                @endif
                                <time class="whitespace-nowrap text-xs text-slate-500 dark:text-slate-400" datetime="{{ $delivery->created_at?->toIso8601String() }}">
                                    <x-local-time :at="$delivery->created_at" fallback="-" />
                                </time>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="px-5 py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                    No notifications sent to your account yet.
                </p>
            @endif
        </section>
    </div>
@endsection
