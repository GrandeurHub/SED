@php
    $contractTypes = config('sed.contract_types');
    $activeType = request()->route('type');
    $onProjects = request()->routeIs('projects.*');
    $onContracts = request()->routeIs('contracts.*');
    $onSettings = request()->routeIs('settings.*');
@endphp
<aside class="sidebar" id="sidebar" aria-label="Main navigation">
    <div class="sidebar__head">
        <a href="{{ route('home') }}" class="brand" aria-label="SED Home" data-brand>
            <img class="brand__full logo--light" src="{{ asset('images/sed-logo-full.png') }}" alt="SED — Socioeconomics Division">
            <img class="brand__full logo--dark" src="{{ asset('images/sed-logo-full-white.png') }}" alt="" aria-hidden="true">
            <span class="brand__mark brand__mark--logo">
                <img class="brand__letter logo--light" src="{{ asset('images/sed-logo-small.png') }}" alt="SED">
                <img class="brand__letter logo--dark" src="{{ asset('images/sed-logo-small-white.png') }}" alt="" aria-hidden="true">
                <x-icon name="sidebar" class="icon brand__open" />
            </span>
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
            {{-- Account Management: Super Administrators and Administrators --}}
            <a href="{{ route('accounts.index') }}"
               class="nav__item {{ request()->routeIs('accounts.*') ? 'is-active' : '' }}" title="Account Management">
                <span class="nav__icon"><x-icon name="users" /></span><span class="nav__label">Account Management</span>
            </a>

            {{-- Settings: Super Administrators and Administrators only --}}
            <a href="{{ route('settings.positions.index') }}" class="nav__item {{ $onSettings ? 'is-active' : '' }}" title="Settings">
                <span class="nav__icon"><x-icon name="settings" /></span><span class="nav__label">Settings</span>
            </a>
        @endif

        <div class="sidebar__partner">
            <img class="logo--light" src="{{ asset('images/philrice-logo.png') }}" alt="Department of Agriculture — Philippine Rice Research Institute">
            <img class="logo--dark" src="{{ asset('images/philrice-logo-white.png') }}" alt="" aria-hidden="true">
        </div>
    </nav>

    <div class="sidebar__foot">
        <a href="{{ route('profile.show') }}" class="user-chip" title="My profile">
            <x-avatar :user="auth()->user()" />
            @php
                $chipPosition = (string) auth()->user()->currentPosition();
                $chipShowsRole = auth()->user()->canManageFiles(); // Super Administrators and Administrators
            @endphp
            <span class="user-chip__text">
                <strong>{{ auth()->user()->display_name }}</strong>
                @if ($chipPosition !== '')<small title="{{ $chipPosition }}">{{ $chipPosition }}</small>@endif
                @if ($chipShowsRole)<small class="user-chip__role">{{ auth()->user()->roleLabel() }}</small>@endif
            </span>
        </a>
    </div>
</aside>
