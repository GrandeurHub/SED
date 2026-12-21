{{-- Expects $action and optional $modalTitle, $withContractFields, $withRequestType, $requestTypes, $periodLabel, $withPpmpFields, $withTitleField, $withLegalFields, $serviceContractors, $positions --}}
@php
    $withContractFields = $withContractFields ?? false;
    $withPpmpFields = $withPpmpFields ?? false;
    $withTitleField = $withTitleField ?? false;   // Proposal and Reports
    $withLegalFields = $withLegalFields ?? false; // Type of Document (MOA, LOA, MOU)
    $singleFile = $withPpmpFields || $withTitleField;
    $withRequestType = ($withRequestType ?? false) && $withContractFields;
    $requestTypes = $requestTypes ?? [];
    $periodLabel = $periodLabel ?? 'Contract period';
    // On an RFP the service contractor is only for a Renewal or a Replacement.
    $needsContractor = ['renewal', 'replacement'];
    $contractorOn = ! $withRequestType || in_array(old('request_type'), $needsContractor, true);
    $modalTitle = $modalTitle ?? 'Add File';
@endphp
<div class="modal" id="upload-modal" hidden>
    <div class="modal__backdrop" data-modal-close></div>
    <div class="modal__dialog" role="dialog" aria-modal="true" aria-labelledby="upload-title">
        <div class="modal__head">
            <h3 id="upload-title">{{ $modalTitle }}</h3>
            <button type="button" class="icon-btn" data-modal-close aria-label="Close"><x-icon name="x" /></button>
        </div>
        <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="form">
            @csrf
            @if ($withContractFields)
                @if ($withRequestType)
                    <label class="field">
                        <span>Type</span>
                        <select name="request_type" required data-request-type data-needs-contractor="{{ implode(',', $needsContractor) }}">
                            <option value="">— Select type —</option>
                            @foreach ($requestTypes as $typeKey => $typeLabel)
                                <option value="{{ $typeKey }}" @selected(old('request_type') === $typeKey)>{{ $typeLabel }}</option>
                            @endforeach
                        </select>
                        <small class="muted">Renewal and Replacement are for a service contractor. A New Vacancy has no contractor yet.</small>
                    </label>
                @endif
                <label class="field">
                    <span>Service contractor</span>
                    <select name="contractor_user_id" data-contractor-select @if ($contractorOn) required @else disabled @endif>
                        <option value="">— Select service contractor —</option>
                        @foreach (($serviceContractors ?? []) as $serviceContractor)
                            <option value="{{ $serviceContractor->id }}" @selected((string) old('contractor_user_id') === (string) $serviceContractor->id)>{{ $serviceContractor->contractor_label }}</option>
                        @endforeach
                    </select>
                    @if (empty($serviceContractors) || count($serviceContractors) === 0)
                        <small class="muted">No service contractors yet. A contractor needs an account with an ID number (Account Management).</small>
                    @else
                        <small class="muted">Only people with an account and an ID number are listed.</small>
                    @endif
                </label>
                <label class="field">
                    <span>Position</span>
                    <select name="position">
                        <option value="">— Select position —</option>
                        @foreach (($positions ?? []) as $positionOption)
                            <option value="{{ $positionOption }}" @selected(old('position') === $positionOption)>{{ $positionOption }}</option>
                        @endforeach
                    </select>
                    @if (empty($positions))
                        <small class="muted">No positions yet. Add them under Settings.</small>
                    @endif
                </label>
                <div class="form__row">
                    <label class="field">
                        <span>Year</span>
                        <input type="number" name="year" min="1990" max="2100" required value="{{ old('year', now()->year) }}" data-period-year>
                    </label>
                </div>
                <div class="form__row">
                    <label class="field">
                        <span>{{ $periodLabel }} — From</span>
                        <input type="date" name="period_from" required value="{{ old('period_from') }}" data-period-from>
                    </label>
                    <label class="field">
                        <span>{{ $periodLabel }} — To</span>
                        <input type="date" name="period_to" required value="{{ old('period_to') }}" data-period-to>
                    </label>
                </div>
                <p class="muted small">Pick the month and day on the calendar. The calendar only allows dates within the year above.</p>
            @endif
            @if ($withLegalFields)
                <label class="field">
                    <span>Type of Document</span>
                    <select name="document_type" required>
                        <option value="">— Select type of document —</option>
                        @foreach (config('sed.legal_types') as $typeCode => $typeLabel)
                            <option value="{{ $typeCode }}" @selected(old('document_type') === $typeCode)>{{ $typeLabel }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
            @if ($withTitleField)
                <label class="field">
                    <span>Title</span>
                    <input type="text" name="title" maxlength="255" required placeholder="Title of the file" value="{{ old('title') }}">
                </label>
            @endif
            @if ($withPpmpFields)
                <label class="field">
                    <span>Title</span>
                    <input type="text" name="title" maxlength="255" required placeholder="PPMP title" value="{{ old('title') }}">
                </label>
                <div class="form__row">
                    <label class="field">
                        <span>PPMP Year</span>
                        <input type="number" name="year" min="1990" max="2100" required value="{{ old('year', now()->year) }}">
                    </label>
                </div>
            @endif
            <label class="field">
                <span>{{ $singleFile ? 'File' : 'Files' }} <small class="muted">(PDF, Word or Excel — up to {{ round(config('sed.max_upload_kilobytes') / 1024) }} MB each)</small></span>
                <input type="file" name="files[]" @unless ($singleFile) multiple @endunless required accept=".pdf,.doc,.docx,.xls,.xlsx">
            </label>
            <div class="modal__foot">
                <button type="button" class="btn btn--ghost" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn--primary"><x-icon name="upload" /> Upload</button>
            </div>
        </form>
    </div>
</div>
