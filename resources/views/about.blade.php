@extends('layouts.app')
@section('title', 'About')

@section('content')
    <div class="page-head">
        <div><h1>About</h1><p class="muted">SED Management System</p></div>
    </div>

    <div class="card prose">
        <h2>Socioeconomic Division</h2>
        <p>This system helps the Socioeconomic Division keep its project documents, service contractor records and inventory in one organised, access-controlled place.</p>

        <h3>Modules</h3>
        <ul>
            <li><strong>Projects</strong> — documents per project code (Protocol, PPMP, Proposal, Reports, Legal) with preview and download.</li>
            <li><strong>Contracts</strong> — service contractor contracts and RFPs, searchable and filterable by contractor name and year.</li>
            <li><strong>Inventory</strong> — property and equipment records that can be searched, filtered and sorted.</li>
        </ul>

        <h3>Access levels</h3>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Role</th><th>Can do</th></tr></thead>
                <tbody>
                <tr><td><span class="badge badge--role-super_admin">Super Administrator</span></td><td>Everything: create and delete accounts, add and delete files and inventory records, preview and download.</td></tr>
                <tr><td><span class="badge badge--role-admin">Administrator</span></td><td>Add and download files, add and edit inventory records.</td></tr>
                <tr><td><span class="badge badge--role-user">User</span></td><td>Preview and download files, view inventory.</td></tr>
                </tbody>
            </table>
        </div>
    </div>
@endsection
