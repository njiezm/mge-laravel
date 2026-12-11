<!DOCTYPE html>
<html lang="fr">
<head>
    @include('layouts._tete', ['titre' => $titre ?? null])
</head>
<body>
<main class="invite">
    <section class="invite__visuel" aria-hidden="true">
        <img src="{{ asset('images/brand/mg-expertise-white.png') }}" alt="" width="185" height="46" style="height:46px;width:auto;max-width:100%;align-self:flex-start;object-fit:contain">
        <div>
            <p class="text-uppercase fw-bold small mb-2" style="letter-spacing:.1em;color:#f18f01">MG Planner</p>
            <h2>La saison fiscale, planifiée avec méthode.</h2>
            <p>Planification intelligente des dossiers du cabinet : charge par collaborateur, échéances, retards détectés avant qu'ils ne coûtent.</p>
            <ul class="invite__points">
                <li><i class="bi bi-bar-chart-steps"></i><span>Planning global, calendrier et Kanban synchronisés</span></li>
                <li><i class="bi bi-lightning-charge"></i><span>Alertes automatiques : retards, dépassements, surcharges</span></li>
                <li><i class="bi bi-calendar2-check"></i><span>Jours ouvrés et fériés de la Martinique pris en compte</span></li>
            </ul>
        </div>
        <p class="small mb-0" style="color:rgba(255,255,255,.5)">© {{ date('Y') }} MG Expertise · Martinique</p>
    </section>
    <section class="invite__formulaire">
        <div class="invite__carte">
            <img src="{{ asset('images/brand/mg-expertise-navy.png') }}" alt="MG Expertise" class="marque-claire mb-4" width="180" height="45" style="height:44px;width:auto">
            <img src="{{ asset('images/brand/mg-expertise-white.png') }}" alt="MG Expertise" class="marque-sombre mb-4" width="180" height="45" style="height:44px;width:auto">
            <x-flash />
            @yield('contenu')
        </div>
    </section>
</main>
</body>
</html>
