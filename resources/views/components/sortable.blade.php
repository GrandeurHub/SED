@props(['column', 'label'])
@php
    $isActive = request('sort', 'item_name') === $column;
    $currentDirection = request('direction') === 'desc' ? 'desc' : 'asc';
    $nextDirection = $isActive && $currentDirection === 'asc' ? 'desc' : 'asc';
    $url = request()->fullUrlWithQuery(['sort' => $column, 'direction' => $nextDirection, 'page' => null]);
@endphp
<a href="{{ $url }}" class="sortable {{ $isActive ? 'is-active' : '' }}">{{ $label }}@if ($isActive)<span class="sortable__arrow">{{ $currentDirection === 'asc' ? '▲' : '▼' }}</span>@endif</a>
