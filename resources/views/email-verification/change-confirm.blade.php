<x-layout-guest title="Confirm email change">
    <h2 class="text-xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">Confirm your new email</h2>
    <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
        Confirm that {{ $email }} is your new email address. Your current address stays active until you
        confirm, and this link works once.
    </p>

    <form method="POST" action="{{ route('email-change.confirm.store', ['token' => $token]) }}" class="mt-6">
        @csrf

        <button
            type="submit"
            class="w-full rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-400"
        >
            Confirm new email
        </button>
    </form>
</x-layout-guest>
