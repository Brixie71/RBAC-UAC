@extends('layouts.app')

@section('title', 'Users')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Users</h1>
            <p class="text-sm text-slate-600">{{ $users->total() }} {{ $users->total() === 1 ? 'user' : 'users' }}</p>
        </div>
        <a href="{{ route('add.users') }}" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">Add user</a>
    </div>

    <div class="mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Email</th>
                    <th class="px-4 py-3">Levels</th>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($users as $user)
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-800">{{ $user->name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $user->email }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                @forelse ($user->levels as $level)
                                    <span class="rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs text-slate-700">{{ $level->level_name }}</span>
                                @empty
                                    <span class="text-xs text-slate-400">None</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $user->roleAssignment?->role?->role_name ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap items-center justify-end gap-3">
                                <a href="{{ route('edit.users', $user) }}" class="text-indigo-600 hover:text-indigo-800">Edit</a>
                                <a href="{{ route('edit.UserAccess.php', $user) }}" class="text-indigo-600 hover:text-indigo-800">Access</a>
                                <form method="POST" action="{{ route('delete.users', $user) }}" onsubmit="return confirm('Delete this user?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-800">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-500">No users found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $users->links() }}
    </div>
@endsection
