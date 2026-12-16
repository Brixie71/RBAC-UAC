{{-- Left-hand user selection tree shared by the User Access index and edit screens. --}}
@php
    $selectedUserId = $selectedUserId ?? null;
@endphp

<section class="flex flex-col rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
    <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-4 dark:border-slate-800">
        <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">User Selection</h2>

        @if ($canAddUsers)
            <a
                href="{{ route('add.users') }}"
                class="inline-flex items-center gap-1.5 rounded-full bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:bg-indigo-500 dark:hover:bg-indigo-400"
            >
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Add New User
            </a>
        @endif
    </div>

    <div class="flex flex-1 flex-col gap-3 p-4">
        <div class="flex items-center gap-2">
            <div class="relative min-w-0 flex-1">
                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400 dark:text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                </svg>
                <input
                    id="user-search"
                    type="search"
                    placeholder="Search users..."
                    autocomplete="off"
                    class="block w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100 dark:placeholder:text-slate-500"
                >
            </div>

            <button
                type="button"
                id="expand-all-users"
                title="Expand All Users"
                aria-label="Expand all users"
                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-300 text-slate-500 transition-colors hover:bg-slate-50 hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15" />
                </svg>
            </button>

            <button
                type="button"
                id="collapse-all-users"
                title="Collapse All Users"
                aria-label="Collapse all users"
                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-300 text-slate-500 transition-colors hover:bg-slate-50 hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 9V4.5M9 9H4.5M9 9L3.75 3.75M9 15v4.5M9 15H4.5M9 15l-5.25 5.25M15 9h4.5M15 9V4.5M15 9l5.25-5.25M15 15h4.5M15 15v4.5m0-4.5l5.25 5.25" />
                </svg>
            </button>

            <button
                type="button"
                id="refresh-users"
                title="Refresh User List"
                aria-label="Refresh user list"
                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-300 text-slate-500 transition-colors hover:bg-slate-50 hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                </svg>
            </button>
        </div>

        <div class="user-tree-container max-h-[32rem] min-h-[16rem] overflow-y-auto rounded-lg border border-slate-200 bg-white p-2 dark:border-slate-800 dark:bg-slate-900">
            @if ($users->isEmpty())
                <p class="px-3 py-6 text-center text-sm text-slate-500 dark:text-slate-400">No users found.</p>
            @else
                <details id="user-group" data-collapsible open>
                    <summary class="flex cursor-pointer list-none items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 transition-colors hover:bg-slate-100 [&::-webkit-details-marker]:hidden dark:border-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700">
                        <svg data-chevron class="h-3.5 w-3.5 shrink-0 text-slate-400 transition-transform dark:text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                        </svg>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-slate-800 dark:text-slate-200">All Users</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $users->count() }} {{ $users->count() === 1 ? 'user' : 'users' }}</p>
                        </div>
                    </summary>

                    <div class="mt-2 overflow-hidden rounded-lg border border-slate-200 dark:border-slate-800">
                        @foreach ($users as $listedUser)
                            @php
                                $isSelected = $selectedUserId !== null && (int) $selectedUserId === (int) $listedUser->id;
                            @endphp

                            <a
                                href="{{ route('edit.UserAccess.php', $listedUser) }}"
                                data-user-item
                                @if ($isSelected) aria-current="page" @endif
                                @class([
                                    'flex items-center gap-2.5 border-b border-slate-100 px-3 py-2.5 transition-colors last:border-b-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-indigo-500 dark:border-slate-800',
                                    'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300' => $isSelected,
                                    'text-slate-700 hover:bg-slate-50 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-slate-100' => ! $isSelected,
                                ])
                            >
                                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-emerald-500" title="Active"></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-medium">{{ $listedUser->name }}</span>
                                    <span @class([
                                        'block truncate text-xs',
                                        'text-indigo-600 dark:text-indigo-400' => $isSelected,
                                        'text-slate-500 dark:text-slate-400' => ! $isSelected,
                                    ])>{{ $listedUser->email }}</span>
                                </span>
                            </a>
                        @endforeach
                    </div>

                    <p id="no-user-matches" class="hidden px-3 py-6 text-center text-sm text-slate-500 dark:text-slate-400">No users match your search.</p>
                </details>
            @endif
        </div>
    </div>
</section>

@push('scripts')
    <script>
        (function () {
            var search = document.getElementById('user-search');
            var details = document.getElementById('user-group');
            var items = Array.prototype.slice.call(document.querySelectorAll('[data-user-item]'));
            var empty = document.getElementById('no-user-matches');
            var expandButton = document.getElementById('expand-all-users');
            var collapseButton = document.getElementById('collapse-all-users');
            var refreshButton = document.getElementById('refresh-users');
            var chevron = details ? details.querySelector('[data-chevron]') : null;

            function syncChevron() {
                if (details && chevron) {
                    chevron.classList.toggle('rotate-90', details.open);
                }
            }

            if (details) {
                details.addEventListener('toggle', syncChevron);
                syncChevron();
            }

            if (expandButton && details) {
                expandButton.addEventListener('click', function () {
                    details.open = true;
                    syncChevron();
                });
            }

            if (collapseButton && details) {
                collapseButton.addEventListener('click', function () {
                    details.open = false;
                    syncChevron();
                });
            }

            if (refreshButton) {
                refreshButton.addEventListener('click', function () {
                    window.location.reload();
                });
            }

            if (search) {
                search.addEventListener('input', function () {
                    var term = search.value.trim().toLowerCase();
                    var visible = 0;

                    if (details && term !== '') {
                        details.open = true;
                    }

                    items.forEach(function (item) {
                        var matches = term === '' || item.textContent.toLowerCase().indexOf(term) !== -1;
                        item.classList.toggle('hidden', !matches);
                        if (matches) {
                            visible++;
                        }
                    });

                    if (empty) {
                        empty.classList.toggle('hidden', visible !== 0 || items.length === 0);
                    }

                    syncChevron();
                });
            }
        })();
    </script>
@endpush
