@extends('layouts.app')

@section('title', 'Users')

@section('content')
    @php
        // Explicit guards: PHP treats the string '0' as falsy. Pagination
        // preserves filters via withQueryString().
        $hasFilters = ($search !== null && $search !== '')
            || $level !== null
            || $role !== null
            || ($sort !== null && $direction !== null);

        $tableColumns = ['name' => 'Name', 'email' => 'Email'];

        if ($emailVerificationEnabled) {
            $tableColumns['status'] = 'Status';
        }

        $tableColumns['levels'] = 'Levels';
        $tableColumns['role'] = 'Role';
        $tableColumns['actions'] = 'Actions';

        $visibleColumns = app(\App\Services\Theme\LayoutService::class)
            ->visibleColumns(auth()->user(), 'users', array_keys($tableColumns));
    @endphp

    <div class="mx-auto w-full max-w-7xl space-y-6">
        {{-- Page header --}}
        <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-1.5">
                <h1 id="users-heading" class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">Users</h1>
                <p class="text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                    Manage user accounts, their assigned levels, and role presets.
                </p>
            </div>

            <a
                href="{{ route('add.users') }}"
                class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Add user
            </a>
        </header>

        {{-- Search, filters, and sorting controls (GET) --}}
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 p-4 dark:border-slate-800">
                <form method="GET" action="{{ route('list.users') }}" role="search" class="space-y-3">
                    {{-- Row 1 - search --}}
                    <div class="relative">
                        <label for="user-search" class="sr-only">Search users by name or email</label>
                        <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path stroke-linecap="round" d="m16 16 4 4" />
                        </svg>
                        <input
                            id="user-search"
                            type="search"
                            name="search"
                            value="{{ $search }}"
                            maxlength="100"
                            autocomplete="off"
                            placeholder="Search by name or email..."
                            class="block w-full rounded-lg border border-slate-200 bg-white py-2.5 pr-3 pl-9 text-sm text-slate-900 placeholder:text-slate-400 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                        >
                    </div>

                    {{-- Row 2 - filters, sorting, actions --}}
                    <div class="flex flex-wrap items-center gap-3">
                        <x-settings.filter-select name="level" label="Filter by level" class="w-44">
                            <option value="">All levels</option>
                            @foreach ($levelOptions as $levelOption)
                                <option value="{{ $levelOption->user_level_id }}" @selected((string) $level === (string) $levelOption->user_level_id)>{{ $levelOption->level_name }}</option>
                            @endforeach
                        </x-settings.filter-select>

                        <x-settings.filter-select name="role" label="Filter by role" class="w-48">
                            <option value="">All roles</option>
                            @foreach ($roleOptions as $roleOption)
                                <option value="{{ $roleOption->role_id }}" @selected((string) $role === (string) $roleOption->role_id)>{{ $roleOption->role_name }}</option>
                            @endforeach
                        </x-settings.filter-select>

                        <x-settings.filter-select name="sort" label="Sort users by" class="w-48">
                            <option value="" @selected($sort === null)>Default order</option>
                            <option value="name" @selected($sort === 'name')>Sort: Name</option>
                            <option value="email" @selected($sort === 'email')>Sort: Email</option>
                            <option value="role" @selected($sort === 'role')>Sort: Role</option>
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
                                <a href="{{ route('list.users') }}" class="inline-flex items-center justify-center rounded-lg px-3 py-2.5 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white">
                                    Clear
                                </a>
                            @endif
                        </div>
                    </div>
                </form>
            </div>
        </div>

        @if ($users->isEmpty())
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                @if ($hasFilters)
                    <x-empty-state heading="No matching users" description="No users match the current search or filters. Try a different name, email, level, or role, or clear the filters to see everything.">
                        <x-slot:icon>
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <circle cx="11" cy="11" r="7" />
                                <path stroke-linecap="round" d="m16 16 4 4" />
                            </svg>
                        </x-slot:icon>
                        <x-slot:action>
                            <a href="{{ route('list.users') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">
                                Clear search
                            </a>
                        </x-slot:action>
                    </x-empty-state>
                @else
                    <x-empty-state heading="No users yet" description="Users will appear here once they are created.">
                        <x-slot:icon>
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z" />
                            </svg>
                        </x-slot:icon>
                    </x-empty-state>
                @endif
            </div>
        @else
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                {{-- Results summary --}}
                <div class="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm font-medium text-slate-700 dark:text-slate-300">User directory</p>

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                        <p class="text-xs text-slate-500 dark:text-slate-400" aria-live="polite">
                            Showing {{ $users->firstItem() ?? 0 }}&ndash;{{ $users->lastItem() ?? 0 }} of
                            <span class="font-medium tabular-nums text-slate-700 dark:text-slate-300">{{ $users->total() }}</span>
                            {{ Str::plural('user', $users->total()) }}
                        </p>

                        <x-table-preferences
                            table-key="users"
                            :columns="$tableColumns"
                            :per-page="$perPage"
                            :per-page-options="$perPageOptions"
                        />
                    </div>
                </div>

                {{-- Desktop table --}}
                <div class="hidden overflow-x-auto border-t border-slate-200 dark:border-slate-800 md:block">
                    <table class="min-w-full text-left text-sm">
                        <caption class="sr-only">Users you have access to</caption>
                        <thead class="bg-slate-50/75 dark:bg-slate-950/60">
                            <tr class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                @if (in_array('name', $visibleColumns, true))
                                    <th scope="col" class="px-5 py-3" @if ($sort === 'name' && $direction !== null) aria-sort="{{ $direction === 'asc' ? 'ascending' : 'descending' }}" @endif>Name</th>
                                @endif
                                @if (in_array('email', $visibleColumns, true))
                                    <th scope="col" class="px-5 py-3" @if ($sort === 'email' && $direction !== null) aria-sort="{{ $direction === 'asc' ? 'ascending' : 'descending' }}" @endif>Email</th>
                                @endif
                                @if ($emailVerificationEnabled && in_array('status', $visibleColumns, true))
                                    <th scope="col" class="px-5 py-3">Status</th>
                                @endif
                                @if (in_array('levels', $visibleColumns, true))
                                    <th scope="col" class="px-5 py-3">Levels</th>
                                @endif
                                @if (in_array('role', $visibleColumns, true))
                                    <th scope="col" class="px-5 py-3" @if ($sort === 'role' && $direction !== null) aria-sort="{{ $direction === 'asc' ? 'ascending' : 'descending' }}" @endif>Role</th>
                                @endif
                                @if (in_array('actions', $visibleColumns, true))
                                    <th scope="col" class="px-5 py-3 text-right">Actions</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($users as $user)
                                @php
                                    $displayName = $user->name ?: (strstr($user->email, '@', true) ?: $user->email);
                                    $latestInvitation = $user->invitations->first();
                                @endphp
                                <tr class="transition-colors hover:bg-slate-50 dark:hover:bg-slate-800/50">
                                    @if (in_array('name', $visibleColumns, true))
                                        <td class="px-5 py-4">
                                            <a
                                                href="{{ route('edit.users', $user) }}"
                                                class="rounded font-semibold text-slate-900 transition-colors hover:text-indigo-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-white dark:hover:text-indigo-400"
                                            >
                                                {{ $displayName }}
                                            </a>
                                            <span class="mt-1 block">
                                                <span class="inline-flex items-center rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                                                    #{{ $user->id }}
                                                </span>
                                            </span>
                                        </td>
                                    @endif
                                    @if (in_array('email', $visibleColumns, true))
                                        <td class="px-5 py-4 text-slate-600 dark:text-slate-400">{{ $user->email }}</td>
                                    @endif
                                    @if ($emailVerificationEnabled && in_array('status', $visibleColumns, true))
                                        <td class="px-5 py-4">
                                            <div class="flex flex-wrap gap-1.5">
                                                <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">{{ $user->account_status }}</span>
                                                @if ($latestInvitation !== null)
                                                    <span class="inline-flex items-center rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700 dark:border-indigo-900/70 dark:bg-indigo-500/10 dark:text-indigo-300">{{ $latestInvitation->state() }}</span>
                                                @endif
                                            </div>
                                        </td>
                                    @endif
                                    @if (in_array('levels', $visibleColumns, true))
                                        <td class="px-5 py-4">
                                            <div class="flex flex-wrap gap-1.5">
                                                @forelse ($user->levels as $level)
                                                    <x-user-level-badge :level="$level" />
                                                @empty
                                                    <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">None</span>
                                                @endforelse
                                            </div>
                                        </td>
                                    @endif
                                    @if (in_array('role', $visibleColumns, true))
                                        <td class="px-5 py-4">
                                            <x-user-role-badge :role="$user->roleAssignment?->role" />
                                        </td>
                                    @endif
                                    @if (in_array('actions', $visibleColumns, true))
                                        <td class="px-5 py-4">
                                            <div class="flex items-center justify-end gap-2">
                                                <a
                                                    href="{{ route('edit.UserAccess.php', $user) }}"
                                                    class="inline-flex min-h-9 items-center justify-center rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-sm font-semibold text-indigo-700 transition-colors hover:border-indigo-300 hover:bg-indigo-100 hover:text-indigo-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-indigo-900/70 dark:bg-indigo-500/10 dark:text-indigo-400 dark:hover:bg-indigo-500/20 dark:hover:text-indigo-300"
                                                    aria-label="Manage access for {{ $user->name }}"
                                                >
                                                    Access
                                                </a>

                                                <a
                                                    href="{{ route('edit.users', $user) }}"
                                                    class="inline-flex min-h-9 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-white"
                                                    aria-label="Edit {{ $user->name }}"
                                                >
                                                    Edit
                                                </a>

                                                <form
                                                    method="POST"
                                                    action="{{ route('delete.users', $user) }}"
                                                    onsubmit="return confirm('Delete this user?');"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button
                                                        type="submit"
                                                        class="inline-flex min-h-9 items-center justify-center rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-semibold text-rose-600 transition-colors hover:bg-rose-50 hover:text-rose-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 dark:border-rose-900/70 dark:bg-slate-900 dark:text-rose-400 dark:hover:bg-rose-500/10"
                                                        aria-label="Delete {{ $user->name }}"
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
                @foreach ($users as $user)
                    @php
                        $displayName = $user->name ?: (strstr($user->email, '@', true) ?: $user->email);
                        $latestInvitation = $user->invitations->first();
                    @endphp
                    <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <a
                                    href="{{ route('edit.users', $user) }}"
                                    class="block truncate text-base font-semibold text-slate-900 transition-colors hover:text-indigo-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-white dark:hover:text-indigo-400"
                                >
                                    {{ $displayName }}
                                </a>
                                <span class="mt-1 inline-flex items-center rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                                    #{{ $user->id }}
                                </span>
                            </div>
                            @if (in_array('role', $visibleColumns, true))
                                <x-user-role-badge :role="$user->roleAssignment?->role" />
                            @endif
                        </div>

                        @if (in_array('email', $visibleColumns, true))
                            <p class="mt-2 break-all text-sm text-slate-600 dark:text-slate-400">{{ $user->email }}</p>
                        @endif

                        @if (($emailVerificationEnabled && in_array('status', $visibleColumns, true)) || in_array('levels', $visibleColumns, true))
                            <dl class="mt-3 space-y-1.5 border-t border-slate-100 pt-3 text-sm dark:border-slate-800">
                                @if ($emailVerificationEnabled && in_array('status', $visibleColumns, true))
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="pt-1 text-slate-500 dark:text-slate-400">Status</dt>
                                        <dd>
                                            <div class="flex flex-wrap justify-end gap-1.5">
                                                <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">{{ $user->account_status }}</span>
                                                @if ($latestInvitation !== null)
                                                    <span class="inline-flex items-center rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700 dark:border-indigo-900/70 dark:bg-indigo-500/10 dark:text-indigo-300">{{ $latestInvitation->state() }}</span>
                                                @endif
                                            </div>
                                        </dd>
                                    </div>
                                @endif
                                @if (in_array('levels', $visibleColumns, true))
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="pt-1 text-slate-500 dark:text-slate-400">Levels</dt>
                                        <dd>
                                            <div class="flex flex-wrap justify-end gap-1.5">
                                                @forelse ($user->levels as $level)
                                                    <x-user-level-badge :level="$level" />
                                                @empty
                                                    <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">None</span>
                                                @endforelse
                                            </div>
                                        </dd>
                                    </div>
                                @endif
                            </dl>
                        @endif

                        @if (in_array('actions', $visibleColumns, true))
                            <div class="mt-4 flex items-center justify-between gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                                <a
                                    href="{{ route('edit.UserAccess.php', $user) }}"
                                    class="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-sm font-semibold text-indigo-700 transition-colors hover:border-indigo-300 hover:bg-indigo-100 hover:text-indigo-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-indigo-900/70 dark:bg-indigo-500/10 dark:text-indigo-400 dark:hover:bg-indigo-500/20 dark:hover:text-indigo-300"
                                >
                                    Access
                                </a>

                                <a
                                    href="{{ route('edit.users', $user) }}"
                                    class="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                                >
                                    Edit
                                </a>

                                <form
                                    method="POST"
                                    action="{{ route('delete.users', $user) }}"
                                    class="flex flex-1"
                                    onsubmit="return confirm('Delete this user?');"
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

            @if ($users->hasPages())
                <div class="rounded-xl border border-slate-200 bg-white px-5 py-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <x-pagination :paginator="$users" label="users" />
                </div>
            @endif
        @endif
    </div>
@endsection
