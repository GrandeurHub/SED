@extends('layouts.app')
@section('title', 'Home')

@section('content')
    <div class="page-head">
        <div>
            <h1>Welcome, {{ auth()->user()->name }}</h1>
            <p class="muted">Socioeconomic Division — projects, service contracts and inventory in one place.</p>
        </div>
    </div>

    <div class="grid grid--stats">
        <a class="stat" href="{{ route('projects.index') }}"><span class="stat__value">{{ $stats['projectFiles'] }}</span><span class="stat__label">Project files</span></a>
        <a class="stat" href="{{ route('contracts.index', 'contract') }}"><span class="stat__value">{{ $stats['contracts'] }}</span><span class="stat__label">Contracts</span></a>
        <a class="stat" href="{{ route('contracts.index', 'rfp') }}"><span class="stat__value">{{ $stats['rfps'] }}</span><span class="stat__label">RFPs</span></a>
        <a class="stat" href="{{ route('inventory.index') }}"><span class="stat__value">{{ $stats['inventoryItems'] }}</span><span class="stat__label">Inventory records</span></a>
    </div>

    <h2 class="section-title">Projects</h2>
    <div class="grid grid--cards">
        @foreach ($projects as $projectCode => $projectName)
            <a class="card card--link" href="{{ route('projects.files', [$projectCode, 'protocol']) }}">
                <span class="card__icon"><x-icon name="folder" /></span>
                <div class="card__title">{{ $projectCode }}</div>
                <div class="small">{{ $projectName }}</div>
                <div class="muted">{{ $projectCounts->get($projectCode, 0) }} file(s)</div>
            </a>
        @endforeach
    </div>

    <h2 class="section-title">Recently added files</h2>
    <div class="card card--flush">
        @include('partials.documents-table', ['documents' => $recentDocuments, 'mode' => 'mixed'])
    </div>
@endsection
