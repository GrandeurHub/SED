@extends('layouts.app')
@section('title', 'Contracts · '.$types[$type])

@section('content')
    <div class="page-head">
        <div>
            <h1>Service Contractors</h1>
            <p class="muted">{{ auth()->user()->seesOnlyOwnContracts() ? 'Your own contracts and RFPs.' : "Contracts and RFPs of the Division's service contractors." }}</p>
        </div>
        @if (auth()->user()->canManageFiles())
            <div class="page-head__actions">
                <button type="button" class="btn btn--primary" data-modal-open="upload-modal"><x-icon name="plus" /> Add {{ $types[$type] }}</button>
            </div>
        @endif
    </div>

    <div class="tabs">
        @foreach ($types as $slug => $label)
            <a href="{{ route('contracts.index', $slug) }}" class="tab {{ $slug === $type ? 'is-active' : '' }}">{{ $label }}</a>
        @endforeach
    </div>

    <form method="GET" class="toolbar toolbar--filters" action="{{ route('contracts.index', $type) }}">
        <div class="search">
            <x-icon name="search" />
            <input type="search" name="q" value="{{ $search }}" placeholder="Search by contractor name or ID number…">
        </div>
        @if ($canFilterContractor)
            <select name="contractor" aria-label="Filter by contractor name">
                <option value="">All contractors</option>
                @foreach ($contractors as $contractorOption)
                    <option value="{{ $contractorOption->id }}" @selected($contractor === (string) $contractorOption->id)>{{ $contractorOption->contractor_label }}</option>
                @endforeach
            </select>
        @endif
        <select name="year" aria-label="Filter by year">
            <option value="">All years</option>
            @foreach ($years as $yearOption)
                <option value="{{ $yearOption }}" @selected((string) $year === (string) $yearOption)>{{ $yearOption }}</option>
            @endforeach
        </select>
        <button class="btn btn--primary" type="submit">Apply</button>
        @if ($search !== '' || $contractor !== '' || $year !== '')
            <a class="btn btn--ghost" href="{{ route('contracts.index', $type) }}">Reset</a>
        @endif
    </form>

    @if ($documents->count())
        <form id="zip-form" method="POST" action="{{ route('contracts.download', $type) }}" class="selection-bar" data-zip-form>
            @csrf
            <span class="muted small" data-selected-count>Tick the files you want, or use the top checkbox to select all on this page.</span>
            <button type="submit" class="btn btn--download btn--sm" data-zip-button disabled><x-icon name="download" /> Download selected (ZIP)</button>
        </form>
    @endif

    <div class="card card--flush">
        @include('partials.documents-table', ['documents' => $documents, 'mode' => 'contract'])
    </div>
    {{ $documents->links() }}
@endsection

@push('modals')
    @if (auth()->user()->canManageFiles())
        @include('partials.upload-modal', [
            'action' => route('contracts.store', $type),
            'modalTitle' => config('sed.contract_upload_titles')[$type] ?? 'Add File',
            'withContractFields' => true,
            'serviceContractors' => $serviceContractors,
            'positions' => $positions,
        ])
    @endif
@endpush
