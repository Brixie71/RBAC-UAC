@extends('layouts.app')

@section('title', 'Edit user')

@section('content')
    <div class="max-w-xl space-y-6">
        <div>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-2xl font-semibold">Edit user</h1>
                <a href="{{ route('edit.UserAccess.php', $user) }}" class="rounded-md border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-sm text-indigo-700 hover:bg-indigo-100 dark:border-indigo-500/30 dark:bg-indigo-500/10 dark:text-indigo-300 dark:hover:bg-indigo-500/20">Manage access</a>
            </div>

            <div class="mt-4 flex flex-wrap gap-2 text-xs">
                @forelse ($user->levels as $level)
                    <span class="rounded-full border border-slate-200 bg-white px-2 py-0.5 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">{{ $level->level_name }}</span>
                @empty
                    <span class="text-slate-500 dark:text-slate-400">No levels assigned.</span>
                @endforelse
                @if ($user->roleAssignment?->role)
                    <span class="rounded-full border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-indigo-700 dark:border-indigo-500/30 dark:bg-indigo-500/10 dark:text-indigo-300">Role: {{ $user->roleAssignment->role->role_name }}</span>
                @endif
            </div>
        </div>

        <form method="POST" action="{{ route('update.users', $user) }}" class="space-y-4 rounded-lg border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Name @if ($emailVerificationEnabled)<span class="font-normal text-slate-400 dark:text-slate-500">(optional)</span>@endif</label>
                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" @unless ($emailVerificationEnabled) required @endunless
                    class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100 dark:placeholder:text-slate-500">
                @error('name')
                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            @unless ($emailVerificationEnabled)
                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required
                        class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100 dark:placeholder:text-slate-500">
                    @error('email')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 dark:text-slate-300">New password <span class="font-normal text-slate-400 dark:text-slate-500">(optional)</span></label>
                    <input id="password" name="password" type="password" autocomplete="new-password"
                        class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100 dark:placeholder:text-slate-500">
                    @error('password')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Confirm new password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                        class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100 dark:placeholder:text-slate-500">
                </div>
            @endunless

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-400">Save changes</button>
                <a href="{{ route('list.users') }}" class="text-sm text-slate-600 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200">Back to users</a>
            </div>
        </form>

        @if ($emailVerificationEnabled)
            @php
                $latestInvitation = $user->invitations->first();
            @endphp

            <section class="space-y-4 rounded-lg border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">Invitation</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Account status: {{ $user->account_status }}</p>
                </div>

                @if ($latestInvitation !== null)
                    <dl class="grid grid-cols-1 gap-2 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-slate-500 dark:text-slate-400">Invitation status</dt>
                            <dd class="font-medium text-slate-900 dark:text-slate-100">{{ $latestInvitation->state() }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500 dark:text-slate-400">Method</dt>
                            <dd class="font-medium text-slate-900 dark:text-slate-100">{{ $latestInvitation->method }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500 dark:text-slate-400">Expires</dt>
                            <dd class="font-medium text-slate-900 dark:text-slate-100">{{ $latestInvitation->expires_at?->toDateTimeString() }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500 dark:text-slate-400">Email</dt>
                            <dd class="font-medium text-slate-900 dark:text-slate-100">{{ $latestInvitation->invited_email ?? $user->email }}</dd>
                        </div>
                    </dl>

                    @if ($latestInvitation->state() === 'pending')
                        <form method="POST" action="{{ route('add.UserInvitations.php', $latestInvitation) }}">
                            @csrf
                            <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-400">Resend invitation link</button>
                        </form>

                        <form method="POST" action="{{ route('delete.UserInvitations.php', $latestInvitation) }}" class="space-y-2">
                            @csrf
                            <div>
                                <label for="cancelled_reason" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Cancellation reason</label>
                                <input id="cancelled_reason" name="cancelled_reason" type="text" value="{{ old('cancelled_reason') }}" required maxlength="255"
                                    class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100 dark:placeholder:text-slate-500">
                                @error('cancelled_reason')
                                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                                @error('invitation')
                                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>
                            <button type="submit" class="rounded-md border border-rose-200 bg-white px-4 py-2 text-sm font-medium text-rose-600 hover:bg-rose-50 dark:border-rose-900/70 dark:bg-slate-900 dark:text-rose-400 dark:hover:bg-rose-500/10">Cancel invitation</button>
                        </form>
                    @endif
                @else
                    <p class="text-sm text-slate-600 dark:text-slate-400">No invitation has been issued for this account.</p>
                @endif
            </section>

            <section class="space-y-5 rounded-lg border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">Password</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Set a new password directly or force the user to choose one through an emailed reset link. Your own current password is required to set a password.</p>
                </div>

                <form method="POST" action="{{ route('update.UserPasswords.php', $user) }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="intent" value="set">

                    <div>
                        <label for="current_password" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Your current password</label>
                        <input id="current_password" name="current_password" type="password" autocomplete="current-password" required
                            class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100 dark:placeholder:text-slate-500">
                        @error('current_password')
                            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-slate-700 dark:text-slate-300">New password</label>
                        <input id="password" name="password" type="password" autocomplete="new-password" required
                            class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100 dark:placeholder:text-slate-500">
                        @error('password')
                            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Confirm new password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required
                            class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100 dark:placeholder:text-slate-500">
                    </div>

                    @error('user')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror

                    <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-400">Set password</button>
                </form>

                <form method="POST" action="{{ route('update.UserPasswords.php', $user) }}" class="space-y-3 border-t border-slate-200 pt-5 dark:border-slate-800">
                    @csrf
                    <input type="hidden" name="intent" value="force_reset">

                    <label for="confirmed" class="flex items-start gap-2 text-sm text-slate-700 dark:text-slate-300">
                        <input id="confirmed" name="confirmed" type="checkbox" value="1" required class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950">
                        <span>Require this user to reset their password through an emailed link and end their current sessions.</span>
                    </label>
                    @error('confirmed')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                    @error('force_reset')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror

                    <button type="submit" class="rounded-md border border-amber-200 bg-white px-4 py-2 text-sm font-medium text-amber-700 hover:bg-amber-50 dark:border-amber-900/70 dark:bg-slate-900 dark:text-amber-300 dark:hover:bg-amber-500/10">Force password reset</button>
                </form>
            </section>

            <section class="space-y-4 rounded-lg border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">Email change</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">A pending email change keeps the current verified address active until the user confirms the new address.</p>
                </div>

                @if ($pendingEmailChange !== null)
                    <p class="text-sm text-slate-700 dark:text-slate-300">Pending new email: <span class="font-medium">{{ $pendingEmailChange->email }}</span></p>

                    <form method="POST" action="{{ route('update.UserEmailChange.php', $user) }}" class="space-y-3">
                        @csrf

                        <div>
                            <label for="reason" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Reason</label>
                            <input id="reason" name="reason" type="text" value="{{ old('reason') }}" required maxlength="500"
                                class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100 dark:placeholder:text-slate-500">
                            @error('reason')
                                <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                            @error('email')
                                <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit" class="rounded-md border border-rose-200 bg-white px-4 py-2 text-sm font-medium text-rose-600 hover:bg-rose-50 dark:border-rose-900/70 dark:bg-slate-900 dark:text-rose-400 dark:hover:bg-rose-500/10">Cancel pending email change</button>
                    </form>
                @else
                    <p class="text-sm text-slate-600 dark:text-slate-400">No pending email change.</p>
                @endif
            </section>
        @endif
    </div>
@endsection
