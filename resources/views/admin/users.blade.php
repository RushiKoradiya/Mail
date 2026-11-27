@extends('layouts.app')

@section('title', 'Users · MailMind')

@section('content')
    <main class="page">
        <h1>Users</h1>
        <p class="muted">Pending accounts are listed first. Accounts in ADMIN_EMAILS are always approved.</p>

        <div class="table-scroll">
            <table class="table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Signed up</th>
                        <th>Status</th>
                        <th><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->created_at->format('d M Y') }}</td>
                            <td>
                                @if ($user->is_admin)
                                    <span class="tag tag-admin">Admin</span>
                                @elseif ($user->isApproved())
                                    <span class="tag tag-approved">Approved</span>
                                @else
                                    <span class="tag tag-pending">Pending</span>
                                @endif
                            </td>
                            <td class="table-actions">
                                @if (! $user->isApproved())
                                    <form method="POST" action="{{ route('admin.users.approve', $user) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="button button-primary button-small">Approve</button>
                                    </form>
                                @elseif (! $user->is(auth()->user()) && ! $user->isListedAsAdmin())
                                    <form method="POST" action="{{ route('admin.users.revoke', $user) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="button button-danger button-small">Revoke</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $users->links('components.pagination') }}
    </main>
@endsection
