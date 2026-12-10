@extends('layouts.app')
@section('title', 'Projects')

@section('content')
    <div class="page-head">
        <div><h1>Projects</h1><p class="muted">Choose a project code to open its documents.</p></div>
    </div>
    <div class="grid grid--cards">
        @foreach ($projects as $projectCode)
            <a class="card card--link" href="{{ route('projects.show', $projectCode) }}">
                <span class="card__icon"><x-icon name="folder" /></span>
                <div class="card__title">{{ $projectCode }}</div>
                <div class="muted">{{ $counts->get($projectCode, 0) }} file(s)</div>
            </a>
        @endforeach
    </div>
@endsection
