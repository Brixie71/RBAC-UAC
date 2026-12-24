@extends('layouts.app')

@section('title', 'Role Access')

@section('content')
    @php
        $hasFilters = $search !== '';

        $tableColumns = [
            'role' => 'Role',
            'description' => 'Description',
            'levels' => 'Levels',
            'users' => 'Users',
            'actions' => 'Actions',
        ];

        $visibleColumns = app(\App\Services\Theme\LayoutService::class)
            ->visibleColumns(auth()->user(), 'roles', array_keys($tableColumns));
    @endphp

    <div class="mx-auto w-full max-w-7xl space-y-6">
        {{-- Page header --}}
        <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-1.5">
                <h1 id="roles-heading" class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">Role Access</h1>
                <p class="text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                    A role is a live preset: editing its levels propagates to every user assigned to it.
                </p>
            </div>

            <a
                href="{{ route('add.RoleAccess.php') }}"
                class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Add role
            </a>
        </header>

        {{-- Search and filter controls (GET) --}}
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 p-4 dark:border-slate-800">
                <form method="GET" action="{{ route('list.RoleAccess.php') }}" role="search" class="space-y-3">
                    <div class="relative">
                        <label for="role-search" class="sr-only">Search roles by name or description</label>
                        <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path stroke-linecap="round" d="m16 16 4 4" />
                        </svg>
                        <input
                            id="role-search"
                            type="search"
                            name="search"
                            value="{{ $search }}"
                            maxlength="100"
                            autocomplete="off"
                            placeholder="Search by role name or description..."
                            class="block w-full rounded-lg border border-slate-200 bg-white py-2.5 pr-3 pl-9 text-sm text-slate-900 placeholder:text-slate-400 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                        >
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <input type="hidden" name="per_page" value="{{ $perPage }}">

                        <div class="flex items-center gap-2 sm:ml-auto">
                            <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-white">
                                Apply filters
                            </button>

                            @if ($hasFilters)
                                <a href="{{ route('list.RoleAccess.php') }}" class="inline-flex items-center justify-center rounded-lg px-3 py-2.5 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white">
                                    Clear
                                </a>
                            @endif
                        </div>
                    </div>
                </form>
            </div>
        </div>

        @if ($roles->isEmpty())
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                @if ($hasFilters)
                    <x-empty-state heading="No matching roles" description="No roles match the current search. Try a different name or description, or clear the search to see everything.">
                        <x-slot:icon>
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <circle cx="11" cy="11" r="7" />
                                <path stroke-linecap="round" d="m16 16 4 4" />
                            </svg>
                        </x-slot:icon>
                        <x-slot:action>
                            <a href="{{ route('list.RoleAccess.php') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">
                                Clear search
                            </a>
                        </x-slot:action>
                    </x-empty-state>
                @else
                    <x-empty-state heading="No roles yet" description="Roles will appear here once they are created.">
                        <x-slot:icon>
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                            </svg>
                        </x-slot:icon>
                        <x-slot:action>
                            <a href="{{ route('add.RoleAccess.php') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:focus-visible:ring-offset-slate-950">
                                Add role
                            </a>
                        </x-slot:action>
                    </x-empty-state>
                @endif
            </div>
        @else
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                {{-- Results summary --}}
                <div class="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm font-medium text-slate-700 dark:text-slate-300">Role directory</p>

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                        <p class="text-xs text-slate-500 dark:text-slate-400" aria-live="polite">
                            Showing {{ $roles->firstItem() ?? 0 }}&ndash;{{ $roles->lastItem() ?? 0 }} of
                            <span class="font-medium tabular-nums text-slate-700 dark:text-slate-300">{{ $roles->total() }}</span>
                            {{ Str::plural('role', $roles->total()) }}
                        </p>

                        <x-table-preferences
                            table-key="roles"
                            :columns="$tableColumns"
                            :per-page="$perPage"
                            :per-page-options="$perPageOptions"
                        />
                    </div>
                </div>

                {{-- Desktop table --}}
                <div class="hidden overflow-x-auto border-t border-slate-200 dark:border-slate-800 md:block">
                    <table class="min-w-full text-left text-sm">
                        <caption class="sr-only">Role access presets</caption>
                        <thead class="bg-slate-50/75 dark:bg-slate-950/60">
                            <tr class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                @if (in_array('role', $visibleColumns, true))
                                    <th scope="col" class="px-5 py-3">Role</th>
                                @endif
                                @if (in_array('description', $visibleColumns, true))
                                    <th scope="col" class="px-5 py-3">Description</th>
                                @endif
                                @if (in_array('levels', $visibleColumns, true))
                                    <th scope="col" class="px-5 py-3">Levels</th>
                                @endif
                                @if (in_array('users', $visibleColumns, true))
                                    <th scope="col" class="px-5 py-3">Users</th>
                                @endif
                                @if (in_array('actions', $visibleColumns, true))
                                    <th scope="col" class="px-5 py-3 text-right">Actions</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($roles as $role)
                                <tr class="transition-colors hover:bg-slate-50 dark:hover:bg-slate-800/50">
                                    @if (in_array('role', $visibleColumns, true))
                                        <td class="px-5 py-4">
                                            <a
                                                href="{{ route('edit.RoleAccess.php', $role) }}"
                                                class="rounded font-semibold text-slate-900 transition-colors hover:text-indigo-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-white dark:hover:text-indigo-400"
                                            >
                                                {{ $role->role_name }}
                                            </a>
                                            <span class="mt-1 block">
                                                <span class="inline-flex items-center rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                                                    #{{ $role->role_id }}
                                                </span>
                                            </span>
                                        </td>
                                    @endif
                                    @if (in_array('description', $visibleColumns, true))
                                        <td class="px-5 py-4 text-slate-600 dark:text-slate-400">{{ $role->role_description ?: '—' }}</td>
                                    @endif
                                    @if (in_array('levels', $visibleColumns, true))
                                        <td class="px-5 py-4">
                                            <div class="flex flex-wrap gap-1.5">
                                                @forelse ($role->levels as $level)
                                                    <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">{{ $level->level_name }}</span>
                                                @empty
                                                    <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">None</span>
                                                @endforelse
                                            </div>
                                        </td>
                                    @endif
                                    @if (in_array('users', $visibleColumns, true))
                                        <td class="px-5 py-4 text-slate-600 dark:text-slate-400">{{ $role->assignments_count }}</td>
                                    @endif
                                    @if (in_array('actions', $visibleColumns, true))
                                        <td class="px-5 py-4">
                                            <div class="flex items-center justify-end gap-2">
                                                <a
                                                    href="{{ route('edit.RoleAccess.php', $role) }}"
                                                    class="inline-flex min-h-9 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-white"
                                                    aria-label="Edit {{ $role->role_name }}"
                                                >
                                                    Edit
                                                </a>

                                                <form
                                                    method="POST"
                                                    action="{{ route('delete.RoleAccess.php', $role) }}"
                                                    onsubmit="return confirm('Delete this role? Users keep their current levels, but the role assignment is removed.');"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button
                                                        type="submit"
                                                        class="inline-flex min-h-9 items-center justify-center rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-semibold text-rose-600 transition-colors hover:bg-rose-50 hover:text-rose-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 dark:border-rose-900/70 dark:bg-slate-900 dark:text-rose-400 dark:hover:bg-rose-500/10"
                                                        aria-label="Delete {{ $role->role_name }}"
                                                    >
                                                        Delete
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Mobile stacked cards --}}
            <div class="space-y-3 md:hidden">
                @foreach ($roles as $role)
                    <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <a
                                    href="{{ route('edit.RoleAccess.php', $role) }}"
                                    class="block truncate text-base font-semibold text-slate-900 transition-colors hover:text-indigo-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-white dark:hover:text-indigo-400"
                                >
                                    {{ $role->role_name }}
                                </a>
                                <span class="mt-1 inline-flex items-center rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                                    #{{ $role->role_id }}
                                </span>
                            </div>
                        </div>

                        @if (in_array('description', $visibleColumns, true))
                            <p class="mt-2 break-words text-sm text-slate-600 dark:text-slate-400">{{ $role->role_description ?: '—' }}</p>
                        @endif

                        @if (in_array('levels', $visibleColumns, true) || in_array('users', $visibleColumns, true))
                            <dl class="mt-3 space-y-1.5 border-t border-slate-100 pt-3 text-sm dark:border-slate-800">
                                @if (in_array('levels', $visibleColumns, true))
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="pt-1 text-slate-500 dark:text-slate-400">Levels</dt>
                                        <dd>
                                            <div class="flex flex-wrap justify-end gap-1.5">
                                                @forelse ($role->levels as $level)
                                                    <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">{{ $level->level_name }}</span>
                                                @empty
                                                    <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">None</span>
                                                @endforelse
                                            </div>
                                        </dd>
                                    </div>
                                @endif
                                @if (in_array('users', $visibleColumns, true))
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="text-slate-500 dark:text-slate-400">Users</dt>
                                        <dd class="font-medium text-slate-700 dark:text-slate-300">{{ $role->assignments_count }}</dd>
                                    </div>
                                @endif
                            </dl>
                        @endif

                        @if (in_array('actions', $visibleColumns, true))
                            <div class="mt-4 flex items-center justify-between gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                                <a
                                    href="{{ route('edit.RoleAccess.php', $role) }}"
                                    class="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                                >
                                    Edit
                                </a>

                                <form
                                    method="POST"
                                    action="{{ route('delete.RoleAccess.php', $role) }}"
                                    class="flex flex-1"
                                    onsubmit="return confirm('Delete this role? Users keep their current levels, but the role assignment is removed.');"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="inline-flex min-h-11 w-full items-center justify-center rounded-lg border border-rose-200 bg-white px-3 py-2 text-sm font-semibold text-rose-600 shadow-sm transition-colors hover:bg-rose-50 hover:text-rose-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 dark:border-rose-900/70 dark:bg-slate-900 dark:text-rose-400 dark:hover:bg-rose-500/10"
                                    >
                                        Delete
                                    </button>
                                </form>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>

            @if ($roles->hasPages())
                <div class="rounded-xl border border-slate-200 bg-white px-5 py-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <x-pagination :paginator="$roles" label="roles" />
                </div>
            @endif
        @endif
    </div>
@endsection
