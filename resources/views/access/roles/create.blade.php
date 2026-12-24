@extends('layouts.app')

@section('title', 'Add role')

@section('content')
    <div class="max-w-xl">
        <h1 class="text-2xl font-semibold">Add role</h1>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">A role is a live preset: editing its levels propagates to every user assigned to it. New roles start with the Default level.</p>

        <form method="POST" action="{{ route('create.RoleAccess.php') }}" class="mt-6 space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            @csrf

            <div>
                <label for="role_name" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Role name</label>
                <input id="role_name" name="role_name" type="text" value="{{ old('role_name') }}" required maxlength="100"
                    class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100 dark:placeholder:text-slate-500">
                @error('role_name')
                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="role_description" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Description <span class="font-normal text-slate-400 dark:text-slate-500">(optional)</span></label>
                <input id="role_description" name="role_description" type="text" value="{{ old('role_description') }}"
                    class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-100 dark:placeholder:text-slate-500">
                @error('role_description')
                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-400">Create role</button>
                <a href="{{ route('list.RoleAccess.php') }}" class="text-sm text-slate-600 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200">Cancel</a>
            </div>
        </form>
    </div>
@endsection
