<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#2a3358">
<title>{{ isset($titre) && $titre ? $titre.' · ' : '' }}MG Planner</title>
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/brand/favicon-32.png') }}">
<link rel="apple-touch-icon" href="{{ asset('images/brand/favicon-180.png') }}">
<link rel="manifest" href="/manifest.webmanifest">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="MG Planner">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<script>
    // Thème avant affichage (évite le flash) : choix enregistré, sinon préférence système.
    (function (h) {
        var p = null, s = null;
        try { p = localStorage.getItem('mgp-theme'); s = localStorage.getItem('mgp-sidebar'); } catch (e) {}
        var q = new URLSearchParams(location.search).get('theme');
        if (q === 'sombre' || q === 'clair') p = q;
        var sombre = p === 'sombre' || (p !== 'clair' && window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches);
        h.setAttribute('data-bs-theme', sombre ? 'dark' : 'light');
        if (s === 'repliee') h.classList.add('sidebar-repliee');
    })(document.documentElement);
</script>
@vite(['resources/scss/app.scss', 'resources/js/app.js'])
