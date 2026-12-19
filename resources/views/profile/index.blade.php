@extends('layouts.app')

@section('title', 'Profile')

@section('content')
    @php
        $cardClass = 'overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900';
        $cardHeaderClass = 'flex items-start gap-3 border-b border-slate-200 px-5 py-4 dark:border-slate-800';
        $cardBodyClass = 'space-y-4 px-5 py-5';
        $cardFooterClass = 'flex items-center justify-end border-t border-slate-200 bg-slate-50/60 px-5 py-4 dark:border-slate-800 dark:bg-slate-950/40';
        $labelClass = 'block text-xs font-medium text-slate-500 dark:text-slate-400';
        $inputClass = 'mt-1.5 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500';
        $primaryButtonClass = 'inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900';
    @endphp

    <section aria-labelledby="profile-heading" class="mx-auto max-w-5xl space-y-6">
        <header>
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-indigo-600 dark:text-indigo-400">
                Account settings
            </p>
            <h1 id="profile-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                Profile
            </h1>
            <p class="mt-1 max-w-2xl text-sm text-slate-500 dark:text-slate-400">
                Signed in as <span class="font-medium text-slate-700 dark:text-slate-300">{{ $user->email }}</span>.
                Manage your personal details and sign-in credentials here.
            </p>
        </header>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-500/25 bg-red-500/10 px-4 py-3 text-sm text-red-700 dark:text-red-400">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid items-start gap-6 lg:grid-cols-2">
            <div class="{{ $cardClass }} lg:col-span-2">
                <div class="{{ $cardHeaderClass }}">
                    <div class="min-w-0">
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Personal details</h2>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            These details identify you across the application. Your email address, password, and
                            system role are managed separately.
                        </p>
                    </div>
                </div>

                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PATCH')

                    <div class="{{ $cardBodyClass }}">
                        <div>
                            <label for="profile-name" class="{{ $labelClass }}">Display name</label>
                            <input
                                id="profile-name"
                                type="text"
                                name="name"
                                maxlength="255"
                                autocomplete="name"
                                value="{{ old('name', $user->name) }}"
                                class="{{ $inputClass }}"
                            >
                            @error('name')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="{{ $cardFooterClass }}">
                        <p class="mr-auto hidden text-xs text-slate-400 dark:text-slate-500 sm:block">
                            Changes are recorded in the audit log.
                        </p>
                        <button type="submit" class="{{ $primaryButtonClass }}">
                            Save details
                        </button>
                    </div>
                </form>
            </div>

            <div class="{{ $cardClass }}">
                <div class="{{ $cardHeaderClass }}">
                    <div class="min-w-0">
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Email address</h2>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            Changing it sends a single-use verification link. The current address stays active
                            until you confirm the new one.
                        </p>
                    </div>
                </div>

                <div class="{{ $cardBodyClass }} space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3 dark:border-slate-800 dark:bg-slate-950/40">
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                Current email
                            </p>
                            <p class="mt-0.5 truncate text-sm font-medium text-slate-700 dark:text-slate-300">{{ $user->email }}</p>
                        </div>
                        @if ($user->email_verified_at)
                            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:border-emerald-900/70 dark:bg-emerald-500/10 dark:text-emerald-400">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                                Verified
                            </span>
                        @else
                            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700 dark:border-amber-900/70 dark:bg-amber-500/10 dark:text-amber-400">
                                <span class="h-1.5 w-1.5 rounded-full bg-amber-500" aria-hidden="true"></span>
                                Unverified
                            </span>
                        @endif
                    </div>

                    @if ($pendingEmailChange !== null)
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-900/70 dark:bg-amber-500/10">
                            <p class="text-sm text-amber-800 dark:text-amber-300">
                                A change to <span class="font-semibold">{{ $pendingEmailChange->email }}</span> is awaiting
                                verification. Your current address stays active until you confirm the new one.
                            </p>

                            <form method="POST" action="{{ route('profile.email.cancel') }}" class="mt-3 space-y-3">
                                @csrf
                                <div>
                                    <label for="cancel-current-password" class="block text-xs font-medium text-amber-800 dark:text-amber-300">
                                        Your current password <span class="text-red-500" aria-hidden="true">*</span>
                                    </label>
                                    <input
                                        id="cancel-current-password"
                                        type="password"
                                        name="current_password"
                                        required
                                        autocomplete="current-password"
                                        class="mt-1.5 block w-full rounded-lg border border-amber-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 dark:border-amber-900/70 dark:bg-slate-950 dark:text-slate-100"
                                    >
                                </div>
                                <div class="flex justify-end">
                                    <button
                                        type="submit"
                                        class="inline-flex items-center justify-center rounded-lg border border-amber-300 bg-white px-3 py-1.5 text-xs font-semibold text-amber-800 transition-colors hover:bg-amber-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 dark:border-amber-900/70 dark:bg-slate-900 dark:text-amber-300 dark:hover:bg-amber-950/40"
                                    >
                                        Cancel pending change
                                    </button>
                                </div>
                            </form>
                        </div>
                    @endif
                </div>

                <form method="POST" action="{{ route('profile.email.update') }}">
                    @csrf

                    <div class="{{ $cardBodyClass }} space-y-4 border-t border-slate-200 dark:border-slate-800">
                        <div>
                            <label for="new-email" class="{{ $labelClass }}">
                                New email address <span class="text-red-500" aria-hidden="true">*</span>
                            </label>
                            <input
                                id="new-email"
                                type="email"
                                name="email"
                                required
                                maxlength="255"
                                autocomplete="email"
                                placeholder="you@example.com"
                                class="{{ $inputClass }}"
                            >
                            <p class="mt-1 text-[11px] text-slate-400 dark:text-slate-500">
                                We email a single-use verification link to this address. Your current email stays
                                active until you confirm the new one.
                            </p>
                            @error('email')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="change-current-password" class="{{ $labelClass }}">
                                Your current password <span class="text-red-500" aria-hidden="true">*</span>
                            </label>
                            <input
                                id="change-current-password"
                                type="password"
                                name="current_password"
                                required
                                autocomplete="current-password"
                                class="{{ $inputClass }}"
                            >
                        </div>
                    </div>

                    <div class="{{ $cardFooterClass }}">
                        <button type="submit" class="{{ $primaryButtonClass }}">
                            Send verification link
                        </button>
                    </div>
                </form>
            </div>

            <div class="{{ $cardClass }}">
                <div class="{{ $cardHeaderClass }}">
                    <div class="min-w-0">
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Password</h2>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            Choose a new password. Your other signed-in sessions will be ended; this session stays signed in.
                        </p>
                    </div>
                </div>

                <form method="POST" action="{{ route('profile.password.update') }}">
                    @csrf
                    @method('PATCH')

                    <div class="{{ $cardBodyClass }}">
                        <div>
                            <label for="password-current-password" class="{{ $labelClass }}">
                                Current password <span class="text-red-500" aria-hidden="true">*</span>
                            </label>
                            <input
                                id="password-current-password"
                                type="password"
                                name="current_password"
                                required
                                autocomplete="current-password"
                                class="{{ $inputClass }}"
                            >
                            @error('current_password')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="password-new-password" class="{{ $labelClass }}">
                                New password <span class="text-red-500" aria-hidden="true">*</span>
                            </label>
                            <input
                                id="password-new-password"
                                type="password"
                                name="password"
                                required
                                minlength="12"
                                maxlength="64"
                                autocomplete="new-password"
                                class="{{ $inputClass }}"
                            >
                            <p class="mt-1 text-[11px] text-slate-400 dark:text-slate-500">
                                At least 12 characters, including an uppercase letter, a lowercase letter, a number, and a symbol.
                            </p>
                            @error('password')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="password-confirmation" class="{{ $labelClass }}">
                                Confirm new password <span class="text-red-500" aria-hidden="true">*</span>
                            </label>
                            <input
                                id="password-confirmation"
                                type="password"
                                name="password_confirmation"
                                required
                                minlength="12"
                                maxlength="64"
                                autocomplete="new-password"
                                class="{{ $inputClass }}"
                            >
                        </div>
                    </div>

                    <div class="{{ $cardFooterClass }}">
                        <button type="submit" class="{{ $primaryButtonClass }}">
                            Change password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection
