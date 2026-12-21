@extends('layouts.app')
@section('title', 'Settings · Project Titles')

@section('content')
    <div class="page-head">
        <div>
            <h1>Project Titles</h1>
            <p class="muted">The code and title shown in Project Management. The code and the title of a project can both be edited. If you change a code, its files and the accounts that can open it move to the new code.</p>
        </div>
    </div>

    @include('settings._tabs')

    <div class="card settings-card settings-card--wide">
        <form method="POST" action="{{ route('settings.projects.store') }}" class="people-add project-add">
            @csrf
            <input type="text" name="code" maxlength="20" required placeholder="Project code, e.g. TSE-400-000" aria-label="Project code" value="{{ old('code') }}">
            <input type="text" name="title" maxlength="255" required placeholder="Project title" aria-label="Project title" value="{{ old('title') }}">
            <button type="submit" class="btn btn--primary"><x-icon name="plus" /> Save</button>
        </form>

        <h4 class="people-heading">Projects <span class="muted small">· {{ count($projects) }}</span></h4>
        @if (count($projects))
            <ul class="people-list project-list">
                @foreach ($projects as $project)
                    @php $inUse = $usage[$project->code] ?? 0; @endphp
                    <li>
                        <form method="POST" action="{{ route('settings.projects.update', $project) }}" class="project-list__form">
                            @csrf
                            @method('PUT')
                            <input type="text" name="code" maxlength="20" required value="{{ $project->code }}" class="project-list__code-input" aria-label="Code of {{ $project->code }}">
                            <textarea name="title" maxlength="255" required rows="1" data-autogrow aria-label="Title of {{ $project->code }}">{{ $project->title }}</textarea>
                            <button type="submit" class="btn btn--ghost btn--sm"><x-icon name="edit" /> Save</button>
                        </form>
                        <span class="muted small project-list__files">{{ $inUse ? $inUse.' '.\Illuminate\Support\Str::plural('file', $inUse) : 'No files yet' }}</span>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="muted small">No projects yet. Add a project code and its title above.</p>
        @endif
    </div>
@endsection
