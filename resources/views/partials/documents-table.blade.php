{{-- Expects $documents (paginator or collection) and optional $mode: project | contract | mixed --}}
@php
    $mode = $mode ?? 'project';
    $canDelete = auth()->user()->isSuperAdmin();
    $showYear = ($showYear ?? false) && $mode === 'project';
    $showType = ($showType ?? false) && $mode === 'contract';
    $showDocumentType = ($showDocumentType ?? false) && $mode === 'project';
    $periodLabel = $periodLabel ?? 'Contract period';
@endphp
@if ($documents->count())
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                @if ($mode === 'contract')
                    <th class="col-check"><input type="checkbox" data-select-all aria-label="Select all files on this page"></th>
                    @if ($showType)<th><x-sortable column="request" label="Type" default="year" default-direction="desc" /></th>@endif
                    <th><x-sortable column="contractor" label="Service Contractor" default="year" default-direction="desc" /></th>
                    <th><x-sortable column="id" label="ID Number" default="year" default-direction="desc" /></th>
                    <th><x-sortable column="position" label="Position" default="year" default-direction="desc" /></th>
                    <th><x-sortable column="year" label="Year" default="year" default-direction="desc" /></th>
                    <th><x-sortable column="period" label="{{ $periodLabel }}" default="year" default-direction="desc" /></th>
                @else
                    <th>File</th>
                    @if ($showYear)<th>PPMP Year</th>@endif
                    @if ($showDocumentType)<th>Type of Document</th>@endif
                @endif
                @if ($mode === 'mixed')<th>Location</th>@endif
                @if ($mode === 'contract')
                    <th><x-sortable column="size" label="Size" default="year" default-direction="desc" /></th>
                    <th><x-sortable column="added" label="Added" default="year" default-direction="desc" /></th>
                    <th><x-sortable column="by" label="By" default="year" default-direction="desc" /></th>
                @else
                    <th>Size</th>
                    <th>Added</th>
                    <th>By</th>
                @endif
                <th class="text-right">Actions</th>
            </tr>
            </thead>
            <tbody>
            @foreach ($documents as $document)
                <tr>
                    @if ($mode === 'contract')
                        <td class="col-check"><input type="checkbox" name="ids[]" value="{{ $document->id }}" form="zip-form" data-select-item aria-label="Select {{ $document->contractor_full_name }}, {{ $document->year }}"></td>
                        @if ($showType)
                            <td class="nowrap">
                                @if ($document->request_type)<span class="badge badge--request-{{ $document->request_type }}">{{ $document->request_type_label }}</span>@else<span class="muted">—</span>@endif
                            </td>
                        @endif
                        <td><strong>{{ $document->contractor_full_name }}</strong></td>
                        <td class="nowrap">{{ $document->contractor_id_number_label }}</td>
                        <td>{{ $document->position ?? '—' }}</td>
                        <td>{{ $document->year }}</td>
                        <td class="nowrap">{{ $document->period_label }}</td>
                    @else
                        <td>
                            <div class="file-cell">
                                <span class="ext ext--{{ $document->extension }}">{{ strtoupper($document->extension) }}</span>
                                <div>
                                    <div class="file-title">{{ $document->title }}</div>
                                    <div class="muted small">{{ $document->original_name }}</div>
                                </div>
                            </div>
                        </td>
                        @if ($showYear)<td class="nowrap">{{ $document->year ?? '—' }}</td>@endif
                        @if ($showDocumentType)
                            <td class="nowrap">
                                @if ($document->document_type)<span class="badge badge--doctype" title="{{ $document->document_type_label }}">{{ $document->document_type }}</span>@else<span class="muted">—</span>@endif
                            </td>
                        @endif
                    @endif
                    @if ($mode === 'mixed')
                        <td>{{ $document->location_label }}</td>
                    @endif
                    <td class="nowrap">{{ $document->readable_size }}</td>
                    <td class="nowrap">{{ $document->created_at->format('M d, Y') }}</td>
                    <td>{{ $document->uploader?->display_name ?? '—' }}</td>
                    <td>
                        <div class="actions">
                            <button type="button" class="btn {{ $mode === 'contract' ? 'btn--preview' : 'btn--ghost' }} btn--sm" data-preview
                                    data-url="{{ route('documents.preview', $document) }}"
                                    data-download="{{ route('documents.download', $document) }}"
                                    data-name="{{ $document->original_name }}"
                                    data-ext="{{ $document->extension }}">
                                <x-icon name="eye" /> Preview
                            </button>
                            <a class="btn {{ $mode === 'contract' ? 'btn--download' : 'btn--ghost' }} btn--sm" href="{{ route('documents.download', $document) }}"><x-icon name="download" /> Download</a>
                            @if ($canDelete)
                                <form method="POST" action="{{ route('documents.destroy', $document) }}" data-confirm="Delete “{{ $document->title }}”? This cannot be undone.">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn--danger btn--sm" aria-label="Delete"><x-icon name="trash" /></button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@else
    <div class="empty">
        <x-icon name="file" class="icon icon--xl" />
        <p><strong>No files found</strong></p>
        <p class="muted">Nothing here yet, or nothing matches your search.</p>
    </div>
@endif
