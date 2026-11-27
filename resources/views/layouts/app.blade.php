<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'MailMind')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <header class="topbar">
        <a href="{{ route('mailbox') }}" class="brand">MailMind</a>

        @auth
            <nav class="topbar-nav">
                @if (auth()->user()->isApproved())
                    <a href="{{ route('mailbox') }}" @class(['active' => request()->routeIs('mailbox')])>Inbox</a>
                @endif
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.users.index') }}" @class(['active' => request()->routeIs('admin.*')])>Users</a>
                @endif
            </nav>

            <div class="topbar-user">
                <span class="muted">{{ auth()->user()->email }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="button button-ghost">Log out</button>
                </form>
            </div>
        @endauth
    </header>

    @if (session('status'))
        <div class="flash flash-success">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="flash flash-error">{{ $errors->first() }}</div>
    @endif

    @yield('content')

    @stack('scripts')
</body>
</html>
