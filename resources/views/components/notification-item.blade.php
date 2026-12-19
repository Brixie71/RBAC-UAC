{{-- One notification row: the same markup renders server-side and is appended
     by notifications.js when a poll returns a new notification. --}}
<li>
    <button
        type="button"
        data-notification-item
        data-notification-id="{{ $notification->getKey() }}"
        data-unread="{{ $unread ? 'true' : 'false' }}"
        data-read-url="{{ route('notifications.read', $notification) }}"
        data-title="{{ $notification->title }}"
        data-body="{{ $notification->body }}"
        data-url="{{ $notification->url }}"
        data-created-at="{{ $notification->created_at?->toIso8601String() }}"
        class="flex w-full items-start gap-3 px-4 py-3 text-left transition-colors {{ $unread ? 'bg-indigo-50/70 hover:bg-indigo-100/80 dark:bg-indigo-500/10 dark:hover:bg-indigo-500/20' : 'bg-white hover:bg-slate-50 dark:bg-slate-900 dark:hover:bg-slate-800' }}"
    >
        <span data-notification-dot class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $unread ? 'bg-indigo-600' : 'bg-slate-300 dark:bg-slate-600' }}" aria-hidden="true"></span>

        <span class="min-w-0 flex-1">
            <span class="flex items-start justify-between gap-2">
                <span data-notification-title class="min-w-0 flex-1 truncate text-sm {{ $unread ? 'font-semibold text-slate-900 dark:text-white' : 'font-medium text-slate-700 dark:text-slate-300' }}">
                    {{ $notification->title }}
                </span>

                @if ($unread)
                    <span data-notification-new-badge class="shrink-0 rounded-full bg-indigo-600 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white">New</span>
                @endif
            </span>

            @if ($notification->body)
                <span class="mt-1 block text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ Str::limit($notification->body, 110) }}</span>
            @endif

            <span class="mt-1.5 block text-right text-[11px] text-slate-400 dark:text-slate-500">
                <x-local-time :at="$notification->created_at" format="M d, Y h:i A" />
            </span>
        </span>
    </button>
</li>
