<!DOCTYPE html>
<html lang="fr">
<head>
    @include('layouts._tete', ['titre' => $titre ?? null])
</head>
<body>
<header class="public-entete">
    <div class="container-xl d-flex align-items-center justify-content-between gap-3 py-3">
        <a href="{{ route('guide-fichier') }}" class="d-flex align-items-center gap-2 text-decoration-none">
            <img src="{{ asset('images/brand/mg-expertise-white.png') }}" alt="MG Expertise" width="150" height="37" style="height:34px;width:auto">
            <span class="public-entete__produit">MG Planner</span>
        </a>
        <a href="{{ route('login') }}" class="btn btn-sm btn-light"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Se connecter</a>
    </div>
</header>
<main class="container-xl py-4 py-lg-5">
    @yield('contenu')
</main>
<footer class="container-xl pb-4 small text-muted">© {{ date('Y') }} MG Expertise · Martinique · MG Planner</footer>
</body>
</html>
