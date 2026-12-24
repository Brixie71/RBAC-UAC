@extends('layouts.app')

@section('title', 'Notification center')

@section('content')
    @php
        $hasDateFilters = $dateFrom !== null || $dateTo !== null;
        $hasFilters = $search !== '' || $hasDateFilters || $status !== null || $delivery !== null || $type !== null || $perPage !== 20;
        $preservedQuery = array_filter([
            'q' => $search !== '' ? $search : null,
            'status' => $status,
            'delivery' => $delivery,
            'type' => $type,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'per_page' => $perPage !== 20 ? $perPage : null,
        ], fn ($value): bool => $value !== null && $value !== '');
    @endphp

    <div class="mx-auto w-full max-w-7xl space-y-6">
        @include('notifications._center-header', [
            'activeTab' => 'inbox',
            'subtitle' => 'View received notifications and announcements you delivered, star them, mark them as read, or remove them from your history.',
        ])

        {{-- Search, filters, and date range controls (GET) --}}
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <form id="notification-mark-all-form" method="POST" action="{{ route('notifications.read-all') }}" class="hidden">
                @csrf
            </form>

            <div class="border-b border-slate-200 p-4 dark:border-slate-800">
                <form method="GET" action="{{ route('notifications.index') }}" role="search" class="space-y-3">
                    <input type="hidden" name="filter" value="{{ $filter }}">
                    @if ($perPage !== 20)
                        <input type="hidden" name="per_page" value="{{ $perPage }}">
                    @endif

                    {{-- Row 1 - search --}}
                    <div class="relative">
                        <label for="notification-center-search" class="sr-only">Search notifications</label>
                        <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path stroke-linecap="round" d="m16 16 4 4" />
                        </svg>
                        <input
                            id="notification-center-search"
                            type="search"
                            name="q"
                            value="{{ $search }}"
                            maxlength="100"
                            autocomplete="off"
                            placeholder="Search by subject, message, type, or username..."
                            class="block w-full rounded-lg border border-slate-200 bg-white py-2.5 pr-3 pl-9 text-sm text-slate-900 placeholder:text-slate-400 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                        >
                    </div>

                    {{-- Row 2 - inbox status, filters, and submit --}}
                    <div class="flex flex-wrap items-center gap-3">
                        <div class="inline-flex shrink-0 items-center gap-1 rounded-lg bg-slate-100 p-1 dark:bg-slate-800" role="group" aria-label="Filter notifications">
                            <a
                                href="{{ route('notifications.index', array_merge(['filter' => 'unread'], $preservedQuery)) }}"
                                @if ($filter === 'unread') aria-current="true" @endif
                                @class([
                                    'inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500',
                                    'bg-white text-indigo-700 shadow-sm dark:bg-slate-900 dark:text-indigo-300' => $filter === 'unread',
                                    'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100' => $filter !== 'unread',
                                ])
                            >
                                Unread
                                @if ($unreadCount > 0)
                                    <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-indigo-600 px-1.5 py-0.5 text-[10px] font-semibold text-white">{{ $unreadCount }}</span>
                                @endif
                            </a>
                            <a
                                href="{{ route('notifications.index', array_merge(['filter' => 'all'], $preservedQuery)) }}"
                                @if ($filter === 'all') aria-current="true" @endif
                                @class([
                                    'inline-flex items-center rounded-md px-3 py-1.5 text-sm font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500',
                                    'bg-white text-indigo-700 shadow-sm dark:bg-slate-900 dark:text-indigo-300' => $filter === 'all',
                                    'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100' => $filter !== 'all',
                                ])
                            >
                                All
                            </a>
                            <a
                                href="{{ route('notifications.index', array_merge(['filter' => 'starred'], $preservedQuery)) }}"
                                @if ($filter === 'starred') aria-current="true" @endif
                                @class([
                                    'inline-flex items-center rounded-md px-3 py-1.5 text-sm font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500',
                                    'bg-white text-indigo-700 shadow-sm dark:bg-slate-900 dark:text-indigo-300' => $filter === 'starred',
                                    'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100' => $filter !== 'starred',
                                ])
                            >
                                Starred
                            </a>
                        </div>

                        <x-settings.filter-select name="status" label="Filter by read status" class="w-40">
                            <option value="" @selected($status === null)>All read statuses</option>
                            <option value="unread" @selected($status === 'unread')>Unread</option>
                            <option value="read" @selected($status === 'read')>Read</option>
                        </x-settings.filter-select>

                        <x-settings.filter-select name="delivery" label="Filter by delivery" class="w-44">
                            <option value="" @selected($delivery === null)>All entries</option>
                            <option value="received" @selected($delivery === 'received')>Received</option>
                            <option value="delivered" @selected($delivery === 'delivered')>Delivered</option>
                        </x-settings.filter-select>

                        <x-settings.filter-select name="type" label="Filter by notification type" class="w-48">
                            <option value="">All types</option>
                            @foreach ($typeOptions as $typeOption)
                                <option value="{{ $typeOption }}" @selected($type === $typeOption)>{{ $typeOption }}</option>
                            @endforeach
                        </x-settings.filter-select>

                        <div class="flex flex-wrap items-center gap-2 sm:ml-auto">
                            @if ($unreadCount > 0)
                                <button
                                    type="submit"
                                    form="notification-mark-all-form"
                                    title="Mark all read"
                                    aria-label="Mark all read"
                                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                    </svg>
                                    <span class="sr-only">Mark all read</span>
                                </button>
                            @endif

                            <a
                                href="{{ route('notifications.index', array_merge(['filter' => $filter], $preservedQuery)) }}"
                                title="Refresh notifications"
                                aria-label="Refresh notifications"
                                class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                                </svg>
                            </a>

                            <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-white">
                                Apply filters
                            </button>

                            @if ($hasFilters)
                                <a
                                    href="{{ route('notifications.index', ['filter' => $filter]) }}"
                                    class="inline-flex items-center justify-center rounded-lg px-3 py-2.5 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white"
                                >
                                    Clear
                                </a>
                            @endif
                        </div>
                    </div>

                    {{-- Row 3 - date and time range --}}
                    <div class="flex flex-wrap items-center gap-3">
                        <div class="relative">
                            <label for="notification-center-date-from" class="sr-only">From date and time</label>
                            <input
                                id="notification-center-date-from"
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
                            <label for="notification-center-date-to" class="sr-only">To date and time</label>
                            <input
                                id="notification-center-date-to"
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

        @if ($notifications->isEmpty())
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                @if ($filter === 'starred' && ! $hasFilters)
                    <x-empty-state heading="No starred notifications" description="Star notifications to find them here.">
                        <x-slot:icon>
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.385a.563.563 0 00-.182-.557l-4.204-3.602a.562.562 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" />
                            </svg>
                        </x-slot:icon>
                    </x-empty-state>
                @elseif ($filter === 'unread' || $hasFilters)
                    <x-empty-state heading="No matching notifications" :description="$hasFilters ? 'No notifications match your current search or date filters.' : 'You have no unread notifications.'">
                        <x-slot:icon>
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <circle cx="11" cy="11" r="7" />
                                <path stroke-linecap="round" d="m16 16 4 4" />
                            </svg>
                        </x-slot:icon>
                        @if ($hasFilters)
                            <x-slot:action>
                                <a href="{{ route('notifications.index', ['filter' => $filter]) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">
                                    Clear filters
                                </a>
                            </x-slot:action>
                        @endif
                    </x-empty-state>
                @else
                    <x-empty-state heading="No notifications yet" description="Notifications you receive and announcements you send will appear here.">
                        <x-slot:icon>
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75V8.25a6 6 0 00-12 0v1.5a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                            </svg>
                        </x-slot:icon>
                    </x-empty-state>
                @endif
            </div>
        @else
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                {{-- Results summary --}}
                <div class="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm font-medium text-slate-700 dark:text-slate-300">Notification history</p>

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                        <p class="text-xs text-slate-500 dark:text-slate-400" aria-live="polite">
                            Showing {{ $notifications->firstItem() ?? 0 }}&ndash;{{ $notifications->lastItem() ?? 0 }} of
                            <span class="font-medium tabular-nums text-slate-700 dark:text-slate-300">{{ $notifications->total() }}</span>
                            {{ Str::plural('notification', $notifications->total()) }}
                        </p>

                        <form method="GET" action="{{ route('notifications.index') }}" class="flex items-center gap-2">
                            @foreach (request()->except(['per_page', 'page']) as $name => $value)
                                @if (is_scalar($value))
                                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                                @endif
                            @endforeach
                            <label for="notification-per-page" class="text-xs font-medium text-slate-500 dark:text-slate-400">Rows per page</label>
                            <select
                                id="notification-per-page"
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
                        <caption class="sr-only">Notification history</caption>
                        <thead class="bg-slate-50/75 dark:bg-slate-950/60">
                            <tr class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                <th scope="col" class="px-5 py-3">Created time</th>
                                <th scope="col" class="px-5 py-3">Username</th>
                                <th scope="col" class="px-5 py-3">Type</th>
                                <th scope="col" class="px-5 py-3">Subject</th>
                                <th scope="col" class="px-5 py-3">Message</th>
                                <th scope="col" class="px-5 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($notifications as $notification)
                                @php
                                    $isDelivered = $notification->isSentBy($viewer);
                                @endphp
                                <tr @class([
                                    'transition-colors hover:bg-slate-50 dark:hover:bg-slate-800/50',
                                    'bg-indigo-50/40 dark:bg-indigo-500/5' => $notification->isUnread(),
                                ])>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-600 dark:text-slate-400">
                                        <time datetime="{{ $notification->created_at?->toIso8601String() }}">
                                            <x-local-time :at="$notification->created_at" fallback="-" />
                                        </time>
                                    </td>
                                    <td class="px-5 py-4 font-medium text-slate-900 dark:text-white">
                                        {{ $notification->sender?->name ?? 'System' }}
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="space-y-1">
                                            @if ($isDelivered)
                                                <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:border-emerald-900/70 dark:bg-emerald-500/10 dark:text-emerald-400">Delivered</span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700 dark:border-indigo-900/70 dark:bg-indigo-500/10 dark:text-indigo-300">Received</span>
                                            @endif
                                            @if ($notification->type)
                                                <span class="block font-mono text-[11px] text-slate-400 dark:text-slate-500">{{ $notification->type }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex items-start gap-2">
                                            <p @class([
                                                'font-medium text-slate-800 dark:text-slate-200',
                                                'font-semibold text-slate-900 dark:text-white' => $notification->isUnread(),
                                            ])>{{ $notification->title }}</p>
                                            @if ($notification->isUnread())
                                                <span class="mt-0.5 shrink-0 rounded-full bg-indigo-600 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white">New</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="max-w-xl px-5 py-4 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                        {{ $notification->body ?: '-' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        @include('notifications._inbox-actions', ['notification' => $notification])
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Mobile stacked cards --}}
            <div class="space-y-3 md:hidden">
                @foreach ($notifications as $notification)
                    @php
                        $isDelivered = $notification->isSentBy($viewer);
                    @endphp
                    <article @class([
                        'rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900',
                        'ring-1 ring-indigo-200 dark:ring-indigo-500/20' => $notification->isUnread(),
                    ])>
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p @class([
                                    'break-words text-base text-slate-900 dark:text-white',
                                    'font-semibold' => $notification->isUnread(),
                                    'font-medium' => ! $notification->isUnread(),
                                ])>{{ $notification->title }}</p>
                                <span class="mt-1 inline-flex items-center rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                                    <x-local-time :at="$notification->created_at" fallback="-" />
                                </span>
                            </div>
                            <div class="flex shrink-0 flex-col items-end gap-1">
                                @if ($notification->isUnread())
                                    <span class="rounded-full bg-indigo-600 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white">New</span>
                                @endif
                                @if ($isDelivered)
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:border-emerald-900/70 dark:bg-emerald-500/10 dark:text-emerald-400">Delivered</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700 dark:border-indigo-900/70 dark:bg-indigo-500/10 dark:text-indigo-300">Received</span>
                                @endif
                            </div>
                        </div>

                        <p class="mt-2 break-words text-sm text-slate-600 dark:text-slate-400">{{ $notification->body ?: '-' }}</p>

                        <dl class="mt-3 space-y-1.5 border-t border-slate-100 pt-3 text-sm dark:border-slate-800">
                            <div class="flex items-start justify-between gap-3">
                                <dt class="text-slate-500 dark:text-slate-400">Username</dt>
                                <dd class="text-right font-medium text-slate-700 dark:text-slate-300">{{ $notification->sender?->name ?? 'System' }}</dd>
                            </div>
                            @if ($notification->type)
                                <div class="flex items-start justify-between gap-3">
                                    <dt class="text-slate-500 dark:text-slate-400">Type</dt>
                                    <dd class="text-right font-mono text-xs text-slate-600 dark:text-slate-400">{{ $notification->type }}</dd>
                                </div>
                            @endif
                        </dl>

                        <div class="mt-4 border-t border-slate-100 pt-3 dark:border-slate-800">
                            @include('notifications._inbox-actions', ['notification' => $notification])
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($notifications->hasPages())
                <div class="rounded-xl border border-slate-200 bg-white px-5 py-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <x-pagination :paginator="$notifications" label="notifications" />
                </div>
            @endif
        @endif
    </div>

    <div
        id="inbox-notification-modal"
        class="fixed inset-0 z-[70] hidden"
        role="dialog"
        aria-modal="true"
        aria-labelledby="inbox-notification-modal-title"
    >
        <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" data-inbox-modal-close></div>

        <div class="absolute left-1/2 top-1/2 w-[min(34rem,calc(100vw-2rem))] -translate-x-1/2 -translate-y-1/2 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900">
            <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-4 dark:border-slate-700">
                <h2 id="inbox-notification-modal-title" data-inbox-modal-title class="min-w-0 break-words text-base font-semibold text-slate-900 dark:text-white"></h2>

                <button
                    type="button"
                    data-inbox-modal-close
                    aria-label="Close notification"
                    class="shrink-0 rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="max-h-[50vh] overflow-y-auto px-5 py-4">
                <p data-inbox-modal-body class="whitespace-pre-line break-words text-sm leading-relaxed text-slate-600 dark:text-slate-300"></p>
            </div>

            <div class="border-t border-slate-200 px-5 py-3 dark:border-slate-700">
                <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 text-xs text-slate-500 dark:text-slate-400">
                    <p>
                        Username:
                        <span data-inbox-modal-username class="font-medium text-slate-700 dark:text-slate-300"></span>
                    </p>
                    <p>
                        Date:
                        <time data-inbox-modal-created class="font-medium text-slate-700 dark:text-slate-300"></time>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <x-flatpickr />
@endsection
