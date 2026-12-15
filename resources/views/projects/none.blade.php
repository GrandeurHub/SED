@extends('layouts.app')
@section('title', 'Projects')

@section('content')
    <div class="page-head">
        <div><h1>Project Management</h1></div>
    </div>

    <div class="card">
        <div class="empty">
            <x-icon name="folder" class="icon icon--xl" />
            <p><strong>No projects assigned yet</strong></p>
            <p class="muted">A Super Administrator decides which projects each account can open. Please ask them to give you access.</p>
        </div>
    </div>
@endsection
