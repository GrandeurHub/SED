@props(['column', 'label', 'default' => 'item_name', 'defaultDirection' => 'asc'])
@php
    $isActive = request('sort', $default) === $column;
    // Without a sort in the address the list is in its default order, so the arrow shows that order.
    $currentDirection = request()->has('sort')
        ? (request('direction') === 'desc' ? 'desc' : 'asc')
        : $defaultDirection;
    $nextDirection = $isActive && $currentDirection === 'asc' ? 'desc' : 'asc';
    $url = request()->fullUrlWithQuery(['sort' => $column, 'direction' => $nextDirection, 'page' => null]);
@endphp
<a href="{{ $url }}" class="sortable {{ $isActive ? 'is-active' : '' }}">{{ $label }}@if ($isActive)<span class="sortable__arrow">{{ $currentDirection === 'asc' ? '▲' : '▼' }}</span>@endif</a>
