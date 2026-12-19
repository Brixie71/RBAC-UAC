<x-layout-guest title="Confirm email verification">
    <h2 class="text-xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">Verify your email</h2>
    <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
        Click the button below to confirm this email address and activate your account.
    </p>

    <form method="POST" action="{{ route('email-verification.store') }}" class="mt-6">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <button
            type="submit"
            class="w-full rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-400"
        >
            Verify email
        </button>
    </form>
</x-layout-guest>
