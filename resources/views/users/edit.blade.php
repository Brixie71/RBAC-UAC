@extends('layouts.app')

@section('title', 'Edit user')

@section('content')
    <div class="max-w-xl">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold">Edit user</h1>
            <a href="{{ route('edit.UserAccess.php', $user) }}" class="rounded-md border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-sm text-indigo-700 hover:bg-indigo-100">Manage access</a>
        </div>

        <div class="mt-4 flex flex-wrap gap-2 text-xs">
            @forelse ($user->levels as $level)
                <span class="rounded-full border border-slate-200 bg-white px-2 py-0.5 text-slate-700">{{ $level->level_name }}</span>
            @empty
                <span class="text-slate-500">No levels assigned.</span>
            @endforelse
            @if ($user->roleAssignment?->role)
                <span class="rounded-full border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-indigo-700">Role: {{ $user->roleAssignment->role->role_name }}</span>
            @endif
        </div>

        <form method="POST" action="{{ route('update.users', $user) }}" class="mt-6 space-y-4 rounded-lg border border-slate-200 bg-white p-6">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="block text-sm font-medium text-slate-700">Name</label>
                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required
                    class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                @error('name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required
                    class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                @error('email')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-700">New password <span class="font-normal text-slate-400">(optional)</span></label>
                <input id="password" name="password" type="password" autocomplete="new-password"
                    class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                @error('password')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-slate-700">Confirm new password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                    class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">Save changes</button>
                <a href="{{ route('list.users') }}" class="text-sm text-slate-600 hover:text-slate-800">Back to users</a>
            </div>
        </form>
    </div>
@endsection
