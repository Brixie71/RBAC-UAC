{{-- Full notification view for the portal: copy of the shell navbar modal. --}}
<div
    id="notification-modal"
    class="fixed inset-0 z-[70] hidden"
    role="dialog"
    aria-modal="true"
    aria-labelledby="notification-modal-title"
>
    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" data-notification-modal-close></div>

    <div class="absolute left-1/2 top-1/2 w-[min(34rem,calc(100vw-2rem))] -translate-x-1/2 -translate-y-1/2 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900">
        <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-4 dark:border-slate-700">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-indigo-600 dark:text-indigo-400">Notification</p>
                <h2 id="notification-modal-title" data-notification-modal-title class="mt-1 break-words text-base font-semibold text-slate-900 dark:text-white"></h2>
                <p data-notification-modal-time class="mt-1 text-xs text-slate-500 dark:text-slate-400"></p>
            </div>

            <button
                type="button"
                data-notification-modal-close
                aria-label="Close notification"
                class="shrink-0 rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:hover:bg-slate-800 dark:hover:text-slate-200"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="max-h-[50vh] overflow-y-auto px-5 py-4">
            <p data-notification-modal-body class="whitespace-pre-line break-words text-sm leading-relaxed text-slate-600 dark:text-slate-300"></p>
        </div>

        <div class="flex items-center justify-end gap-2 border-t border-slate-200 px-5 py-3 dark:border-slate-700">
            <a
                data-notification-modal-link
                href="#"
                class="hidden rounded-lg bg-indigo-600 px-3 py-1.5 text-sm font-semibold text-white transition-colors hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
            >
                Open
            </a>

            <button
                type="button"
                data-notification-modal-close
                class="rounded-lg border border-slate-200 px-3 py-1.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
            >
                Close
            </button>
        </div>
    </div>
</div>
