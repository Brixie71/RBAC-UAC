<x-layout-guest title="Verification link sent">
    <h2 class="text-xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">Check your email</h2>

    <div role="status" class="mt-5 rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm leading-relaxed text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
        If an account matching that email address is awaiting activation, a new verification link
        has been sent. The link expires soon and works once.
    </div>

    <p class="mt-5">
        <a href="{{ route('login') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700 dark:text-indigo-400 dark:hover:text-indigo-300">
            Go to sign in
        </a>
    </p>
</x-layout-guest>
