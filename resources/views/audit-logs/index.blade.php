@extends('layouts.app')

@section('title', 'Audit Logs')

@section('content')
    @php
        // Explicit guards: PHP treats the string '0' as falsy. Pagination
        // preserves filters via withQueryString().
        $hasFilters = ($search !== null && $search !== '')
            || $actor !== null
            || $action !== null
            || $dateFrom !== null
            || $dateTo !== null
            || ($sort !== null && $direction !== null)
            || $perPage !== 20;
    @endphp

    <div class="mx-auto w-full max-w-7xl space-y-6">
        {{-- Page header --}}
        <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-1.5">
                <h1 id="audit-logs-heading" class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">Audit Logs</h1>
                <p class="text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                    A chronological record of access and permission changes.
                </p>
            </div>
        </header>

        {{-- Search, filters, and sorting controls (GET) --}}
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 p-4 dark:border-slate-800">
                <form method="GET" action="{{ route('list.AuditLogs.php') }}" role="search" class="space-y-3">
                    {{-- Row 1 - search --}}
                    <div class="relative">
                        <label for="audit-log-search" class="sr-only">Search audit logs by actor, action, or description</label>
                        <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path stroke-linecap="round" d="m16 16 4 4" />
                        </svg>
                        <input
                            id="audit-log-search"
                            type="search"
                            name="search"
                            value="{{ $search }}"
                            maxlength="100"
                            autocomplete="off"
                            placeholder="Search by actor, action, or description..."
                            class="block w-full rounded-lg border border-slate-200 bg-white py-2.5 pr-3 pl-9 text-sm text-slate-900 placeholder:text-slate-400 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                        >
                    </div>

                    {{-- Row 2 - filters, sorting, actions --}}
                    <div class="flex flex-wrap items-center gap-3">
                        <x-settings.filter-select name="actor" label="Filter by actor" class="w-44">
                            <option value="">All actors</option>
                            @foreach ($actorOptions as $actorOption)
                                <option value="{{ $actorOption->id }}" @selected((string) $actor === (string) $actorOption->id)>{{ $actorOption->name }}</option>
                            @endforeach
                        </x-settings.filter-select>

                        <x-settings.filter-select name="action" label="Filter by action" class="w-48">
                            <option value="">All actions</option>
                            @foreach ($actionOptions as $actionOption)
                                <option value="{{ $actionOption }}" @selected($action === $actionOption)>{{ $actionOption }}</option>
                            @endforeach
                        </x-settings.filter-select>

                        <x-settings.filter-select name="sort" label="Sort audit logs by" class="w-48">
                            <option value="" @selected($sort === null)>Default order</option>
                            <option value="created_at" @selected($sort === 'created_at')>Sort: When</option>
                            <option value="actor" @selected($sort === 'actor')>Sort: Actor</option>
                            <option value="action" @selected($sort === 'action')>Sort: Action</option>
                        </x-settings.filter-select>

                        <x-settings.filter-select name="direction" label="Sort direction" class="w-32">
                            <option value="asc" @selected($direction !== 'desc')>Ascending</option>
                            <option value="desc" @selected($direction === 'desc')>Descending</option>
                        </x-settings.filter-select>

                        <input type="hidden" name="per_page" value="{{ $perPage }}">

                        <div class="flex items-center gap-2 sm:ml-auto">
                            <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-white">
                                Apply filters
                            </button>

                            @if ($hasFilters)
                                <a href="{{ route('list.AuditLogs.php') }}" class="inline-flex items-center justify-center rounded-lg px-3 py-2.5 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white">
                                    Clear
                                </a>
                            @endif
                        </div>
                    </div>

                    {{-- Row 3 - date and time range --}}
                    <div class="flex flex-wrap items-center gap-3">
                        <div class="relative">
                            <label for="audit-date-from" class="sr-only">From date and time</label>
                            <input
                                id="audit-date-from"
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
                            <label for="audit-date-to" class="sr-only">To date and time</label>
                            <input
                                id="audit-date-to"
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

        @if ($logs->isEmpty())
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                @if ($hasFilters)
                    <x-empty-state heading="No matching audit logs" description="No audit logs match the current search or filters. Try a different actor, action, description, or clear the filters to see everything.">
                        <x-slot:icon>
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <circle cx="11" cy="11" r="7" />
                                <path stroke-linecap="round" d="m16 16 4 4" />
                            </svg>
                        </x-slot:icon>
                        <x-slot:action>
                            <a href="{{ route('list.AuditLogs.php') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">
                                Clear filters
                            </a>
                        </x-slot:action>
                    </x-empty-state>
                @else
                    <x-empty-state heading="No audit logs recorded yet." description="Audit events will appear here as access and permission changes occur.">
                        <x-slot:icon>
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </x-slot:icon>
                    </x-empty-state>
                @endif
            </div>
        @else
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                {{-- Results summary --}}
                <div class="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm font-medium text-slate-700 dark:text-slate-300">Audit logs</p>

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                        <p class="text-xs text-slate-500 dark:text-slate-400" aria-live="polite">
                            Showing {{ $logs->firstItem() ?? 0 }}&ndash;{{ $logs->lastItem() ?? 0 }} of
                            <span class="font-medium tabular-nums text-slate-700 dark:text-slate-300">{{ $logs->total() }}</span>
                            {{ Str::plural('log', $logs->total()) }}
                        </p>

                        <form method="GET" action="{{ route('list.AuditLogs.php') }}" class="flex items-center gap-2">
                            @foreach (request()->except(['per_page', 'page']) as $name => $value)
                                @if (is_scalar($value))
                                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                                @endif
                            @endforeach
                            <label for="audit-per-page" class="text-xs font-medium text-slate-500 dark:text-slate-400">Rows per page</label>
                            <select
                                id="audit-per-page"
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
                        <caption class="sr-only">Audit logs</caption>
                        <thead class="bg-slate-50/75 dark:bg-slate-950/60">
                            <tr class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                <th scope="col" class="px-5 py-3" @if ($sort === 'created_at' && $direction !== null) aria-sort="{{ $direction === 'asc' ? 'ascending' : 'descending' }}" @endif>When (Asia/Manila)</th>
                                <th scope="col" class="px-5 py-3" @if ($sort === 'actor' && $direction !== null) aria-sort="{{ $direction === 'asc' ? 'ascending' : 'descending' }}" @endif>Actor</th>
                                <th scope="col" class="px-5 py-3" @if ($sort === 'action' && $direction !== null) aria-sort="{{ $direction === 'asc' ? 'ascending' : 'descending' }}" @endif>Action</th>
                                <th scope="col" class="px-5 py-3">Description</th>
                                <th scope="col" class="px-5 py-3">Subject</th>
                                <th scope="col" class="px-5 py-3">Changes</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($logs as $log)
                                <tr class="align-top transition-colors hover:bg-slate-50 dark:hover:bg-slate-800/50">
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-600 dark:text-slate-400">{{ $log->created_at?->copy()->timezone('Asia/Manila')->format('Y-m-d h:i A') ?? '&mdash;' }}</td>
                                    <td class="px-5 py-4 font-medium text-slate-900 dark:text-white">{{ $log->actor?->name ?? 'System' }}</td>
                                    <td class="px-5 py-4">
                                        <span class="inline-flex rounded-full border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700 dark:border-indigo-500/30 dark:bg-indigo-500/10 dark:text-indigo-300">{{ $log->action }}</span>
                                    </td>
                                    <td class="px-5 py-4 text-slate-600 dark:text-slate-400">{{ $log->description ?: '—' }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-600 dark:text-slate-400">
                                        @if ($log->subject_type && $log->subject_id)
                                            {{ class_basename($log->subject_type) }} #{{ $log->subject_id }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        @if ($log->old_values !== null || $log->new_values !== null)
                                            <details>
                                                <summary class="cursor-pointer text-xs font-medium text-indigo-600 hover:text-indigo-800 dark:text-indigo-400 dark:hover:text-indigo-300">View changes</summary>
                                                <pre class="mt-2 max-w-sm overflow-x-auto rounded-md bg-slate-50 p-2 font-mono text-xs text-slate-700 dark:bg-slate-950/60 dark:text-slate-300">{{ json_encode(['old' => $log->old_values, 'new' => $log->new_values], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                            </details>
                                        @else
                                            <span class="text-slate-400 dark:text-slate-500">—</span>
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
                @foreach ($logs as $log)
                    <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="break-words text-base font-semibold text-slate-900 dark:text-white">{{ $log->action }}</p>
                                <span class="mt-1 inline-flex items-center rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                                    {{ $log->created_at?->copy()->timezone('Asia/Manila')->format('Y-m-d h:i A') ?? '—' }}
                                </span>
                            </div>
                            <span class="shrink-0 text-right text-sm font-medium text-slate-800 dark:text-slate-200">{{ $log->actor?->name ?? 'System' }}</span>
                        </div>

                        <p class="mt-2 break-words text-sm text-slate-600 dark:text-slate-400">{{ $log->description ?: '—' }}</p>

                        <dl class="mt-3 space-y-1.5 border-t border-slate-100 pt-3 text-sm dark:border-slate-800">
                            <div class="flex items-start justify-between gap-3">
                                <dt class="text-slate-500 dark:text-slate-400">Subject</dt>
                                <dd class="text-right text-slate-600 dark:text-slate-400">
                                    @if ($log->subject_type && $log->subject_id)
                                        {{ class_basename($log->subject_type) }} #{{ $log->subject_id }}
                                    @else
                                        —
                                    @endif
                                </dd>
                            </div>
                            <div class="flex items-start justify-between gap-3">
                                <dt class="text-slate-500 dark:text-slate-400">Changes</dt>
                                <dd class="min-w-0 text-right">
                                    @if ($log->old_values !== null || $log->new_values !== null)
                                        <details class="text-left">
                                            <summary class="cursor-pointer text-xs font-medium text-indigo-600 hover:text-indigo-800 dark:text-indigo-400 dark:hover:text-indigo-300">View changes</summary>
                                            <pre class="mt-2 max-w-full overflow-x-auto rounded-md bg-slate-50 p-2 font-mono text-xs text-slate-700 dark:bg-slate-950/60 dark:text-slate-300">{{ json_encode(['old' => $log->old_values, 'new' => $log->new_values], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                        </details>
                                    @else
                                        <span class="text-slate-400 dark:text-slate-500">—</span>
                                    @endif
                                </dd>
                            </div>
                        </dl>
                    </article>
                @endforeach
            </div>

            @if ($logs->hasPages())
                <div class="rounded-xl border border-slate-200 bg-white px-5 py-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <x-pagination :paginator="$logs" label="audit logs" />
                </div>
            @endif
        @endif
    </div>

    <x-flatpickr />
@endsection
