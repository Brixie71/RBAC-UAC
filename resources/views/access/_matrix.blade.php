{{-- System -> module -> level access matrix. Shared by User Access and Role Access. --}}
@foreach ($matrix as $entry)
    @php
        $system = $entry['system'];
    @endphp

    <details data-collapsible open class="rounded-lg border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <summary class="flex cursor-pointer list-none items-center gap-2.5 border-b border-slate-200 bg-slate-50/60 px-4 py-3 transition-colors hover:bg-slate-100 [&::-webkit-details-marker]:hidden dark:border-slate-800 dark:bg-slate-900/60 dark:hover:bg-slate-800">
            <svg data-chevron class="h-4 w-4 shrink-0 text-slate-400 transition-transform dark:text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
            </svg>
            <span class="text-sm font-semibold text-slate-800 dark:text-slate-200">
                [{{ $system->system_code }}] {{ $system->system_name }}
            </span>
            @if ($system->description)
                <span class="hidden text-xs font-normal text-slate-500 sm:inline dark:text-slate-400">{{ $system->description }}</span>
            @endif
        </summary>

        <div class="space-y-4 p-4">
            @forelse ($entry['groups'] as $group)
                <details data-collapsible open class="rounded-lg border border-slate-200 bg-slate-50/30 dark:border-slate-700 dark:bg-slate-950/40">
                    <summary class="flex cursor-pointer list-none items-center gap-2 px-3 py-2.5 transition-colors hover:bg-slate-100 [&::-webkit-details-marker]:hidden dark:hover:bg-slate-800">
                        <svg data-chevron class="h-3.5 w-3.5 shrink-0 text-slate-400 transition-transform dark:text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                        </svg>
                        <span class="text-sm font-semibold text-slate-700 dark:text-slate-200">
                            {{ $group['module']?->module_name ?? 'General' }}
                        </span>
                        <span class="text-xs font-normal text-slate-400 dark:text-slate-500">({{ count($group['levels']) }})</span>
                    </summary>

                    <div class="space-y-1.5 border-t border-slate-200 p-3 dark:border-slate-700">
                        @foreach ($group['levels'] as $item)
                            <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200 bg-white px-3 py-2.5 transition-colors hover:border-indigo-300 hover:bg-slate-50 has-[:checked]:border-indigo-400 has-[:checked]:bg-indigo-50 dark:border-slate-700 dark:bg-slate-900 dark:hover:border-indigo-400 dark:hover:bg-slate-800 dark:has-[:checked]:border-indigo-400 dark:has-[:checked]:bg-indigo-500/10">
                                <input
                                    type="checkbox"
                                    name="level_ids[]"
                                    value="{{ $item['model']->user_level_id }}"
                                    @checked($item['selected'])
                                    @if ($item['model']->user_level_id === \App\Models\UserLevel::ADMIN_ID) data-admin-level @endif
                                    class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-900"
                                >
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-semibold text-slate-800 dark:text-slate-200">{{ $item['model']->level_name }}</span>
                                    <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">
                                        {{ $item['model']->description ?: 'No description' }}
                                        <span class="text-slate-400 dark:text-slate-500">· ID {{ $item['model']->user_level_id }}</span>
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </details>
            @empty
                <p class="text-sm text-slate-500 dark:text-slate-400">No levels are defined for this system.</p>
            @endforelse
        </div>
    </details>
@endforeach

@push('scripts')
    <script>
        (function () {
            document.querySelectorAll('details[data-collapsible]').forEach(function (details) {
                var chevron = details.querySelector('[data-chevron]');

                function syncChevron() {
                    if (chevron) {
                        chevron.classList.toggle('rotate-90', details.open);
                    }
                }

                details.addEventListener('toggle', syncChevron);
                syncChevron();
            });
        })();
    </script>
@endpush
