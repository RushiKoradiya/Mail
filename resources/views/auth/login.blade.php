@extends('layouts.guest')

@section('title', 'Log in · MailMind')

@section('content')
    <h1>Log in</h1>

    <form method="POST" action="{{ route('login') }}" class="form">
        @csrf

        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        @error('email')<p class="field-error">{{ $message }}</p>@enderror

        <label for="password">Password</label>
        <input id="password" type="password" name="password" required autocomplete="current-password">

        <label class="checkbox">
            <input type="checkbox" name="remember" value="1"> Remember me
        </label>

        <button type="submit" class="button button-primary">Log in</button>
    </form>

    <p class="muted">No account yet? <a href="{{ route('register') }}">Sign up</a></p>
@endsection
