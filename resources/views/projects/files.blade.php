@extends('layouts.app')
@section('title', 'Projects · '.$categories[$category])

@section('content')
    <div class="page-head">
        <div>
            <h1>Project Management</h1>
            <p class="muted">{{ $code }} | {{ $projects[$code] }}</p>
        </div>
        @if (auth()->user()->canManageFiles())
            <button type="button" class="btn btn--primary" data-modal-open="upload-modal"><x-icon name="plus" /> Add {{ $categories[$category] }}</button>
        @endif
    </div>

    <div class="toolbar project-picker">
        <label class="project-picker__label" for="project-select">Project</label>
        <select id="project-select" data-nav-select aria-label="Choose a project">
            @foreach ($projects as $projectCode => $projectName)
                <option value="{{ route('projects.files', [$projectCode, $category]) }}" @selected($projectCode === $code)>{{ $projectCode }} | {{ $projectName }}</option>
            @endforeach
        </select>
    </div>

    <div class="tabs">
        @foreach ($categories as $slug => $label)
            <a href="{{ route('projects.files', [$code, $slug]) }}" class="tab {{ $slug === $category ? 'is-active' : '' }}">{{ $label }}</a>
        @endforeach
    </div>

    <form method="GET" class="toolbar" action="{{ route('projects.files', [$code, $category]) }}">
        <div class="search">
            <x-icon name="search" />
            <input type="search" name="q" value="{{ $search }}" placeholder="{{ $category === 'ppmp' ? 'Search by title, year or file name…' : ($category === 'legal' ? 'Search by title, type or file name…' : 'Search by title or file name…') }}">
        </div>
        <button class="btn btn--primary" type="submit">Apply</button>
        @if ($search !== '')<a class="btn btn--ghost" href="{{ route('projects.files', [$code, $category]) }}">Reset</a>@endif
    </form>

    <div class="card card--flush">
        @include('partials.documents-table', ['documents' => $documents, 'mode' => 'project', 'showYear' => $category === 'ppmp', 'showDocumentType' => $category === 'legal'])
    </div>
    {{ $documents->links() }}
@endsection

@push('modals')
    @if (auth()->user()->canManageFiles())
        @include('partials.upload-modal', [
            'action' => route('projects.files.store', [$code, $category]),
            'modalTitle' => $category === 'ppmp' ? 'Add PPMP' : 'Add File',
            'withPpmpFields' => $category === 'ppmp',
            'withTitleField' => in_array($category, ['proposal', 'reports'], true),
            'withLegalFields' => $category === 'legal',
        ])
    @endif
@endpush
