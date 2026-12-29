@extends('layouts.app')
@section('title', 'Inactive accounts')

@section('content')
    <div class="page-head">
        <div><h1>Inactive Accounts</h1><p class="muted">Deleted accounts. Restore one to let that person log in again.</p></div>
    </div>

    <div class="tabs">
        <a href="{{ route('accounts.index') }}" class="tab">Active accounts</a>
        <a href="{{ route('accounts.inactive') }}" class="tab tab--danger is-active">Inactive accounts <span class="tab__count">{{ $users->count() }}</span></a>
    </div>

    <div class="card card--flush">
        @if ($users->count())
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Deactivated</th><th class="text-right">Actions</th></tr></thead>
                    <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td><div class="file-cell"><x-avatar :user="$user" /><button type="button" class="link-btn file-title" data-account-profile="{{ route('accounts.profile', $user) }}" title="View profile">{{ $user->name }}</button>@if ($user->id_number)<span class="muted small">{{ $user->id_number }}</span>@endif</div></td>
                            <td>{{ $user->email }}</td>
                            <td><span class="badge badge--role-{{ $user->role }}">{{ $user->roleLabel() }}</span></td>
                            <td class="nowrap">{{ $user->deleted_at->format('M d, Y') }}</td>
                            <td>
                                <div class="actions">
                                    @if (auth()->user()->canManageAccount($user))
                                        <form method="POST" action="{{ route('accounts.restore', $user) }}" data-confirm="Restore the account of {{ $user->name }}?">
                                            @csrf
                                            <button type="submit" class="btn btn--primary btn--sm"><x-icon name="undo" /> Restore</button>
                                        </form>
                                    @else
                                        <span class="muted small">View only</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="empty">
                <x-icon name="users" class="icon icon--xl" />
                <p><strong>No inactive accounts</strong></p>
                <p class="muted">Deleted accounts will appear here.</p>
            </div>
        @endif
    </div>
@endsection

@push('modals')
    @include('accounts._profile-modal')
@endpush
