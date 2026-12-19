<x-layout-guest title="Verification unavailable">
    <h2 class="text-xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">Verification unavailable</h2>

    <div role="alert" class="mt-5 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm leading-relaxed text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
        {{ $message }}
    </div>

    <p class="mt-5">
        <a href="{{ route('email-verification.resend.show') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700 dark:text-indigo-400 dark:hover:text-indigo-300">
            Request a new verification link
        </a>
    </p>
</x-layout-guest>
