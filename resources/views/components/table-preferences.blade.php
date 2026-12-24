@props([
    'tableKey',
    'columns' => [],
    'perPage' => 20,
    'perPageOptions' => [20, 40, 60],
])

@php
    $user = auth()->user();
    $layoutService = app(\App\Services\Theme\LayoutService::class);
    $visibleColumns = $user ? $layoutService->visibleColumns($user, $tableKey, array_keys($columns)) : array_keys($columns);
@endphp

<div
    class="flex flex-wrap items-center gap-x-4 gap-y-2"
    data-table-preferences
    data-table-key="{{ $tableKey }}"
    data-save-url="{{ route('settings.preferences.update') }}"
>
    <form method="GET" action="{{ url()->current() }}" class="flex items-center gap-2" data-table-per-page-form>
        @foreach (request()->except(['per_page', 'page']) as $name => $value)
            @if (is_scalar($value))
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endif
        @endforeach
        <label for="per-page-{{ $tableKey }}" class="text-xs font-medium text-slate-500 dark:text-slate-400">Rows per page</label>
        <select
            id="per-page-{{ $tableKey }}"
            name="per_page"
            data-table-per-page
            class="cursor-pointer rounded-lg border border-slate-200 bg-white py-1.5 pr-7 pl-2.5 text-xs font-medium text-slate-700 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200"
        >
            @foreach ($perPageOptions as $option)
                <option value="{{ $option }}" @selected((int) $perPage === (int) $option)>{{ $option }}</option>
            @endforeach
        </select>
    </form>

    @if ($columns !== [])
        <details class="relative">
            <summary class="cursor-pointer rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800">
                Visible columns
            </summary>
            <fieldset class="absolute right-0 z-30 mt-1 w-52 rounded-xl border border-slate-200 bg-white p-3 shadow-lg dark:border-slate-700 dark:bg-slate-900">
                <legend class="sr-only">Visible columns</legend>
                <div class="space-y-1.5">
                    @foreach ($columns as $columnKey => $columnLabel)
                        <label class="flex cursor-pointer items-center gap-2 text-xs text-slate-700 dark:text-slate-300">
                            <input
                                type="checkbox"
                                value="{{ $columnKey }}"
                                data-table-column
                                @checked(in_array($columnKey, $visibleColumns, true))
                                class="h-3.5 w-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-950"
                            >
                            {{ $columnLabel }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
        </details>
    @endif
</div>
