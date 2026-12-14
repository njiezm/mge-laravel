@php
    $u = auth()->user();
    $nav = function (string $route, string $icone, string $libelle, ?string $motif = null, $badge = null, bool $nouveau = false) {
        $actif = request()->routeIs($motif ?? $route);
        return ['route' => $route, 'url' => route($route), 'icone' => $icone, 'libelle' => $libelle, 'actif' => $actif, 'badge' => $badge, 'nouveau' => $nouveau];
    };
    $aDesNouveautes = $u->aDesNouveautes();
    $sections = [
        'Pilotage' => [
            $nav('tableau-de-bord', 'bi-grid-1x2', 'Tableau de bord'),
            $nav('alertes.index', 'bi-bell', 'Alertes', 'alertes.*', $nbAlertesOuvertes ?? 0),
        ],
        'Planning' => [
            $nav('planning.global', 'bi-bar-chart-steps', 'Planning global'),
            $nav('planning.mien', 'bi-person-workspace', 'Mon planning'),
            $nav('calendrier', 'bi-calendar3', 'Calendrier'),
            $nav('kanban', 'bi-kanban', 'Kanban'),
            $nav('dossiers.index', 'bi-folder2-open', $u->estEncadrement() ? 'Dossiers' : 'Mes dossiers', 'dossiers.*'),
        ],
    ];
    if ($u->estEncadrement()) {
        $sections['Encadrement'] = [
            $nav('echeances', 'bi-hourglass-split', 'Échéances'),
            $nav('repartition', 'bi-people', 'Répartition'),
        ];
    }
    if ($u->estAdmin()) {
        $sections['Administration'] = [
            $nav('admin.utilisateurs.index', 'bi-person-gear', 'Comptes', 'admin.utilisateurs.*'),
            $nav('admin.imports.index', 'bi-upload', 'Import', 'admin.imports.*'),
            $nav('admin.exports.index', 'bi-download', 'Exports', 'admin.exports.*'),
            $nav('admin.statistiques', 'bi-graph-up', 'Statistiques'),
            $nav('admin.reglages.edit', 'bi-sliders', 'Réglages de saison', 'admin.reglages.*'),
            $nav('admin.journal', 'bi-journal-text', 'Journal d\'audit'),
        ];
    }
    $sections['Aide'] = [
        $nav('aide', 'bi-life-preserver', 'Aide et tutoriel'),
        $nav('nouveautes', 'bi-megaphone', 'Nouveautés', null, null, $aDesNouveautes),
    ];
    // Visite guidée : à la première arrivée sur le tableau de bord, ou sur demande (?visite=1).
    $visite = request()->routeIs('tableau-de-bord') && ($u->doitVoirVisite() || request()->boolean('visite'))
        ? ['etapes' => \App\Support\Aide::visite($u->role), 'urlVue' => route('aide.visite-vue')]
        : null;
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    @include('layouts._tete', ['titre' => $titre ?? null])
    @stack('tete')
</head>
<body>
<a href="#contenu" class="lien-evitement">Aller au contenu</a>
<div class="app">
    <aside class="sidebar" aria-label="Navigation principale">
        <a href="{{ route('tableau-de-bord') }}" class="sidebar__marque" aria-label="MG Planner, tableau de bord">
            <img src="{{ asset('images/brand/favicon-32.png') }}" alt="" width="30" height="30" style="border-radius:8px">
            <span class="sidebar__produit">MG Planner<small>MG Expertise</small></span>
        </a>
        <nav class="sidebar__nav">
            @foreach ($sections as $titreSection => $liens)
                <div class="sidebar__section">{{ $titreSection }}</div>
                @foreach ($liens as $l)
                    <a href="{{ $l['url'] }}" class="sidebar__lien {{ $l['actif'] ? 'actif' : '' }}" @if($l['actif']) aria-current="page" @endif title="{{ $l['libelle'] }}{{ $l['nouveau'] ? ' (nouveau)' : '' }}" data-visite="nav-{{ $l['route'] }}">
                        <i class="bi {{ $l['icone'] }}" aria-hidden="true"></i><span>{{ $l['libelle'] }}</span>
                        @if ($l['nouveau'])
                            <i class="point-nouveau" data-point-nouveau aria-hidden="true"></i><span class="visually-hidden">nouvelle version</span>
                        @endif
                        @if ($l['badge'])
                            <span class="badge rounded-pill text-bg-warning">{{ $l['badge'] }}</span>
                        @endif
                    </a>
                @endforeach
            @endforeach
        </nav>
        <div class="sidebar__pied">Planification intelligente · v{{ config('mgp.version') }}</div>
    </aside>
    <div class="voile-sidebar" aria-hidden="true"></div>

    <div class="contenu">
        <header class="topbar">
            <button type="button" class="btn-icone" data-action="sidebar" aria-label="Afficher ou masquer le menu" aria-expanded="false">
                <i class="bi bi-list" aria-hidden="true"></i>
            </button>
            <form class="topbar__recherche" action="{{ route('dossiers.index') }}" method="get" role="search">
                <i class="bi bi-search" aria-hidden="true"></i>
                <label for="recherche-globale" class="visually-hidden">Rechercher un dossier</label>
                <input id="recherche-globale" type="search" name="q" class="form-control" placeholder="Rechercher un dossier, un client…" value="{{ request()->routeIs('dossiers.index') ? request('q') : '' }}">
            </form>
            <div class="topbar__actions">
                <a href="{{ route('aide') }}" class="btn-icone d-none d-sm-inline-flex" aria-label="Aide" title="Aide"><i class="bi bi-question-circle" aria-hidden="true"></i></a>
                <button type="button" class="btn-icone" data-action="theme" aria-label="Basculer le mode sombre"><i class="bi bi-moon-stars" aria-hidden="true"></i></button>
                <a href="{{ route('alertes.index') }}" class="btn-icone" aria-label="Alertes ouvertes : {{ $nbAlertesOuvertes ?? 0 }}">
                    <i class="bi bi-bell" aria-hidden="true"></i>
                    @if (($nbAlertesOuvertes ?? 0) > 0)<span class="pastille">{{ $nbAlertesOuvertes > 99 ? '99+' : $nbAlertesOuvertes }}</span>@endif
                </a>
                <div class="dropdown">
                    <button class="btn d-flex align-items-center gap-2 px-1" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu du compte" data-visite="profil">
                        <span class="avatar">{{ $u->initiales }}</span>
                        <span class="d-none d-md-block text-start lh-sm">
                            <span class="d-block fw-bold small text-titre">{{ $u->nom_complet }}</span>
                            <span class="d-block text-muted" style="font-size:.72rem">{{ $u->role->libelle() }}</span>
                        </span>
                        <i class="bi bi-chevron-down small text-muted d-none d-md-inline" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <li class="px-3 py-2 small text-muted">{{ $u->email }}</li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="{{ route('aide') }}"><i class="bi bi-life-preserver me-2" aria-hidden="true"></i>Aide et tutoriel</a></li>
                        <li><a class="dropdown-item" href="{{ route('tableau-de-bord', ['visite' => 1]) }}"><i class="bi bi-signpost-split me-2" aria-hidden="true"></i>Revoir la visite</a></li>
                        <li><a class="dropdown-item d-flex align-items-center" href="{{ route('nouveautes') }}"><i class="bi bi-megaphone me-2" aria-hidden="true"></i>Nouveautés @if ($aDesNouveautes)<span class="badge rounded-pill text-bg-warning ms-2">nouveau</span>@endif</a></li>
                        <li data-installer hidden><button type="button" class="dropdown-item" data-action="installer"><i class="bi bi-download me-2" aria-hidden="true"></i>Installer l'application</button></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="{{ route('premiere-connexion') }}"><i class="bi bi-key me-2" aria-hidden="true"></i>Changer mon mot de passe</a></li>
                        <li>
                            <form method="post" action="{{ route('logout') }}">@csrf
                                <button class="dropdown-item"><i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Se déconnecter</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main id="contenu" class="page" tabindex="-1">
            <x-flash />
            @yield('contenu')
        </main>
    </div>
</div>
@if ($visite)
    <script type="application/json" id="visite-mgp">@json($visite)</script>
@endif
@stack('scripts')
</body>
</html>
