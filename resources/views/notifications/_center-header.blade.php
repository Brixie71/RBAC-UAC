@php
    $activeTab = $activeTab ?? 'inbox';
    $subtitle = $subtitle ?? null;
    $canViewSent = (bool) ($canViewSent ?? false);
    $tabBaseClass = 'inline-flex items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500';
    $tabActiveClass = 'border-indigo-600 text-indigo-700 dark:border-indigo-400 dark:text-indigo-300';
    $tabInactiveClass = 'border-transparent text-slate-600 hover:border-slate-300 hover:text-slate-900 dark:text-slate-400 dark:hover:border-slate-700 dark:hover:text-slate-100';
@endphp

<div class="space-y-5">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="space-y-1.5">
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">Notification center</h1>
            @if ($subtitle)
                <p class="max-w-3xl text-sm leading-relaxed text-slate-500 dark:text-slate-400">{{ $subtitle }}</p>
            @endif
        </div>
    </header>

    <div class="flex items-center gap-1 overflow-x-auto border-b border-slate-200 dark:border-slate-800" role="tablist" aria-label="Notification center sections">
        <a
            href="{{ route('notifications.index') }}"
            role="tab"
            aria-selected="{{ $activeTab === 'inbox' ? 'true' : 'false' }}"
            @class([$tabBaseClass, $activeTab === 'inbox' ? $tabActiveClass : $tabInactiveClass])
        >
            Inbox
        </a>

        @if ($canViewSent)
            <a
                href="{{ route('list.Notifications.php') }}"
                role="tab"
                aria-selected="{{ $activeTab === 'sent' ? 'true' : 'false' }}"
                @class([$tabBaseClass, $activeTab === 'sent' ? $tabActiveClass : $tabInactiveClass])
            >
                Sent
            </a>
        @endif
    </div>
</div>
