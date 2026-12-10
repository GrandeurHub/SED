@php
    $contractTypes = config('sed.contract_types');
    $activeType = request()->route('type');
    $onProjects = request()->routeIs('projects.*');
    $onContracts = request()->routeIs('contracts.*');
@endphp
<aside class="sidebar" id="sidebar" aria-label="Main navigation">
    <div class="sidebar__head">
        <a href="{{ route('home') }}" class="brand" aria-label="SED Home" data-brand>
            <img class="brand__full" src="{{ asset('images/sed-logo-full.png') }}" alt="SED — Socioeconomics Division">
            <span class="brand__mark brand__mark--logo"><img class="brand__letter" src="{{ asset('images/sed-logo-small.png') }}" alt="SED"><x-icon name="sidebar" class="icon brand__open" /></span>
        </a>
        <button type="button" class="icon-btn" data-sidebar-toggle title="Close navigation" aria-label="Close navigation">
            <x-icon name="sidebar" />
        </button>
    </div>

    <nav class="nav">
        <a href="{{ route('home') }}" class="nav__item {{ request()->routeIs('home') ? 'is-active' : '' }}" title="Home">
            <span class="nav__icon"><x-icon name="home" /></span><span class="nav__label">Home</span>
        </a>

        {{-- Projects (one management page with a project dropdown) --}}
        <a href="{{ route('projects.index') }}" class="nav__item {{ $onProjects ? 'is-active' : '' }}" title="Projects">
            <span class="nav__icon"><x-icon name="folder" /></span><span class="nav__label">Projects</span>
        </a>

        {{-- Contracts --}}
        <div class="nav__group {{ $onContracts ? 'is-open' : '' }}">
            <button type="button" class="nav__item nav__toggle {{ $onContracts ? 'is-active' : '' }}" data-group-toggle title="Contracts">
                <span class="nav__icon"><x-icon name="briefcase" /></span><span class="nav__label">Contracts</span>
                <span class="nav__chevron"><x-icon name="chevron" /></span>
            </button>
            <div class="nav__sub">
                @foreach ($contractTypes as $slug => $label)
                    <a href="{{ route('contracts.index', $slug) }}" class="nav__item nav__item--sub {{ $onContracts && $activeType === $slug ? 'is-active' : '' }}">
                        <span class="nav__label">{{ $label }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        <a href="{{ route('inventory.index') }}" class="nav__item {{ request()->routeIs('inventory.*') ? 'is-active' : '' }}" title="Inventory">
            <span class="nav__icon"><x-icon name="box" /></span><span class="nav__label">Inventory</span>
        </a>

        <a href="{{ route('about') }}" class="nav__item {{ request()->routeIs('about') ? 'is-active' : '' }}" title="About">
            <span class="nav__icon"><x-icon name="info" /></span><span class="nav__label">About</span>
        </a>

        @if (auth()->user()->canManageFiles())
            <div class="nav__divider"></div>
            {{-- Super Administrators open the account list; Administrators can only reach the Inactive List. --}}
            <a href="{{ auth()->user()->isSuperAdmin() ? route('accounts.index') : route('accounts.inactive') }}"
               class="nav__item {{ request()->routeIs('accounts.*') ? 'is-active' : '' }}" title="Account Management">
                <span class="nav__icon"><x-icon name="users" /></span><span class="nav__label">Account Management</span>
            </a>
        @endif
    </nav>

    <div class="sidebar__foot">
        <div class="sidebar__partner">
            <img src="{{ asset('images/philrice-logo.png') }}" alt="Department of Agriculture — Philippine Rice Research Institute">
        </div>
        <div class="user-chip" title="{{ auth()->user()->name }}">
            <span class="avatar">{{ auth()->user()->initials() }}</span>
            <span class="user-chip__text"><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->roleLabel() }}</small></span>
        </div>
    </div>
</aside>
