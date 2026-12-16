@extends('layouts.app')

@section('title', 'User Access')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">User Access: {{ $user->name }}</h1>
            <p class="text-sm text-slate-600">{{ $user->email }}</p>
        </div>
        <a href="{{ route('edit.users', $user) }}" class="text-sm text-slate-600 hover:text-slate-800">Edit account details</a>
    </div>

    <div class="mt-4 rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700">
        Current role preset:
        <span class="font-medium">{{ $user->roleAssignment?->role?->role_name ?? 'Hand-ticked (no role)' }}</span>
    </div>

    <form method="POST" action="{{ route('update.UserAccess.php', $user) }}" class="mt-6 space-y-4">
        @csrf
        @method('PUT')

        @if ($errors->any())
            <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="space-y-4">
            @include('access._matrix', ['matrix' => $matrix])
        </div>

        <div class="flex flex-wrap items-center gap-4 rounded-lg border border-slate-200 bg-white p-4">
            <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">Save user access</button>
            <span class="text-xs text-slate-500">The Default level (-2) is always kept. Saving hand-ticked levels detaches a role preset and signs the user out if their levels changed.</span>
        </div>
    </form>

    <form method="POST" action="{{ route('apply.UserAccess.php', $user) }}" class="mt-6 rounded-lg border border-slate-200 bg-white p-5">
        @csrf
        <h2 class="text-base font-semibold">Apply role preset</h2>
        <p class="mt-1 text-sm text-slate-600">Applying a role replaces the user's levels with the role's levels. Re-applying identical levels does not sign them out.</p>

        <div class="mt-4 flex flex-wrap items-center gap-3">
            <select name="role_id" required class="rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">Choose a role…</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->role_id }}" @selected($user->roleAssignment?->role_id === $role->role_id)>{{ $role->role_name }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-md border border-indigo-600 px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-50">Apply role</button>
            @if ($roles->isEmpty())
                <span class="text-xs text-slate-500">No roles exist yet. Create one in Role Access.</span>
            @endif
        </div>
    </form>
@endsection
