@extends('layouts.app')

@section('title', 'Add user')

@section('content')
    <div class="max-w-xl">
        <h1 class="text-2xl font-semibold">Add user</h1>
        @if ($emailVerificationEnabled)
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">The new account starts with the Default level and must complete the emailed account offer. Adjust their access from User Access.</p>
        @else
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">The new user starts with the Default level. Adjust their access from User Access.</p>
        @endif

        <form method="POST" action="{{ route('create.users') }}" class="mt-6 space-y-4 rounded-lg border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            @csrf

            <div>
                <label for="name" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Name @if ($emailVerificationEnabled)<span class="font-normal text-slate-400 dark:text-slate-500">(optional)</span>@endif</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" @unless ($emailVerificationEnabled) required @endunless
                    class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100 dark:placeholder:text-slate-500">
                @error('name')
                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required
                    class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100 dark:placeholder:text-slate-500">
                @error('email')
                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            @if ($emailVerificationEnabled)
                <div>
                    <label for="method" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Account offer method</label>
                    <select id="method" name="method" required
                        class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100">
                        <option value="{{ \App\Models\UserInvitation::METHOD_INVITATION_LINK }}" @selected(old('method', \App\Models\UserInvitation::METHOD_INVITATION_LINK) === \App\Models\UserInvitation::METHOD_INVITATION_LINK)>Invitation link</option>
                        <option value="{{ \App\Models\UserInvitation::METHOD_DIRECT_ACCOUNT_SETUP }}" @selected(old('method') === \App\Models\UserInvitation::METHOD_DIRECT_ACCOUNT_SETUP)>Direct account setup</option>
                    </select>
                    @error('method')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="acceptance_flow" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Acceptance flow</label>
                    <select id="acceptance_flow" name="acceptance_flow"
                        class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100">
                        <option value="{{ \App\Models\UserInvitation::ACCEPTANCE_FLOW_PASSWORD_SETUP_ONLY }}" @selected(old('acceptance_flow', \App\Models\UserInvitation::ACCEPTANCE_FLOW_PASSWORD_SETUP_ONLY) === \App\Models\UserInvitation::ACCEPTANCE_FLOW_PASSWORD_SETUP_ONLY)>Password setup only</option>
                        <option value="{{ \App\Models\UserInvitation::ACCEPTANCE_FLOW_REVIEW_THEN_PASSWORD }}" @selected(old('acceptance_flow') === \App\Models\UserInvitation::ACCEPTANCE_FLOW_REVIEW_THEN_PASSWORD)>Review then password</option>
                    </select>
                    @error('acceptance_flow')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            @else
                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Password</label>
                    <input id="password" name="password" type="password" required
                        class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100 dark:placeholder:text-slate-500">
                    @error('password')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required
                        class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100 dark:placeholder:text-slate-500">
                </div>
            @endif

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-400">{{ $emailVerificationEnabled ? 'Send account offer' : 'Create user' }}</button>
                <a href="{{ route('list.users') }}" class="text-sm text-slate-600 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200">Cancel</a>
            </div>
        </form>
    </div>
@endsection
