<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Home') — {{ config('app.name', 'UAC') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-4 px-4 py-3">
            <a href="{{ route('view.Home.php') }}" class="text-lg font-semibold tracking-tight text-indigo-700">
                {{ config('app.name', 'UAC') }}
            </a>

            @auth
                <nav class="flex flex-wrap items-center gap-1 text-sm">
                    <a href="{{ route('view.Home.php') }}" class="rounded-md px-3 py-1.5 text-slate-700 hover:bg-slate-100">Home</a>
                    @if ($nav['users'] ?? false)
                        <a href="{{ route('list.users') }}" class="rounded-md px-3 py-1.5 text-slate-700 hover:bg-slate-100">Users</a>
                    @endif
                    @if ($nav['user_access'] ?? false)
                        <a href="{{ route('list.UserAccess.php') }}" class="rounded-md px-3 py-1.5 text-slate-700 hover:bg-slate-100">User Access</a>
                    @endif
                    @if ($nav['role_access'] ?? false)
                        <a href="{{ route('list.RoleAccess.php') }}" class="rounded-md px-3 py-1.5 text-slate-700 hover:bg-slate-100">Role Access</a>
                    @endif
                </nav>

                <div class="ms-auto flex items-center gap-3 text-sm">
                    <span class="text-slate-600">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-md border border-slate-300 px-3 py-1.5 text-slate-700 hover:bg-slate-100">
                            Log out
                        </button>
                    </form>
                </div>
            @endauth
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8">
        @if (session('status'))
            <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                {{ session('error') }}
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
