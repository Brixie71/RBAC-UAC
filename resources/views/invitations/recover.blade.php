<x-layout-guest title="Recover invitation">
    <h2 class="text-xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">Recover the invitation</h2>
    <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
        Enter the email address plus the recovery code from your invitation email to receive
        a fresh invitation link.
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

    <form method="POST" action="{{ route('invitations.recover.store') }}" class="mt-6 space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Email address</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                autocomplete="username"
                required
                class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100"
            >
        </div>

        <div>
            <label for="recovery-code" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Recovery code</label>
            <input
                id="recovery-code"
                name="recovery_code"
                type="text"
                value="{{ old('recovery_code') }}"
                required
                class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm tracking-wide shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100"
            >
        </div>

        <button
            type="submit"
            class="w-full rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-400"
        >
            Send fresh link
        </button>
    </form>
</x-layout-guest>
