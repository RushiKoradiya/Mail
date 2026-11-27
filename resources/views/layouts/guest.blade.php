<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'MailMind')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="guest">
    <main class="guest-card">
        <a href="{{ route('login') }}" class="brand brand-large">MailMind</a>
        @yield('content')
    </main>
</body>
</html>
