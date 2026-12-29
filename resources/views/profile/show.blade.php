@extends('layouts.app')
@section('title', 'My Profile')

@section('content')
    <div class="page-head">
        <div><h1>My Profile</h1><p class="muted">Your account details and profile photo. Hover over your photo to change it.</p></div>
    </div>

    <div class="card">
        <div class="profile">
            {{-- Hover the photo and click the camera to choose a new one; it is saved as soon as it is chosen. --}}
            <div class="avatar-edit">
                <x-avatar :user="$user" class="avatar avatar--lg" />
                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="avatar-edit__form" data-avatar-form>
                    @csrf
                    <label class="avatar-edit__camera" title="Change profile photo">
                        <x-icon name="camera" />
                        <span class="sr-only">Change profile photo</span>
                        <input type="file" name="avatar" accept="image/png,image/jpeg,image/webp,image/gif" data-avatar-input data-crop-avatar data-max-kb="2048">
                    </label>
                </form>
                @if ($user->avatar_path)
                    <form method="POST" action="{{ route('profile.update') }}" class="avatar-edit__form" data-confirm="Remove your profile photo?">
                        @csrf
                        <input type="hidden" name="remove_avatar" value="1">
                        <button type="submit" class="avatar-edit__remove" title="Remove photo" aria-label="Remove photo"><x-icon name="trash" /></button>
                    </form>
                @endif
            </div>
            <div class="profile__info">
                <h2>{{ $user->name }}</h2>
                <div class="muted">{{ $user->email }}</div>
                <span class="badge badge--role-{{ $user->role }}">{{ $user->roleLabel() }}</span>
            </div>
        </div>

        @if ($idNumber || $lastContract || $position || $canEditPosition)
            <dl class="profile__details">
                <div><dt>ID Number</dt><dd>{{ $idNumber ?: '—' }}</dd></div>
                <div>
                    <dt>Current Position</dt>
                    @if ($canEditPosition)
                        <dd>
                            <form method="POST" action="{{ route('profile.position') }}" class="position-edit">
                                @csrf
                                <select name="position" aria-label="Current position">
                                    <option value="">— Not set —</option>
                                    @foreach ($positions as $positionOption)
                                        <option value="{{ $positionOption }}" @selected($position === $positionOption)>{{ $positionOption }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn--primary btn--sm">Save</button>
                            </form>
                            @if (empty($positions))
                                <small class="muted">No positions yet. Add them under Settings → Add Position.</small>
                            @endif
                        </dd>
                    @else
                        <dd>{{ $position ?: '—' }}</dd>
                    @endif
                </div>
            </dl>
            @if ($lastContract)
                <p class="muted small">Based on your latest {{ $contractTypes[$lastContract->category] ?? 'contract' }} ({{ $lastContract->period_label }}, {{ $lastContract->year }}).</p>
            @elseif ($canEditPosition)
                <p class="muted small">No contract on record, so the position is set here. Once a contract is uploaded for this account, its position is used instead.</p>
            @else
                <p class="muted small">No contract on record yet.</p>
            @endif
        @endif

        @if ($contracts->count())
            <h3 class="profile__heading">Contracts <span class="muted small">· {{ $contracts->count() }}</span></h3>
            <div class="table-wrap">
                <table class="table profile__contracts">
                    <thead><tr><th>Position</th><th>Duration</th></tr></thead>
                    <tbody>
                        @foreach ($contracts as $contract)
                            <tr>
                                <td>{{ $contract->position ?? '—' }}</td>
                                <td class="nowrap">{{ $contract->period_label }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
