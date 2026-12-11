@props(['user'])
@if ($user->avatar_path)
    <img {{ $attributes->merge(['class' => 'avatar']) }} src="{{ route('avatars.show', $user) }}?v={{ $user->updated_at?->timestamp }}" alt="{{ $user->name }}">
@else
    <span {{ $attributes->merge(['class' => 'avatar']) }}>{{ $user->initials() }}</span>
@endif
