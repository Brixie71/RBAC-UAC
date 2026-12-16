@extends('layouts.app')

@section('title', 'User Access')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-slate-900 dark:text-slate-100">User Access</h1>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Choose a user to edit their hand-ticked levels or apply a role preset.</p>
    </div>

    <div class="grid items-start gap-6 xl:grid-cols-3">
        <div class="xl:col-span-1">
            @include('access.users._user-tree', [
                'users' => $users,
                'canAddUsers' => $canAddUsers,
            ])
        </div>

        <div class="xl:col-span-2">
            <section class="rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                    <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">System Access Matrix</h2>
                </div>

                <div class="flex min-h-[24rem] flex-col items-center justify-center gap-2 px-6 py-10 text-center">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                        </svg>
                    </span>
                    <p class="text-sm font-medium text-slate-700 dark:text-slate-300">Select a user to manage their access</p>
                    <p class="max-w-sm text-sm text-slate-500 dark:text-slate-400">Pick a user from the list to manage role presets and custom permissions.</p>
                </div>
            </section>
        </div>
    </div>
@endsection
