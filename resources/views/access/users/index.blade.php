@extends('layouts.app')

@section('title', 'User Access')

@section('content')
    <div>
        <h1 class="text-2xl font-semibold">User Access</h1>
        <p class="mt-1 text-sm text-slate-600">Choose a user to edit their hand-ticked levels or apply a role preset.</p>
    </div>

    <div class="mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">User</th>
                    <th class="px-4 py-3">Levels</th>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($users as $user)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-800">{{ $user->name }}</div>
                            <div class="text-xs text-slate-500">{{ $user->email }}</div>
                        </td>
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
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('edit.UserAccess.php', $user) }}" class="text-indigo-600 hover:text-indigo-800">Edit access</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-slate-500">No users found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $users->links() }}
    </div>
@endsection
