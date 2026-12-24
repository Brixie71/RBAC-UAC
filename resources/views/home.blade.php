@extends('layouts.app')

@section('title', 'Home')

@section('content')
    @php
        $showLevels = (bool) ($widgets['levels'] ?? true);
        $showRole = (bool) ($widgets['role'] ?? true);
        $showAdministration = (bool) ($widgets['administration'] ?? true);
        $showKpiUsers = (bool) ($widgets['kpi_users'] ?? true);
        $showKpiNotifications = (bool) ($widgets['kpi_notifications'] ?? true);
        $showKpiSystems = (bool) ($widgets['kpi_systems'] ?? true);
        $kpis = is_array($kpis ?? null) ? $kpis : [];
        $canCustomize = (bool) ($themeContext['customization_allowed'] ?? true);
        $allWidgets = (array) config('theme.dashboard_widgets', []);
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold">Welcome, {{ $user->name }}</h1>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ $user->email }}</p>
            </div>

            @if ($canCustomize)
                <details class="relative rounded-lg border border-slate-200 bg-white text-sm shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <summary class="cursor-pointer list-none px-3 py-2 font-medium text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-slate-300">
                        Dashboard widgets
                    </summary>
                    <div class="space-y-2 border-t border-slate-200 p-3 dark:border-slate-800" data-dashboard-widgets data-save-url="{{ route('settings.preferences.update') }}">
                        @foreach ($allWidgets as $widgetKey => $widgetMeta)
                            <label class="flex cursor-pointer items-center gap-2 text-slate-700 dark:text-slate-300">
                                <input
                                    type="checkbox"
                                    value="{{ $widgetKey }}"
                                    data-dashboard-widget
                                    @checked($widgets[$widgetKey] ?? (bool) ($widgetMeta['default_visible'] ?? true))
                                    class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-950"
                                >
                                {{ $widgetMeta['label'] ?? $widgetKey }}
                            </label>
                        @endforeach
                    </div>
                </details>
            @endif
        </div>

        @if ($showKpiUsers || $showKpiNotifications || $showKpiSystems)
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @if ($showKpiUsers)
                    <section class="rounded-lg border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900" data-kpi="users">
                        <h2 class="text-sm font-medium text-slate-500 dark:text-slate-400">Users</h2>
                        <p class="mt-2 text-3xl font-semibold text-slate-900 dark:text-white" data-kpi-value>{{ number_format((int) ($kpis['users'] ?? 0)) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Total accounts</p>
                    </section>
                @endif

                @if ($showKpiNotifications)
                    <section class="rounded-lg border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900" data-kpi="notifications">
                        <h2 class="text-sm font-medium text-slate-500 dark:text-slate-400">Notifications today</h2>
                        <p class="mt-2 text-3xl font-semibold text-slate-900 dark:text-white" data-kpi-value>{{ number_format((int) ($kpis['notifications_today'] ?? 0)) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Your user notifications received today</p>
                    </section>
                @endif

                @if ($showKpiSystems)
                    <section class="rounded-lg border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900" data-kpi="systems">
                        <h2 class="text-sm font-medium text-slate-500 dark:text-slate-400">Systems</h2>
                        <p class="mt-2 text-3xl font-semibold text-slate-900 dark:text-white" data-kpi-value>{{ number_format((int) ($kpis['systems'] ?? 0)) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400" data-kpi-detail="{{ implode(', ', (array) ($kpis['system_codes'] ?? [])) }}">
                            {{ ! empty($kpis['system_codes']) ? implode(', ', (array) $kpis['system_codes']) : 'No systems assigned' }}
                        </p>
                    </section>
                @endif
            </div>
        @endif

        @if ($showLevels || $showRole)
            <div class="grid gap-4 md:grid-cols-2">
                @if ($showLevels)
                    <section class="rounded-lg border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                        <h2 class="text-base font-semibold">Your levels</h2>
                        <div class="mt-3 flex flex-wrap gap-2">
                            @forelse ($user->levels as $level)
                                <span class="inline-flex items-center gap-1 rounded-full border border-indigo-200 bg-indigo-50 px-3 py-1 text-sm text-indigo-800 dark:border-indigo-500/30 dark:bg-indigo-500/10 dark:text-indigo-300">
                                    {{ $level->level_name }}
                                    <span class="text-xs text-indigo-500 dark:text-indigo-400">({{ $level->user_level_id }})</span>
                                </span>
                            @empty
                                <p class="text-sm text-slate-500 dark:text-slate-400">No user levels are assigned.</p>
                            @endforelse
                        </div>
                    </section>
                @endif

                @if ($showRole)
                    <section class="rounded-lg border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                        <h2 class="text-base font-semibold">Role preset</h2>
                        <p class="mt-3 text-sm text-slate-700 dark:text-slate-300">
                            {{ $user->roleAssignment?->role?->role_name ?? 'No role assigned (levels are hand-ticked).' }}
                        </p>
                    </section>
                @endif
            </div>
        @endif

        @if ($showAdministration)
            <section class="rounded-lg border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                <h2 class="text-base font-semibold">Administration</h2>
                <div class="mt-4 flex flex-wrap gap-3">
                    @if ($nav['users'] ?? false)
                        <a href="{{ route('list.users') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">Users</a>
                    @endif
                    @if ($nav['user_access'] ?? false)
                        <a href="{{ route('list.UserAccess.php') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">User Access</a>
                    @endif
                    @if ($nav['role_access'] ?? false)
                        <a href="{{ route('list.RoleAccess.php') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">Role Access</a>
                    @endif
                    @if ($nav['audit_logs'] ?? false)
                        <a href="{{ route('list.AuditLogs.php') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">Audit Logs</a>
                    @endif
                    @if (! ($nav['users'] ?? false) && ! ($nav['user_access'] ?? false) && ! ($nav['role_access'] ?? false) && ! ($nav['audit_logs'] ?? false))
                        <p class="text-sm text-slate-500 dark:text-slate-400">You do not have access to any administration screens.</p>
                    @endif
                </div>
            </section>
        @endif
    </div>

    @if ($canCustomize)
        <script>
            (function () {
                var group = document.querySelector('[data-dashboard-widgets]');

                if (!group) {
                    return;
                }

                var csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

                group.addEventListener('change', function () {
                    var payload = {};

                    Array.prototype.forEach.call(group.querySelectorAll('[data-dashboard-widget]'), function (checkbox) {
                        payload[checkbox.value] = checkbox.checked;
                    });

                    fetch(group.dataset.saveUrl, {
                        method: 'PUT',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf
                        },
                        body: JSON.stringify({ dashboard_widgets: payload })
                    }).then(function (response) {
                        if (response.ok) {
                            window.location.reload();
                        }
                    });
                });
            })();
        </script>
    @endif
@endsection
