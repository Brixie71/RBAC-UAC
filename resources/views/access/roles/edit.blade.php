@extends('layouts.app')

@section('title', 'Role Access')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Role Access: {{ $role->role_name }}</h1>
            <p class="text-sm text-slate-600 dark:text-slate-400">Changes propagate immediately to users assigned to this role and sign out those whose levels change.</p>
        </div>
        <a href="{{ route('list.RoleAccess.php') }}" class="text-sm text-slate-600 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200">Back to roles</a>
    </div>

    <form method="POST" action="{{ route('update.RoleAccess.php', $role) }}" class="mt-6 space-y-4 rounded-lg border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
        @csrf
        @method('PUT')
        <h2 class="text-base font-semibold">Role details</h2>

        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label for="role_name" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Role name</label>
                <input id="role_name" name="role_name" type="text" value="{{ old('role_name', $role->role_name) }}" required
                    class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100 dark:placeholder:text-slate-500">
                @error('role_name')
                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="role_description" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Description <span class="font-normal text-slate-400 dark:text-slate-500">(optional)</span></label>
                <input id="role_description" name="role_description" type="text" value="{{ old('role_description', $role->role_description) }}"
                    class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100 dark:placeholder:text-slate-500">
            </div>
        </div>

        <button type="submit" class="rounded-md border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">Save details</button>
    </form>

    <form method="POST" action="{{ route('apply.RoleAccess.php', $role) }}" class="mt-6 space-y-4">
        @csrf
        @method('PUT')

        @if ($errors->any())
            <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="space-y-4">
            @include('access._matrix', ['matrix' => $matrix])
        </div>

        <div class="flex flex-wrap items-center gap-4 rounded-lg border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-400">Save role access</button>
            <span class="text-xs text-slate-500 dark:text-slate-400">The Default level (-2) is always kept. Every user assigned to this role is updated.</span>
        </div>
    </form>

    <form method="POST" action="{{ route('delete.RoleAccess.php', $role) }}" class="mt-6" onsubmit="return confirm('Delete this role? Users keep their current levels, but the role assignment is removed.');">
        @csrf
        @method('DELETE')
        <button type="submit" class="rounded-md border border-red-300 px-4 py-2 text-sm font-medium text-red-700 hover:bg-red-50 dark:border-red-500/30 dark:text-red-400 dark:hover:bg-red-500/10">Delete role</button>
    </form>
@endsection
