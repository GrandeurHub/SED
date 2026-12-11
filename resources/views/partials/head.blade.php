<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="icon" href="{{ asset('favicon.ico') }}?v=3" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32.png') }}?v=3">
<link rel="apple-touch-icon" href="{{ asset('images/favicon-180.png') }}?v=3">
<script>
    (function () {
        try {
            var theme = localStorage.getItem('sed-theme');
            if (!theme) { theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'; }
            document.documentElement.dataset.theme = theme;
            if (localStorage.getItem('sed-sidebar') === 'collapsed') { document.documentElement.classList.add('sidebar-collapsed'); }
        } catch (error) {}
    })();
</script>
<link rel="stylesheet" href="{{ asset('css/sed.css') }}?v={{ filemtime(public_path('css/sed.css')) }}">
<script defer src="{{ asset('js/sed.js') }}?v={{ filemtime(public_path('js/sed.js')) }}"></script>
