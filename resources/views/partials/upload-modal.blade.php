{{-- Expects $action and optional $withContractFields, $contractors --}}
@php $withContractFields = $withContractFields ?? false; @endphp
<div class="modal" id="upload-modal" hidden>
    <div class="modal__backdrop" data-modal-close></div>
    <div class="modal__dialog" role="dialog" aria-modal="true" aria-labelledby="upload-title">
        <div class="modal__head">
            <h3 id="upload-title">Add files</h3>
            <button type="button" class="icon-btn" data-modal-close aria-label="Close"><x-icon name="x" /></button>
        </div>
        <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="form">
            @csrf
            @if ($withContractFields)
                <label class="field">
                    <span>Service contractor name</span>
                    <input type="text" name="contractor_name" list="contractor-options" required maxlength="255" value="{{ old('contractor_name') }}">
                    <datalist id="contractor-options">
                        @foreach (($contractors ?? []) as $contractorName)
                            <option value="{{ $contractorName }}"></option>
                        @endforeach
                    </datalist>
                </label>
                <div class="form__row">
                    <label class="field">
                        <span>Year</span>
                        <input type="number" name="year" min="1990" max="2100" required value="{{ old('year', now()->year) }}" data-period-year>
                    </label>
                </div>
                <div class="form__row">
                    <label class="field">
                        <span>Contract period — From</span>
                        <input type="date" name="period_from" required value="{{ old('period_from') }}" data-period-from>
                    </label>
                    <label class="field">
                        <span>Contract period — To</span>
                        <input type="date" name="period_to" required value="{{ old('period_to') }}" data-period-to>
                    </label>
                </div>
                <p class="muted small">Pick the month and day on the calendar. The calendar only allows dates within the year above.</p>
            @endif
            <label class="field">
                <span>Files <small class="muted">(PDF, Word or Excel — up to {{ round(config('sed.max_upload_kilobytes') / 1024) }} MB each)</small></span>
                <input type="file" name="files[]" multiple required accept=".pdf,.doc,.docx,.xls,.xlsx">
            </label>
            <div class="modal__foot">
                <button type="button" class="btn btn--ghost" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn--primary"><x-icon name="upload" /> Upload</button>
            </div>
        </form>
    </div>
</div>
