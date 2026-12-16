@extends('layouts.app')

@section('title', 'Audit Logs')

@section('content')
    <div>
        <h1 class="text-2xl font-semibold">Audit Logs</h1>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">A chronological record of access and permission changes.</p>
    </div>

    <div class="mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:bg-slate-900/60 dark:text-slate-400">
                <tr>
                    <th class="px-4 py-3">When (Asia/Manila)</th>
                    <th class="px-4 py-3">Actor</th>
                    <th class="px-4 py-3">Action</th>
                    <th class="px-4 py-3">Description</th>
                    <th class="px-4 py-3">Subject</th>
                    <th class="px-4 py-3">Changes</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($logs as $log)
                    <tr class="align-top">
                        <td class="whitespace-nowrap px-4 py-3 text-slate-600 dark:text-slate-400">{{ $log->created_at?->copy()->timezone('Asia/Manila')->format('Y-m-d h:i A') ?? '&mdash;' }}</td>
                        <td class="px-4 py-3 font-medium text-slate-800 dark:text-slate-200">{{ $log->actor?->name ?? 'System' }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700 dark:border-indigo-500/30 dark:bg-indigo-500/10 dark:text-indigo-300">{{ $log->action }}</span>
                        </td>
                        <td class="px-4 py-3 text-slate-600 dark:text-slate-400">{{ $log->description ?: '—' }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-600 dark:text-slate-400">
                            @if ($log->subject_type && $log->subject_id)
                                {{ class_basename($log->subject_type) }} #{{ $log->subject_id }}
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-4 py-3">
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
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">No audit logs recorded yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($logs->hasPages())
        <div class="mt-4">
            {{ $logs->links() }}
        </div>
    @endif
@endsection
