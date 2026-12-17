@extends('layouts.app')
@section('title', 'Contracts · '.$types[$type])

@section('content')
    <div class="page-head">
        <div>
            <h1>Service Contractors</h1>
            <p class="muted">{{ auth()->user()->seesOnlyOwnContracts() ? 'Your own contracts and RFPs.' : "Contracts and RFPs of the Division's service contractors." }}</p>
        </div>
        @if (auth()->user()->canManageFiles())
            <div class="page-head__stack">
                <button type="button" class="btn btn--primary" data-modal-open="upload-modal"><x-icon name="plus" /> Add {{ $types[$type] }}</button>
                <button type="button" class="btn btn--red" data-modal-open="restore-modal" title="Bring back a deleted {{ $types[$type] }}">
                    <x-icon name="undo" /> Restore @if ($deletedDocuments->count())<span class="btn__count">{{ $deletedDocuments->count() }}</span>@endif
                </button>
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
        @if ($type === 'rfp')
            <select name="request_type" aria-label="Filter by type">
                <option value="">All types</option>
                @foreach ($requestTypes as $typeKey => $typeLabel)
                    <option value="{{ $typeKey }}" @selected($requestType === $typeKey)>{{ $typeLabel }}</option>
                @endforeach
            </select>
        @endif
        <select name="year" aria-label="Filter by year">
            <option value="">All years</option>
            @foreach ($years as $yearOption)
                <option value="{{ $yearOption }}" @selected((string) $year === (string) $yearOption)>{{ $yearOption }}</option>
            @endforeach
        </select>
        <input type="hidden" name="per_page" value="{{ $perPage }}">
        <button class="btn btn--primary" type="submit">Apply</button>
        @if ($search !== '' || $contractor !== '' || $year !== '' || $requestType !== '')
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
        @include('partials.documents-table', ['documents' => $documents, 'mode' => 'contract', 'showType' => $type === 'rfp', 'periodLabel' => $type === 'rfp' ? 'RFP period' : 'Contract period'])
    </div>
    @if ($documents->total() > 0)
        <div class="list-footer">
            @include('partials.per-page', ['perPage' => $perPage])
            {{ $documents->links() }}
        </div>
    @endif
@endsection

@push('modals')
    @if (auth()->user()->canManageFiles())
        @include('partials.upload-modal', [
            'action' => route('contracts.store', $type),
            'modalTitle' => config('sed.contract_upload_titles')[$type] ?? 'Add File',
            'withContractFields' => true,
            'withRequestType' => $type === 'rfp',
            'requestTypes' => $requestTypes,
            'periodLabel' => $type === 'rfp' ? 'RFP period' : 'Contract period',
            'serviceContractors' => $serviceContractors,
            'positions' => $positions,
        ])

        <div class="modal modal--wide" id="restore-modal" @unless (session('keep_restore_open')) hidden @endunless>
            <div class="modal__backdrop" data-modal-close></div>
            <div class="modal__dialog" role="dialog" aria-modal="true" aria-labelledby="restore-title">
                <div class="modal__head">
                    <h3 id="restore-title">Restore deleted {{ $types[$type] }}</h3>
                    <button type="button" class="icon-btn" data-modal-close aria-label="Close"><x-icon name="x" /></button>
                </div>
                @if ($deletedDocuments->isEmpty())
                    <div class="empty">
                        <x-icon name="file" class="icon icon--xl" />
                        <p><strong>Nothing to restore</strong></p>
                        <p class="muted">Deleted files of this tab will appear here.</p>
                    </div>
                @else
                    <p class="muted small">Restoring puts the file back in the list with its {{ $type === 'rfp' ? 'type, contractor, position, year and RFP period' : 'contractor, position, year and contract period' }}.</p>
                    <ul class="people-list">
                        @foreach ($deletedDocuments as $deleted)
                            <li>
                                <div>
                                    <strong>{{ $deleted->contractor_full_name }}</strong>
                                    <div class="muted small">
                                        {{ $deleted->request_type_label ? $deleted->request_type_label.' · ' : '' }}{{ $deleted->contractor_id_number_label }} · {{ $deleted->position ?? 'No position' }} · {{ $deleted->year }} · {{ $deleted->period_label }}
                                    </div>
                                    <div class="muted small">{{ $deleted->original_name }} · deleted {{ $deleted->deleted_at->format('M d, Y h:i A') }}</div>
                                </div>
                                <form method="POST" action="{{ route('documents.restore', $deleted) }}">
                                    @csrf
                                    <button type="submit" class="btn btn--red btn--sm"><x-icon name="undo" /> Restore</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
        @if (session('keep_restore_open'))
            <script>document.body.classList.add('modal-open');</script>
        @endif
    @endif
@endpush
