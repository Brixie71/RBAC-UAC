<x-layout-guest title="Invitation accepted">
    <h2 class="text-xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">Password set</h2>
    <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
        Your account password is set for {{ $email }}. We sent a verification link to the same
        address; open it to finish activating your account.
    </p>

    <div role="status" class="mt-5 rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm leading-relaxed text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
        Check your inbox for the verification link. It expires in
        {{ $expiresInMinutes }} {{ $expiresInMinutes === 1 ? 'minute' : 'minutes' }}.
    </div>

    <p class="mt-5">
        <a href="{{ route('login') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700 dark:text-indigo-400 dark:hover:text-indigo-300">
            Go to sign in
        </a>
    </p>
</x-layout-guest>
