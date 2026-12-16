@foreach ($matrix as $entry)
    <section class="rounded-lg border border-slate-200 bg-white p-5">
        <h2 class="text-base font-semibold">
            {{ $entry['system']->system_name }}
            <span class="text-xs font-normal text-slate-500">({{ $entry['system']->system_code }})</span>
        </h2>

        @forelse ($entry['groups'] as $group)
            <div class="mt-4">
                @if ($group['module'])
                    <h3 class="text-sm font-medium text-slate-700">{{ $group['module']->module_name }}</h3>
                @else
                    <h3 class="text-sm font-medium text-slate-500">General</h3>
                @endif

                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ($group['levels'] as $item)
                        <label class="inline-flex cursor-pointer items-center gap-2 rounded-md border border-slate-200 px-3 py-1.5 text-sm hover:bg-slate-50">
                            <input type="checkbox" name="level_ids[]" value="{{ $item['model']->user_level_id }}" @checked($item['selected']) class="rounded border-slate-300">
                            <span class="text-slate-800">{{ $item['model']->level_name }}</span>
                            <span class="text-xs text-slate-400">{{ $item['model']->user_level_id }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        @empty
            <p class="mt-2 text-sm text-slate-500">No levels are defined for this system.</p>
        @endforelse
    </section>
@endforeach
