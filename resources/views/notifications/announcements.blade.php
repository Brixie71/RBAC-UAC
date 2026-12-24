@extends('layouts.app')

@section('title', 'Announcements')

@section('content')
    <div class="mx-auto w-full max-w-5xl space-y-6">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-1.5">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">Announcements</h1>
                <p class="text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                    Send a maintenance notice or release announcement to UAC accounts.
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

        <div class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-col gap-4 border-b border-slate-200 px-5 py-4 dark:border-slate-800 sm:flex-row sm:items-start sm:justify-between">
                <div class="max-w-2xl">
                    <h2 class="text-base font-semibold text-slate-900 dark:text-white">Send a system announcement</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        Delivered by email to every other UAC account or selected accounts. You will not receive your own announcement; it is recorded as Delivered in your notification history. Recipients who disabled system announcements are recorded as suppressed and receive nothing.
                    </p>
                </div>
                <span class="inline-flex shrink-0 items-center rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    {{ $recipientCount }} {{ Str::plural('account', $recipientCount) }}
                </span>
            </div>

            <div class="px-5 py-5">
                <form method="POST" action="{{ route('create.Notifications.php') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="announcement-subject" class="block text-xs font-medium text-slate-500 dark:text-slate-400">
                            Subject <span class="text-red-500" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="announcement-subject"
                            type="text"
                            name="subject"
                            required
                            maxlength="150"
                            value="{{ old('subject') }}"
                            placeholder="Scheduled maintenance on Saturday"
                            class="mt-1.5 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                        >
                        @error('subject')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="announcement-body" class="block text-xs font-medium text-slate-500 dark:text-slate-400">
                            Message <span class="text-red-500" aria-hidden="true">*</span>
                        </label>
                        <textarea
                            id="announcement-body"
                            name="body"
                            rows="8"
                            required
                            maxlength="5000"
                            placeholder="Describe the maintenance window or release notes. Line breaks are preserved in the email."
                            class="mt-1.5 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                        >{{ old('body') }}</textarea>
                        <p class="mt-1 text-[11px] text-slate-400 dark:text-slate-500">
                            Sent as plain text. The email includes a link to notification settings so recipients can change their preferences.
                        </p>
                        @error('body')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    @php
                        $selectedRecipientMode = old('recipient_mode', 'all');
                        $selectedRecipientIds = array_map('intval', (array) old('recipient_ids', []));
                    @endphp

                    <fieldset class="space-y-3">
                        <legend class="text-xs font-medium text-slate-500 dark:text-slate-400">
                            Recipients <span class="text-red-500" aria-hidden="true">*</span>
                        </legend>

                        <div class="grid gap-2 sm:grid-cols-2">
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 transition-colors hover:border-slate-300 hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-slate-700 dark:hover:bg-slate-800/40">
                                <input
                                    type="radio"
                                    name="recipient_mode"
                                    value="all"
                                    @checked($selectedRecipientMode === 'all')
                                    class="mt-0.5 h-4 w-4 border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-950"
                                >
                                <span class="min-w-0">
                                    <span class="block text-sm font-medium text-slate-700 dark:text-slate-300">All users</span>
                                    <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">
                                        Every other account ({{ $recipientCount }}). This is the default.
                                    </span>
                                </span>
                            </label>

                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 transition-colors hover:border-slate-300 hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-slate-700 dark:hover:bg-slate-800/40">
                                <input
                                    type="radio"
                                    name="recipient_mode"
                                    value="selected"
                                    @checked($selectedRecipientMode === 'selected')
                                    class="mt-0.5 h-4 w-4 border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-950"
                                >
                                <span class="min-w-0">
                                    <span class="block text-sm font-medium text-slate-700 dark:text-slate-300">Selected users</span>
                                    <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">
                                        Choose which accounts receive this announcement.
                                    </span>
                                </span>
                            </label>
                        </div>

                        <div data-recipient-picker class="{{ $selectedRecipientMode === 'selected' ? '' : 'hidden' }} rounded-xl border border-slate-200 bg-slate-50/60 p-3 dark:border-slate-800 dark:bg-slate-950/40">
                            @if ($recipients->isNotEmpty())
                                <p class="mb-2 text-xs text-slate-500 dark:text-slate-400">Select at least one account.</p>
                                <div class="max-h-64 space-y-1.5 overflow-y-auto">
                                    @foreach ($recipients as $recipient)
                                        <label class="flex cursor-pointer items-start gap-3 rounded-lg px-2 py-1.5 transition-colors hover:bg-white dark:hover:bg-slate-900">
                                            <input
                                                type="checkbox"
                                                name="recipient_ids[]"
                                                value="{{ $recipient->id }}"
                                                @checked(in_array((int) $recipient->id, $selectedRecipientIds, true))
                                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-950"
                                            >
                                            <span class="min-w-0">
                                                <span class="block text-sm font-medium text-slate-700 dark:text-slate-300">{{ $recipient->name }}</span>
                                                <span class="block truncate text-xs text-slate-500 dark:text-slate-400">{{ $recipient->email }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-xs text-slate-500 dark:text-slate-400">No other accounts are available to receive an announcement.</p>
                            @endif
                        </div>

                        @error('recipient_ids')
                            <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                        @error('recipient_ids.*')
                            <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <fieldset class="grid gap-4 rounded-xl border border-slate-200 p-4 dark:border-slate-800 sm:grid-cols-3">
                        <legend class="px-1 text-xs font-medium text-slate-500 dark:text-slate-400">In-app banner</legend>

                        <div>
                            <label for="announcement-style" class="block text-xs font-medium text-slate-500 dark:text-slate-400">Style</label>
                            <select
                                id="announcement-style"
                                name="style"
                                class="mt-1.5 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                            >
                                @foreach (['info' => 'Info', 'success' => 'Success', 'warning' => 'Warning', 'critical' => 'Critical'] as $styleValue => $styleLabel)
                                    <option value="{{ $styleValue }}" @selected(old('style', 'info') === $styleValue)>{{ $styleLabel }}</option>
                                @endforeach
                            </select>
                            @error('style')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="announcement-position" class="block text-xs font-medium text-slate-500 dark:text-slate-400">Position</label>
                            <select
                                id="announcement-position"
                                name="position"
                                class="mt-1.5 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                            >
                                <option value="top" @selected(old('position', 'top') === 'top')>Top of page</option>
                                <option value="inline" @selected(old('position', 'top') === 'inline')>Inline content</option>
                            </select>
                            @error('position')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex items-end">
                            <label class="inline-flex cursor-pointer items-center gap-2 pb-2 text-sm text-slate-700 dark:text-slate-300">
                                <input type="hidden" name="dismissible" value="0">
                                <input
                                    type="checkbox"
                                    name="dismissible"
                                    value="1"
                                    @checked(old('dismissible', '1') === '1')
                                    class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-950"
                                >
                                Dismissible
                            </label>
                        </div>
                    </fieldset>

                    <div class="flex justify-end">
                        <button
                            type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900"
                        >
                            Send announcement
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Recent announcements</h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    The latest 10 per-recipient delivery outcomes. Complete history is available under Notifications.
                </p>
            </div>

            @if ($recentDeliveries->isNotEmpty())
                <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach ($recentDeliveries as $delivery)
                        <li class="flex flex-col gap-2 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-slate-700 dark:text-slate-300">{{ $delivery->recipient_email }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    @if ($delivery->status === \App\Models\NotificationDelivery::STATUS_SUPPRESSED)
                                        {{ $delivery->suppressionReasonLabel() ?? 'Not sent.' }}.
                                    @elseif ($delivery->status === \App\Models\NotificationDelivery::STATUS_FAILED)
                                        {{ $delivery->failure_message ?: 'Delivery failed.' }}
                                    @else
                                        Email delivered.
                                    @endif
                                </p>
                            </div>
                            <div class="flex shrink-0 items-center gap-3">
                                @if ($delivery->status === \App\Models\NotificationDelivery::STATUS_DELIVERED)
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:border-emerald-900/70 dark:bg-emerald-500/10 dark:text-emerald-400">Delivered</span>
                                @elseif ($delivery->status === \App\Models\NotificationDelivery::STATUS_SUPPRESSED)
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
                <p class="px-5 py-8 text-center text-sm text-slate-500 dark:text-slate-400">No announcements sent yet.</p>
            @endif
        </div>
    </div>

    <script>
        (function () {
            var picker = document.querySelector('[data-recipient-picker]');
            var radios = document.querySelectorAll('input[name="recipient_mode"]');

            if (!picker || !radios.length) {
                return;
            }

            function syncPicker() {
                var selected = Array.prototype.some.call(radios, function (radio) {
                    return radio.checked && radio.value === 'selected';
                });

                picker.classList.toggle('hidden', !selected);
            }

            Array.prototype.forEach.call(radios, function (radio) {
                radio.addEventListener('change', syncPicker);
            });

            syncPicker();
        })();
    </script>
@endsection
