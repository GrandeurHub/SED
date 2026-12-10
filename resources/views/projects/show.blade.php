@extends('layouts.app')
@section('title', $code)

@section('content')
    <div class="page-head">
        <div>
            <div class="crumbs"><a href="{{ route('projects.index') }}">Projects</a> / <span>{{ $code }}</span></div>
            <h1>{{ $code }}</h1>
            <p class="muted">Select a document category.</p>
        </div>
    </div>
    <div class="grid grid--cards">
        @foreach ($categories as $slug => $label)
            <a class="card card--link" href="{{ route('projects.files', [$code, $slug]) }}">
                <span class="card__icon"><x-icon name="file" /></span>
                <div class="card__title">{{ $label }}</div>
                <div class="muted">{{ $counts->get($slug, 0) }} file(s)</div>
            </a>
        @endforeach
    </div>
@endsection
