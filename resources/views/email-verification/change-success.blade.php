<x-layout-guest title="Email changed">
    <h2 class="text-xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">Email changed</h2>

    <div role="status" class="mt-5 rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm leading-relaxed text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
        Your new email address is verified and is now the address you sign in with.
        Your previous address remains reserved for your account.
    </div>

    <p class="mt-5">
        <a href="{{ route('login') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700 dark:text-indigo-400 dark:hover:text-indigo-300">
            Sign in
        </a>
    </p>
</x-layout-guest>
