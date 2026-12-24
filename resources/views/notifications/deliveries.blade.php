@extends('layouts.app')

@section('title', 'Notification center')

@section('content')
    <div class="mx-auto w-full max-w-7xl space-y-6">
        @include('notifications._center-header', [
            'activeTab' => 'sent',
            'subtitle' => 'Review the email delivery history and retry failed deliveries. Delivery records are immutable; a retry records a separate attempt against the original.',
        ])

        {{-- Search, filters, and date range controls (GET) --}}
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 p-4 dark:border-slate-800">
                <form method="GET" action="{{ route('list.Notifications.php') }}" role="search" class="space-y-3">
                    <input type="hidden" name="per_page" value="{{ $perPage }}">

                    {{-- Row 1 - search --}}
                    <div class="relative">
                        <label for="notification-search" class="sr-only">Search deliveries by recipient email</label>
                        <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path stroke-linecap="round" d="m16 16 4 4" />
                        </svg>
                        <input
                            id="notification-search"
                            type="search"
                            name="search"
                            value="{{ $filters['search'] ?? '' }}"
                            maxlength="100"
                            autocomplete="off"
                            placeholder="Search recipient email..."
                            class="block w-full rounded-lg border border-slate-200 bg-white py-2.5 pr-3 pl-9 text-sm text-slate-900 placeholder:text-slate-400 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                        >
                    </div>

                    {{-- Row 2 - filters and actions --}}
                    <div class="flex flex-wrap items-center gap-3">
                        <x-settings.filter-select name="status" label="Filter by delivery status" class="w-44">
                            <option value="" @selected(($filters['status'] ?? '') === '')>All statuses</option>
                            <option value="delivered" @selected(($filters['status'] ?? '') === 'delivered')>Delivered</option>
                            <option value="failed" @selected(($filters['status'] ?? '') === 'failed')>Failed</option>
                            <option value="suppressed" @selected(($filters['status'] ?? '') === 'suppressed')>Suppressed</option>
                        </x-settings.filter-select>

                        <x-settings.filter-select name="type" label="Filter by notification type" class="w-56">
                            <option value="">All types</option>
                            @foreach ($types as $type)
                                <option value="{{ $type }}" @selected(($filters['type'] ?? '') === $type)>{{ $type }}</option>
                            @endforeach
                        </x-settings.filter-select>

                        <div class="flex items-center gap-2 sm:ml-auto">
                            <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-white">
                                Apply filters
                            </button>

                            @if ($hasFilters)
                                <a href="{{ route('list.Notifications.php') }}" class="inline-flex items-center justify-center rounded-lg px-3 py-2.5 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white">
                                    Clear
                                </a>
                            @endif
                        </div>
                    </div>

                    {{-- Row 3 - date and time range --}}
                    <div class="flex flex-wrap items-center gap-3">
                        <div class="relative">
                            <label for="delivery-date-from" class="sr-only">From date and time</label>
                            <input
                                id="delivery-date-from"
                                type="text"
                                name="date_from"
                                value="{{ $dateFrom }}"
                                placeholder="dd/mm/yyyy at hh:mm AM/PM"
                                autocomplete="off"
                                data-flatpickr
                                data-flatpickr-max="today"
                                class="block w-60 rounded-lg border border-slate-200 bg-white py-2.5 pr-3 pl-3 text-sm text-slate-700 placeholder:text-slate-400 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200 dark:placeholder:text-slate-500"
                            >
                        </div>

                        <span class="text-sm font-medium text-slate-500 dark:text-slate-400">to</span>

                        <div class="relative">
                            <label for="delivery-date-to" class="sr-only">To date and time</label>
                            <input
                                id="delivery-date-to"
                                type="text"
                                name="date_to"
                                value="{{ $dateTo }}"
                                placeholder="dd/mm/yyyy at hh:mm AM/PM"
                                autocomplete="off"
                                data-flatpickr
                                data-flatpickr-max="today"
                                class="block w-60 rounded-lg border border-slate-200 bg-white py-2.5 pr-3 pl-3 text-sm text-slate-700 placeholder:text-slate-400 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200 dark:placeholder:text-slate-500"
                            >
                        </div>
                    </div>
                </form>
            </div>
        </div>

        @if ($deliveries->isEmpty())
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                @if ($hasFilters)
                    <x-empty-state heading="No matching deliveries" description="No email deliveries match the current filters.">
                        <x-slot:icon>
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <circle cx="11" cy="11" r="7" />
                                <path stroke-linecap="round" d="m16 16 4 4" />
                            </svg>
                        </x-slot:icon>
                        <x-slot:action>
                            <a href="{{ route('list.Notifications.php') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">
                                Clear filters
                            </a>
                        </x-slot:action>
                    </x-empty-state>
                @else
                    <x-empty-state heading="No deliveries yet" description="Email delivery records will appear here as notifications are sent.">
                        <x-slot:icon>
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 9.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                            </svg>
                        </x-slot:icon>
                    </x-empty-state>
                @endif
            </div>
        @else
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                {{-- Results summary --}}
                <div class="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm font-medium text-slate-700 dark:text-slate-300">Delivery history</p>

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                        <p class="text-xs text-slate-500 dark:text-slate-400" aria-live="polite">
                            Showing {{ $deliveries->firstItem() ?? 0 }}&ndash;{{ $deliveries->lastItem() ?? 0 }} of
                            <span class="font-medium tabular-nums text-slate-700 dark:text-slate-300">{{ $deliveries->total() }}</span>
                            {{ Str::plural('delivery', $deliveries->total()) }}
                        </p>

                        <form method="GET" action="{{ route('list.Notifications.php') }}" class="flex items-center gap-2">
                            @foreach (request()->except(['per_page', 'page']) as $name => $value)
                                @if (is_scalar($value))
                                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                                @endif
                            @endforeach
                            <label for="delivery-per-page" class="text-xs font-medium text-slate-500 dark:text-slate-400">Rows per page</label>
                            <select
                                id="delivery-per-page"
                                name="per_page"
                                onchange="this.form.submit()"
                                class="cursor-pointer rounded-lg border border-slate-200 bg-white py-1.5 pr-7 pl-2.5 text-xs font-medium text-slate-700 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200"
                            >
                                @foreach ($perPageOptions as $option)
                                    <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>
                </div>

                {{-- Desktop table --}}
                <div class="hidden overflow-x-auto border-t border-slate-200 dark:border-slate-800 md:block">
                    <table class="min-w-full text-left text-sm">
                        <caption class="sr-only">Email delivery history</caption>
                        <thead class="bg-slate-50/75 dark:bg-slate-950/60">
                            <tr class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                <th scope="col" class="px-5 py-3">Timestamp</th>
                                <th scope="col" class="px-5 py-3">Recipient</th>
                                <th scope="col" class="px-5 py-3">Type</th>
                                <th scope="col" class="px-5 py-3">Status</th>
                                <th scope="col" class="px-5 py-3">Reason</th>
                                <th scope="col" class="px-5 py-3">Retries</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($deliveries as $delivery)
                                @php
                                    $latestRetry = $delivery->retries->last();
                                    $effectiveStatus = $latestRetry?->status ?? $delivery->status;
                                    $attemptCount = $delivery->retries->count();
                                    $canRetryDelivery = $canRetry
                                        && $delivery->status === \App\Models\NotificationDelivery::STATUS_FAILED
                                        && in_array($delivery->notification_type, $retryableTypes, true)
                                        && $retryableIds->contains($delivery->getKey())
                                        && $attemptCount < $maxRetries
                                        && $latestRetry?->status !== 'delivered';
                                @endphp
                                <tr class="align-top transition-colors hover:bg-slate-50 dark:hover:bg-slate-800/50">
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-600 dark:text-slate-400">
                                        <time datetime="{{ $delivery->created_at?->toIso8601String() }}">
                                            <x-local-time :at="$delivery->created_at" fallback="-" />
                                        </time>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="font-medium text-slate-900 dark:text-white">{{ $delivery->recipient_email }}</span>
                                        @if ($delivery->user !== null)
                                            <span class="mt-1 block text-xs text-slate-400 dark:text-slate-500">{{ $delivery->user->name }}</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-1 font-mono text-xs font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            {{ $delivery->notification_type }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4">
                                        @if ($effectiveStatus === 'delivered')
                                            <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:border-emerald-900/70 dark:bg-emerald-500/10 dark:text-emerald-400">Delivered</span>
                                        @elseif ($effectiveStatus === \App\Models\NotificationDelivery::STATUS_SUPPRESSED)
                                            <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">Suppressed</span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 rounded-full border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-medium text-red-700 dark:border-red-900/70 dark:bg-red-500/10 dark:text-red-400">Failed</span>
                                        @endif
                                        @if ($effectiveStatus !== $delivery->status)
                                            <span class="mt-1 block text-[11px] text-slate-400 dark:text-slate-500">Original: {{ $delivery->status }}</span>
                                        @endif
                                    </td>
                                    <td class="max-w-sm px-5 py-4 text-slate-600 dark:text-slate-400">
                                        {{ $delivery->suppressionReasonLabel() ?? $latestRetry?->failure_message ?? $delivery->failure_message ?? '-' }}
                                    </td>
                                    <td class="px-5 py-4">
                                        @if ($attemptCount > 0)
                                            <ul class="space-y-1 text-xs text-slate-500 dark:text-slate-400">
                                                @foreach ($delivery->retries as $retry)
                                                    <li class="whitespace-nowrap">
                                                        <span class="font-medium text-slate-700 dark:text-slate-300">Attempt {{ $retry->attempt_number }}</span>
                                                        <span class="{{ $retry->status === 'delivered' ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">{{ $retry->status }}</span>
                                                        <span class="block text-[11px]"><x-local-time :at="$retry->attempted_at" format="M d, h:i A" /></span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @else
                                            <span class="text-xs text-slate-400 dark:text-slate-500">None</span>
                                        @endif
                                        <span class="mt-1 block text-[11px] text-slate-400 dark:text-slate-500">{{ $attemptCount }} of {{ $maxRetries }} used</span>

                                        @if ($canRetryDelivery)
                                            <form id="retry-delivery-{{ $delivery->getKey() }}" method="POST" action="{{ route('admin.Notifications.php', $delivery->getKey()) }}" class="mt-2">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-white"
                                                >
                                                    Retry
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Mobile stacked cards --}}
            <div class="space-y-3 md:hidden">
                @foreach ($deliveries as $delivery)
                    @php
                        $latestRetry = $delivery->retries->last();
                        $effectiveStatus = $latestRetry?->status ?? $delivery->status;
                        $attemptCount = $delivery->retries->count();
                        $canRetryDelivery = $canRetry
                            && $delivery->status === \App\Models\NotificationDelivery::STATUS_FAILED
                            && in_array($delivery->notification_type, $retryableTypes, true)
                            && $retryableIds->contains($delivery->getKey())
                            && $attemptCount < $maxRetries
                            && $latestRetry?->status !== 'delivered';
                    @endphp
                    <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="break-words text-base font-semibold text-slate-900 dark:text-white">{{ $delivery->recipient_email }}</p>
                                @if ($delivery->user !== null)
                                    <p class="mt-1 truncate text-xs text-slate-500 dark:text-slate-400">{{ $delivery->user->name }}</p>
                                @endif
                                <span class="mt-2 inline-flex items-center rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                                    <x-local-time :at="$delivery->created_at" fallback="-" />
                                </span>
                            </div>
                            <div class="flex shrink-0 flex-col items-end gap-1">
                                @if ($effectiveStatus === 'delivered')
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:border-emerald-900/70 dark:bg-emerald-500/10 dark:text-emerald-400">Delivered</span>
                                @elseif ($effectiveStatus === \App\Models\NotificationDelivery::STATUS_SUPPRESSED)
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">Suppressed</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-medium text-red-700 dark:border-red-900/70 dark:bg-red-500/10 dark:text-red-400">Failed</span>
                                @endif
                                @if ($effectiveStatus !== $delivery->status)
                                    <span class="text-[11px] text-slate-400 dark:text-slate-500">Original: {{ $delivery->status }}</span>
                                @endif
                            </div>
                        </div>

                        <p class="mt-2 break-words text-sm text-slate-600 dark:text-slate-400">{{ $delivery->suppressionReasonLabel() ?? $latestRetry?->failure_message ?? $delivery->failure_message ?? '-' }}</p>

                        <dl class="mt-3 space-y-1.5 border-t border-slate-100 pt-3 text-sm dark:border-slate-800">
                            <div class="flex items-start justify-between gap-3">
                                <dt class="text-slate-500 dark:text-slate-400">Type</dt>
                                <dd class="text-right">
                                    <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-1 font-mono text-xs font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-300">{{ $delivery->notification_type }}</span>
                                </dd>
                            </div>
                            <div class="flex items-start justify-between gap-3">
                                <dt class="text-slate-500 dark:text-slate-400">Retries</dt>
                                <dd class="text-right">
                                    @if ($attemptCount > 0)
                                        <ul class="space-y-1 text-xs text-slate-500 dark:text-slate-400">
                                            @foreach ($delivery->retries as $retry)
                                                <li>
                                                    <span class="font-medium text-slate-700 dark:text-slate-300">Attempt {{ $retry->attempt_number }}</span>
                                                    <span class="{{ $retry->status === 'delivered' ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">{{ $retry->status }}</span>
                                                    <span class="block text-[11px]"><x-local-time :at="$retry->attempted_at" format="M d, h:i A" /></span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <span class="text-xs text-slate-400 dark:text-slate-500">None</span>
                                    @endif
                                    <span class="mt-1 block text-[11px] text-slate-400 dark:text-slate-500">{{ $attemptCount }} of {{ $maxRetries }} used</span>
                                </dd>
                            </div>
                        </dl>

                        @if ($canRetryDelivery)
                            <div class="mt-4 border-t border-slate-100 pt-3 dark:border-slate-800">
                                <button
                                    type="submit"
                                    form="retry-delivery-{{ $delivery->getKey() }}"
                                    class="inline-flex min-h-11 w-full items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                                >
                                    Retry
                                </button>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>

            @if ($deliveries->hasPages())
                <div class="rounded-xl border border-slate-200 bg-white px-5 py-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <x-pagination :paginator="$deliveries" label="deliveries" />
                </div>
            @endif
        @endif
    </div>

    <x-flatpickr />
@endsection
