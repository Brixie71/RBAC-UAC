@extends('layouts.app')

@section('title', 'Role Access')

@section('content')
    <div>
        <h1 class="text-2xl font-semibold">Role Access</h1>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">A role is a live preset: editing its levels propagates to every user assigned to it.</p>
    </div>

    <form method="POST" action="{{ route('add.RoleAccess.php') }}" class="mt-6 space-y-4 rounded-lg border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
        @csrf
        <h2 class="text-base font-semibold">Create role</h2>

        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label for="role_name" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Role name</label>
                <input id="role_name" name="role_name" type="text" value="{{ old('role_name') }}" required
                    class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100 dark:placeholder:text-slate-500">
                @error('role_name')
                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="role_description" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Description <span class="font-normal text-slate-400 dark:text-slate-500">(optional)</span></label>
                <input id="role_description" name="role_description" type="text" value="{{ old('role_description') }}"
                    class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100 dark:placeholder:text-slate-500">
            </div>
        </div>

        <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-400">Create role</button>
    </form>

    <div class="mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:bg-slate-900/60 dark:text-slate-400">
                <tr>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3">Description</th>
                    <th class="px-4 py-3">Levels</th>
                    <th class="px-4 py-3">Users</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($roles as $role)
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-800 dark:text-slate-200">{{ $role->role_name }}</td>
                        <td class="px-4 py-3 text-slate-600 dark:text-slate-400">{{ $role->role_description ?: '—' }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                @forelse ($role->levels as $level)
                                    <span class="rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">{{ $level->level_name }}</span>
                                @empty
                                    <span class="text-xs text-slate-400 dark:text-slate-500">None</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="px-4 py-3 text-slate-600 dark:text-slate-400">{{ $role->assignments_count }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-3">
                                <a href="{{ route('edit.RoleAccess.php', $role) }}" class="text-indigo-600 hover:text-indigo-800 dark:text-indigo-400 dark:hover:text-indigo-300">Edit</a>
                                <form method="POST" action="{{ route('delete.RoleAccess.php', $role) }}" onsubmit="return confirm('Delete this role? Users keep their current levels, but the role assignment is removed.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">No roles have been created.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
