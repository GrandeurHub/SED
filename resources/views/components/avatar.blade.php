@props(['user'])
@php
    // Small avatars use the 96 px copy and the big profile picture the 256 px copy (about twice the size shown,
    // so they stay sharp on high-resolution screens).
    $avatarSize = str_contains((string) $attributes->get('class'), 'avatar--lg') ? 256 : 96;
@endphp
@if ($user->avatar_path)
    <img {{ $attributes->merge(['class' => 'avatar']) }} src="{{ route('avatars.show', $user) }}?s={{ $avatarSize }}&amp;v={{ $user->updated_at?->timestamp }}" alt="{{ $user->name }}" width="{{ $avatarSize === 256 ? 96 : 34 }}" height="{{ $avatarSize === 256 ? 96 : 34 }}" decoding="async">
@else
    <span {{ $attributes->merge(['class' => 'avatar']) }}>{{ $user->initials() }}</span>
@endif
