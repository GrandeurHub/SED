<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head')
    <title>@yield('title', 'Home') · {{ config('app.name') }}</title>
</head>
<body>
<div class="app">
    @include('partials.sidebar')
    <div class="sidebar-backdrop" data-sidebar-backdrop></div>

    <div class="main">
        <header class="topbar">
            <button type="button" class="brand-toggle topbar__menu" data-sidebar-toggle aria-label="Open navigation" title="Open navigation">
                <span class="brand__mark brand__mark--logo"><img class="brand__letter logo--light" src="{{ asset('images/sed-logo-small.png') }}" alt="SED"><img class="brand__letter logo--dark" src="{{ asset('images/sed-logo-small-white.png') }}" alt="" aria-hidden="true"><x-icon name="sidebar" class="icon brand__open" /></span>
            </button>
            <div class="topbar__title">@yield('title', 'Home')</div>
            <div class="topbar__tools">
                <button type="button" class="icon-btn" data-theme-toggle title="Toggle dark / light theme" aria-label="Toggle theme">
                    <span class="theme-icon theme-icon--moon"><x-icon name="moon" /></span>
                    <span class="theme-icon theme-icon--sun"><x-icon name="sun" /></span>
                </button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn--ghost btn--sm"><x-icon name="logout" /> <span class="hide-sm">Log out</span></button>
                </form>
            </div>
        </header>

        <main class="content">
            @if (session('status'))
                <div class="alert alert--success" data-flash>
                    <span>{{ session('status') }}</span>
                    <button type="button" class="icon-btn icon-btn--sm" data-dismiss aria-label="Dismiss"><x-icon name="x" /></button>
                </div>
            @endif
            @if ($errors->any())
                <div class="alert alert--error">
                    <ul>
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="icon-btn icon-btn--sm" data-dismiss aria-label="Dismiss"><x-icon name="x" /></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

@include('partials.preview-modal')
@include('partials.crop-modal')
@stack('modals')
</body>
</html>
