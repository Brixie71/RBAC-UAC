<x-layout-guest title="Accept invitation">
    <h2 class="text-xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">Accept your invitation</h2>
    <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
        {{ $email }} - set the password for your new account. The invitation link expires in
        {{ $expiresInMinutes }} {{ $expiresInMinutes === 1 ? 'minute' : 'minutes' }} and works once.
    </p>

    @if ($errors->any())
        <div role="alert" class="mt-5 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
            @if ($errors->count() > 1)
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @else
                <p>{{ $errors->first() }}</p>
            @endif
        </div>
    @endif

    <form method="POST" action="{{ route('invitations.accept.store', ['token' => $token]) }}" class="mt-6 space-y-4">
        @csrf

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Password</label>
            <input
                id="password"
                name="password"
                type="password"
                autocomplete="new-password"
                required
                minlength="12"
                maxlength="64"
                aria-describedby="password-hint"
                class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100"
            >
            <p id="password-hint" class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Use at least 12 characters with uppercase, lowercase, number, and symbol.
            </p>
        </div>

        <div>
            <label for="password-confirmation" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Confirm password</label>
            <input
                id="password-confirmation"
                name="password_confirmation"
                type="password"
                autocomplete="new-password"
                required
                minlength="12"
                maxlength="64"
                class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100"
            >
        </div>

        <button
            type="submit"
            class="w-full rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-400"
        >
            Accept invitation
        </button>
    </form>
</x-layout-guest>
