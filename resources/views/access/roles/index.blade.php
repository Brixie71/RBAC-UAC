@extends('layouts.app')

@section('title', 'Role Access')

@section('content')
    <div>
        <h1 class="text-2xl font-semibold">Role Access</h1>
        <p class="mt-1 text-sm text-slate-600">A role is a live preset: editing its levels propagates to every user assigned to it.</p>
    </div>

    <form method="POST" action="{{ route('add.RoleAccess.php') }}" class="mt-6 space-y-4 rounded-lg border border-slate-200 bg-white p-5">
        @csrf
        <h2 class="text-base font-semibold">Create role</h2>

        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label for="role_name" class="block text-sm font-medium text-slate-700">Role name</label>
                <input id="role_name" name="role_name" type="text" value="{{ old('role_name') }}" required
                    class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                @error('role_name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="role_description" class="block text-sm font-medium text-slate-700">Description <span class="font-normal text-slate-400">(optional)</span></label>
                <input id="role_description" name="role_description" type="text" value="{{ old('role_description') }}"
                    class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
        </div>

        <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">Create role</button>
    </form>

    <div class="mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3">Description</th>
                    <th class="px-4 py-3">Levels</th>
                    <th class="px-4 py-3">Users</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($roles as $role)
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-800">{{ $role->role_name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $role->role_description ?: '—' }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                @forelse ($role->levels as $level)
                                    <span class="rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs text-slate-700">{{ $level->level_name }}</span>
                                @empty
                                    <span class="text-xs text-slate-400">None</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $role->assignments_count }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-3">
                                <a href="{{ route('edit.RoleAccess.php', $role) }}" class="text-indigo-600 hover:text-indigo-800">Edit</a>
                                <form method="POST" action="{{ route('delete.RoleAccess.php', $role) }}" onsubmit="return confirm('Delete this role? Users keep their current levels, but the role assignment is removed.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-800">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-500">No roles have been created.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
