<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head')
    <title>Log in · {{ config('app.name') }}</title>
</head>
<body class="login-body">
<button type="button" class="icon-btn login-theme" data-theme-toggle aria-label="Toggle theme">
    <span class="theme-icon theme-icon--moon"><x-icon name="moon" /></span>
    <span class="theme-icon theme-icon--sun"><x-icon name="sun" /></span>
</button>

<div class="login">
    <section class="login__brand">
        <span class="brand__mark brand__mark--lg">S</span>
        <h1>Socioeconomic Division</h1>
        <p>Projects, service contracts and inventory — organised in one secure workspace.</p>
        <ul>
            <li>Project documents by TSE project code</li>
            <li>Service contractor contracts and RFPs</li>
            <li>Division inventory records</li>
        </ul>
    </section>

    <section class="login__panel">
        <form method="POST" action="{{ route('login.store') }}" class="login__form">
            @csrf
            <h2>Welcome back</h2>
            <p class="muted">Sign in to continue to the SED system.</p>

            @if ($errors->any())
                <div class="alert alert--error"><ul>@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>
            @endif

            <label class="field">
                <span>Email</span>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            </label>
            <label class="field">
                <span>Password</span>
                <span class="password-field">
                    <input type="password" name="password" required autocomplete="current-password" data-password-input>
                    <button type="button" class="password-field__toggle" data-password-toggle aria-label="Show password" aria-pressed="false" title="Show password">
                        <span class="password-field__eye"><x-icon name="eye" /></span>
                        <span class="password-field__eye-off"><x-icon name="eye-off" /></span>
                    </button>
                </span>
            </label>
            <label class="check"><input type="checkbox" name="remember" value="1"> <span>Keep me signed in</span></label>
            <button type="submit" class="btn btn--primary btn--block">Log in</button>
        </form>
    </section>
</div>
</body>
</html>
