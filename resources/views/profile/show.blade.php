@extends('layouts.app')
@section('title', 'My Profile')

@section('content')
    <div class="page-head">
        <div><h1>My Profile</h1><p class="muted">Your account details and profile photo.</p></div>
    </div>

    <div class="card">
        <div class="profile">
            <x-avatar :user="$user" class="avatar avatar--lg" />
            <div class="profile__info">
                <h2>{{ $user->name }}</h2>
                <div class="muted">{{ $user->email }}</div>
                <span class="badge badge--role-{{ $user->role }}">{{ $user->roleLabel() }}</span>
            </div>
        </div>

        @if ($idNumber || $lastContract)
            <dl class="profile__details">
                <div><dt>ID Number</dt><dd>{{ $idNumber ?: '—' }}</dd></div>
                <div><dt>Current Position</dt><dd>{{ $position ?: '—' }}</dd></div>
            </dl>
            @if ($lastContract)
                <p class="muted small">Based on your latest {{ $contractTypes[$lastContract->category] ?? 'contract' }} ({{ $lastContract->period_label }}, {{ $lastContract->year }}).</p>
            @else
                <p class="muted small">No contract on record yet.</p>
            @endif
        @endif

        <div class="profile__forms">
            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="form">
                @csrf
                <label class="field">
                    <span>Upload a new photo <small class="muted">(JPG, PNG, WebP or GIF, up to 2 MB)</small></span>
                    <input type="file" name="avatar" accept="image/png,image/jpeg,image/webp,image/gif" required>
                </label>
                <div><button type="submit" class="btn btn--primary"><x-icon name="upload" /> Save photo</button></div>
            </form>

            @if ($user->avatar_path)
                <form method="POST" action="{{ route('profile.update') }}" data-confirm="Remove your profile photo?">
                    @csrf
                    <input type="hidden" name="remove_avatar" value="1">
                    <button type="submit" class="btn btn--danger btn--sm"><x-icon name="trash" /> Remove photo</button>
                </form>
            @endif
        </div>
    </div>
@endsection
