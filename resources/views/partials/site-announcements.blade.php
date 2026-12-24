@php
    $bannerStyles = [
        'info' => 'border-sky-200 bg-sky-50 text-sky-900 dark:border-sky-500/30 dark:bg-sky-500/10 dark:text-sky-200',
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200',
        'critical' => 'border-rose-200 bg-rose-50 text-rose-900 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-200',
    ];
@endphp

@foreach (($announcements ?? collect()) as $announcement)
    @php
        $styleClass = $bannerStyles[$announcement->style] ?? $bannerStyles['info'];
        $isAlert = in_array($announcement->style, ['warning', 'critical'], true);
        $layoutClass = ($variant ?? 'inline') === 'top'
            ? 'border-b px-4 py-3 sm:px-6 lg:px-8'
            : 'rounded-xl border px-4 py-3';
    @endphp
    <div
        @if ($isAlert) role="alert" @else role="status" @endif
        class="flex items-start justify-between gap-3 border {{ $styleClass }} {{ $layoutClass }}"
        data-announcement-banner
    >
        <div class="min-w-0 text-sm">
            <p class="font-semibold">{{ $announcement->subject }}</p>
            <p class="mt-1 whitespace-pre-line break-words leading-relaxed opacity-90">{{ $announcement->body }}</p>
        </div>

        @if ($announcement->dismissible && auth()->check())
            <form method="POST" action="{{ route('announcements.dismiss', $announcement) }}" class="shrink-0">
                @csrf
                <button
                    type="submit"
                    class="rounded-lg px-2 py-1 text-xs font-semibold underline decoration-current/40 underline-offset-2 transition hover:bg-black/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-current dark:hover:bg-white/10"
                    aria-label="Dismiss announcement: {{ $announcement->subject }}"
                >
                    Dismiss
                </button>
            </form>
        @endif
    </div>
@endforeach
