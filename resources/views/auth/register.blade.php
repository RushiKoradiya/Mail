@extends('layouts.guest')

@section('title', 'Sign up · MailMind')

@section('content')
    <h1>Create an account</h1>

    <form method="POST" action="{{ route('register') }}" class="form">
        @csrf

        <label for="name">Name</label>
        <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
        @error('name')<p class="field-error">{{ $message }}</p>@enderror

        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username">
        @error('email')<p class="field-error">{{ $message }}</p>@enderror

        <label for="password">Password</label>
        <input id="password" type="password" name="password" required autocomplete="new-password">
        @error('password')<p class="field-error">{{ $message }}</p>@enderror

        <label for="password_confirmation">Confirm password</label>
        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">

        <button type="submit" class="button button-primary">Sign up</button>
    </form>

    <p class="muted">New accounts need an admin to approve them before the inbox opens.</p>
    <p class="muted">Already registered? <a href="{{ route('login') }}">Log in</a></p>
@endsection
