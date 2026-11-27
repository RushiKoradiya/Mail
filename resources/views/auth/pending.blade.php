@extends('layouts.guest')

@section('title', 'Pending approval · MailMind')

@section('content')
    <h1>Pending approval</h1>

    <p>Thanks for signing up, {{ auth()->user()->name }}. An admin has to approve your account before you can connect Gmail.</p>
    <p class="muted">This page will let you in once that happens. Refresh it later.</p>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="button button-ghost">Log out</button>
    </form>
@endsection
