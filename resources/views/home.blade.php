@extends('layouts.app')

@section('title', 'Home')

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-semibold">Welcome, {{ $user->name }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ $user->email }}</p>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <section class="rounded-lg border border-slate-200 bg-white p-5">
                <h2 class="text-base font-semibold">Your levels</h2>
                <div class="mt-3 flex flex-wrap gap-2">
                    @forelse ($user->levels as $level)
                        <span class="inline-flex items-center gap-1 rounded-full border border-indigo-200 bg-indigo-50 px-3 py-1 text-sm text-indigo-800">
                            {{ $level->level_name }}
                            <span class="text-xs text-indigo-500">({{ $level->user_level_id }})</span>
                        </span>
                    @empty
                        <p class="text-sm text-slate-500">No user levels are assigned.</p>
                    @endforelse
                </div>
            </section>

            <section class="rounded-lg border border-slate-200 bg-white p-5">
                <h2 class="text-base font-semibold">Role preset</h2>
                <p class="mt-3 text-sm text-slate-700">
                    {{ $user->roleAssignment?->role?->role_name ?? 'No role assigned (levels are hand-ticked).' }}
                </p>
            </section>
        </div>

        <section class="rounded-lg border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold">Administration</h2>
            <div class="mt-4 flex flex-wrap gap-3">
                @if ($nav['users'] ?? false)
                    <a href="{{ route('list.users') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-100">Users</a>
                @endif
                @if ($nav['user_access'] ?? false)
                    <a href="{{ route('list.UserAccess.php') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-100">User Access</a>
                @endif
                @if ($nav['role_access'] ?? false)
                    <a href="{{ route('list.RoleAccess.php') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-100">Role Access</a>
                @endif
                @if (! ($nav['users'] ?? false) && ! ($nav['user_access'] ?? false) && ! ($nav['role_access'] ?? false))
                    <p class="text-sm text-slate-500">You do not have access to any administration screens.</p>
                @endif
            </div>
        </section>
    </div>
@endsection
