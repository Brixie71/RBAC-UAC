<x-layout-guest :title="$title">
    <h2 class="text-xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">{{ $title }}</h2>

    <div role="alert" class="mt-5 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm leading-relaxed text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
        {{ $message }}
    </div>

    @if ($showRecovery ?? true)
        <p class="mt-5 text-sm text-slate-600 dark:text-slate-400">
            If you still have your recovery code, you can request a fresh link below.
        </p>

        <p class="mt-2">
            <a href="{{ route('invitations.recover.show') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700 dark:text-indigo-400 dark:hover:text-indigo-300">
                Recover the invitation
            </a>
        </p>
    @endif
</x-layout-guest>
