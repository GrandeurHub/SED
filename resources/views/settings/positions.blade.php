@extends('layouts.app')
@section('title', 'Settings · Add Position')

@section('content')
    <div class="page-head">
        <div>
            <h1>Add Position</h1>
            <p class="muted">Positions appear in the Position dropdown when adding a Contract or an RFP (Request for Personnel). Removing a position does not change files that already use it.</p>
        </div>
    </div>

    @include('settings._tabs')

    <div class="card settings-card">
        <form method="POST" action="{{ route('settings.positions.store') }}" class="people-add">
            @csrf
            <input type="text" name="name" maxlength="100" required placeholder="Position name, e.g. Research Assistant" aria-label="New position" value="{{ old('name') }}">
            <button type="submit" class="btn btn--primary"><x-icon name="plus" /> Add</button>
        </form>

        <h4 class="people-heading">Positions <span class="muted small">· {{ count($positions) }}</span></h4>
        @if (count($positions))
            <ul class="people-list">
                @foreach ($positions as $position)
                    @php $inUse = $usage[$position->name] ?? 0; @endphp
                    <li>
                        <div>
                            <strong>{{ $position->name }}</strong>
                            <div class="muted small">{{ $inUse ? $inUse.' '.\Illuminate\Support\Str::plural('file', $inUse) : 'Not used yet' }}</div>
                        </div>
                        <form method="POST" action="{{ route('settings.positions.destroy', $position) }}"
                              data-confirm="Remove “{{ $position->name }}” from the positions?{{ $inUse ? ' Files that already use it keep it.' : '' }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn--danger btn--sm" aria-label="Remove {{ $position->name }}"><x-icon name="trash" /></button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="muted small">No positions yet. Add the positions that can be chosen when uploading.</p>
        @endif
    </div>
@endsection
