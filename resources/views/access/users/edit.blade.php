@extends('layouts.app')

@section('title', 'User Access: '.$user->name)

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-slate-900 dark:text-slate-100">User Access: {{ $user->name }}</h1>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Choose a role preset or hand-tick levels, then save your changes.</p>
    </div>

    <div class="grid items-start gap-6 xl:grid-cols-3">
        <div class="xl:col-span-1">
            @include('access.users._user-tree', [
                'users' => $users,
                'canAddUsers' => $canAddUsers,
                'selectedUserId' => $user->id,
            ])
        </div>

        <div class="xl:col-span-2">
            <section class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                    <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">System Access Matrix</h2>

                    <div class="flex flex-wrap items-center gap-2">
                        @if ($actorIsAdmin)
                            <button
                                type="button"
                                id="set-admin-btn"
                                title="Grant or revoke system-wide Administrator access for this user"
                                @class([
                                    'inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500',
                                    'border-red-200 bg-red-50 text-red-700 hover:bg-red-100 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300 dark:hover:bg-red-500/20' => $isAdministrator,
                                    'border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300 dark:hover:bg-amber-500/20' => ! $isAdministrator,
                                ])
                            >
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                                </svg>
                                <span id="set-admin-label">{{ $isAdministrator ? 'Remove Administrator' : 'Set as Administrator' }}</span>
                            </button>
                        @endif

                        <button
                            type="button"
                            id="remove-all-access-btn"
                            title="Clear all permissions for this user"
                            class="inline-flex items-center gap-1.5 rounded-full border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 transition-colors hover:bg-red-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300 dark:hover:bg-red-500/20"
                        >
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                            </svg>
                            Remove All Access
                        </button>

                        <button
                            type="button"
                            id="access-save-btn"
                            title="Save the current permission selections to the database"
                            class="inline-flex items-center gap-1.5 rounded-full bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:bg-emerald-500 dark:hover:bg-emerald-400"
                        >
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.75H6A2.25 2.25 0 003.75 6v12A2.25 2.25 0 006 20.25h12A2.25 2.25 0 0020.25 18V7.5l-3.75-3.75zM7.5 3.75v5.25h7.5V3.75M7.5 20.25v-5.25h9v5.25" />
                            </svg>
                            Save Changes
                        </button>
                    </div>
                </div>

                <div class="p-5">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm text-indigo-900 dark:border-indigo-500/30 dark:bg-indigo-500/10 dark:text-indigo-200">
                        <div class="flex flex-wrap items-center gap-2">
                            <span><strong class="font-semibold">Selected User:</strong> {{ $user->name }}</span>
                            <span class="text-indigo-700/70 dark:text-indigo-300/80">({{ $user->email }})</span>
                            <span
                                id="admin-badge"
                                @class([
                                    'inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800 dark:bg-amber-500/15 dark:text-amber-300',
                                    'hidden' => ! $isAdministrator,
                                ])
                            >ADMINISTRATOR</span>
                        </div>

                        <a href="{{ route('edit.users', $user) }}" class="text-xs font-medium text-indigo-700 underline-offset-2 hover:text-indigo-900 hover:underline dark:text-indigo-300 dark:hover:text-indigo-200">Edit account details</a>
                    </div>

                    @if ($errors->any())
                        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300" role="alert">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <div class="border-b border-slate-200 dark:border-slate-800">
                        <nav class="-mb-px flex gap-6" aria-label="Access configuration tabs">
                            <button
                                type="button"
                                data-access-tab="presets"
                                aria-selected="true"
                                class="inline-flex items-center gap-2 border-b-2 border-indigo-600 px-1 py-3 text-sm font-medium text-indigo-700 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-indigo-400"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                                </svg>
                                Role Presets
                            </button>

                            <button
                                type="button"
                                data-access-tab="custom"
                                aria-selected="false"
                                class="inline-flex items-center gap-2 border-b-2 border-transparent px-1 py-3 text-sm font-medium text-slate-500 transition-colors hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-slate-400 dark:hover:text-slate-200"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
                                </svg>
                                Custom Permission
                            </button>
                        </nav>
                    </div>

                    <div class="mt-4">
                        <div data-access-pane="presets">
                            <form id="role-preset-form" method="POST" action="{{ route('apply.UserAccess.php', $user) }}">
                                @csrf

                                @if ($roles->isEmpty())
                                    <p class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-6 text-center text-sm text-slate-500 dark:border-slate-800 dark:bg-slate-950/40 dark:text-slate-400">
                                        No role presets defined. Use the
                                        <a href="{{ route('list.RoleAccess.php') }}" class="font-medium text-indigo-600 hover:text-indigo-800 dark:text-indigo-400 dark:hover:text-indigo-300">Role Access</a>
                                        page to create them.
                                    </p>
                                @else
                                    <p class="mb-3 text-xs text-slate-500 dark:text-slate-400">Select a role preset and save to apply it to this user.</p>

                                    <div class="space-y-2">
                                        @foreach ($roles as $role)
                                            @php
                                                $isSelectedRole = (int) $user->roleAssignment?->role_id === (int) $role->role_id;
                                            @endphp

                                            <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200 bg-white px-4 py-3 transition-colors hover:border-indigo-300 hover:bg-slate-50 has-[:checked]:border-indigo-400 has-[:checked]:bg-indigo-50 dark:border-slate-700 dark:bg-slate-900 dark:hover:border-indigo-400 dark:hover:bg-slate-800 dark:has-[:checked]:border-indigo-400 dark:has-[:checked]:bg-indigo-500/10">
                                                <input
                                                    type="radio"
                                                    name="role_id"
                                                    value="{{ $role->role_id }}"
                                                    @checked($isSelectedRole)
                                                    class="mt-0.5 h-4 w-4 shrink-0 border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-900"
                                                >
                                                <span class="min-w-0 flex-1">
                                                    <span class="block text-sm font-semibold text-slate-800 dark:text-slate-200">{{ $role->role_name }}</span>
                                                    <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">{{ $role->role_description ?: 'No description' }}</span>
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                @endif
                            </form>
                        </div>

                        <div data-access-pane="custom" class="hidden">
                            <form id="user-access-form" method="POST" action="{{ route('update.UserAccess.php', $user) }}" class="space-y-4">
                                @csrf
                                @method('PUT')

                                <div class="space-y-4">
                                    @include('access._matrix', ['matrix' => $matrix])
                                </div>

                                <p class="text-xs text-slate-500 dark:text-slate-400">The Default level (-2) is always kept. Saving hand-ticked levels detaches a role preset and signs the user out if their levels changed.</p>
                            </form>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var tabs = Array.prototype.slice.call(document.querySelectorAll('[data-access-tab]'));
            var panes = Array.prototype.slice.call(document.querySelectorAll('[data-access-pane]'));
            var activeTab = 'presets';
            var roleForm = document.getElementById('role-preset-form');
            var customForm = document.getElementById('user-access-form');
            var adminCheckbox = customForm ? customForm.querySelector('input[data-admin-level]') : null;
            var adminBadge = document.getElementById('admin-badge');
            var adminButton = document.getElementById('set-admin-btn');
            var adminLabel = document.getElementById('set-admin-label');

            function setTab(name) {
                activeTab = name;

                tabs.forEach(function (tab) {
                    var active = tab.getAttribute('data-access-tab') === name;
                    tab.setAttribute('aria-selected', active ? 'true' : 'false');
                    tab.classList.toggle('border-indigo-600', active);
                    tab.classList.toggle('text-indigo-700', active);
                    tab.classList.toggle('dark:text-indigo-400', active);
                    tab.classList.toggle('border-transparent', !active);
                    tab.classList.toggle('text-slate-500', !active);
                    tab.classList.toggle('hover:text-slate-700', !active);
                    tab.classList.toggle('dark:text-slate-400', !active);
                    tab.classList.toggle('dark:hover:text-slate-200', !active);
                });

                panes.forEach(function (pane) {
                    pane.classList.toggle('hidden', pane.getAttribute('data-access-pane') !== name);
                });
            }

            tabs.forEach(function (tab) {
                tab.addEventListener('click', function () {
                    setTab(tab.getAttribute('data-access-tab'));
                });
            });

            function syncAdminUi() {
                if (!adminCheckbox) {
                    return;
                }

                var isAdmin = adminCheckbox.checked;

                if (adminBadge) {
                    adminBadge.classList.toggle('hidden', !isAdmin);
                }

                if (adminLabel) {
                    adminLabel.textContent = isAdmin ? 'Remove Administrator' : 'Set as Administrator';
                }

                if (adminButton) {
                    adminButton.classList.toggle('border-red-200', isAdmin);
                    adminButton.classList.toggle('bg-red-50', isAdmin);
                    adminButton.classList.toggle('text-red-700', isAdmin);
                    adminButton.classList.toggle('hover:bg-red-100', isAdmin);
                    adminButton.classList.toggle('dark:border-red-500/30', isAdmin);
                    adminButton.classList.toggle('dark:bg-red-500/10', isAdmin);
                    adminButton.classList.toggle('dark:text-red-300', isAdmin);
                    adminButton.classList.toggle('dark:hover:bg-red-500/20', isAdmin);
                    adminButton.classList.toggle('border-amber-200', !isAdmin);
                    adminButton.classList.toggle('bg-amber-50', !isAdmin);
                    adminButton.classList.toggle('text-amber-800', !isAdmin);
                    adminButton.classList.toggle('hover:bg-amber-100', !isAdmin);
                    adminButton.classList.toggle('dark:border-amber-500/30', !isAdmin);
                    adminButton.classList.toggle('dark:bg-amber-500/10', !isAdmin);
                    adminButton.classList.toggle('dark:text-amber-300', !isAdmin);
                    adminButton.classList.toggle('dark:hover:bg-amber-500/20', !isAdmin);
                }
            }

            if (adminCheckbox) {
                adminCheckbox.addEventListener('change', syncAdminUi);
                syncAdminUi();
            }

            var saveButton = document.getElementById('access-save-btn');
            if (saveButton) {
                saveButton.addEventListener('click', function () {
                    if (activeTab === 'presets') {
                        if (!roleForm) {
                            return;
                        }

                        var selected = roleForm.querySelector('input[name="role_id"]:checked');
                        if (!selected) {
                            window.alert('Select a role preset first.');
                            return;
                        }

                        roleForm.submit();
                        return;
                    }

                    if (customForm) {
                        customForm.submit();
                    }
                });
            }

            if (adminButton && adminCheckbox) {
                adminButton.addEventListener('click', function () {
                    var grant = !adminCheckbox.checked;
                    var prompt = grant
                        ? 'Grant system-wide Administrator access to this user? Save now?'
                        : 'Remove system-wide Administrator access from this user? Save now?';

                    if (!window.confirm(prompt)) {
                        return;
                    }

                    adminCheckbox.checked = grant;
                    syncAdminUi();
                    setTab('custom');

                    if (customForm) {
                        customForm.submit();
                    }
                });
            }

            var removeButton = document.getElementById('remove-all-access-btn');
            if (removeButton && customForm) {
                removeButton.addEventListener('click', function () {
                    if (!window.confirm('Remove all access for this user? Changes are not saved until you click Save Changes.')) {
                        return;
                    }

                    customForm.querySelectorAll('input[name="level_ids[]"]').forEach(function (checkbox) {
                        checkbox.checked = false;
                    });

                    syncAdminUi();
                    setTab('custom');
                });
            }

            setTab('presets');
        })();
    </script>
@endpush
