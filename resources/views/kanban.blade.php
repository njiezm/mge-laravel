@extends('layouts.app', ['titre' => 'Kanban'])

@php $u = auth()->user(); @endphp

@section('contenu')
<div class="page-entete">
    <div>
        <div class="page-entete__sur">Planning</div>
        <h1>Kanban des dossiers</h1>
        <p class="page-entete__intro">Glissez une carte vers une autre colonne pour changer son statut. Seules les transitions autorisées sont acceptées ; au clavier, utilisez le menu <i class="bi bi-three-dots" aria-label="Actions"></i> de chaque carte.</p>
    </div>
</div>

<form class="carte barre-filtres mb-3" method="get" style="border-bottom:1px solid var(--mg-line)">
    <div class="champ-recherche"><label for="kq" class="form-label">Recherche</label><input id="kq" type="search" name="q" value="{{ $filtres['q'] ?? '' }}" class="form-control" placeholder="Code ou client"></div>
    @if ($utilisateurs->isNotEmpty())
        <div>
            <label for="ku" class="form-label">Intervenant</label>
            <select id="ku" name="user_id" class="form-select" data-soumettre-auto>
                <option value="">Tous</option>
                @foreach ($utilisateurs as $x)<option value="{{ $x->id }}" @selected((int) ($filtres['user_id'] ?? 0) === $x->id)>{{ $x->nom_complet }}</option>@endforeach
            </select>
        </div>
    @endif
    <div>
        <label for="kp" class="form-label">Portefeuille</label>
        <select id="kp" name="portefeuille" class="form-select" data-soumettre-auto>
            <option value="">Tous</option>
            @foreach ($portefeuilles as $p)<option value="{{ $p }}" @selected(($filtres['portefeuille'] ?? '') === $p)>{{ $p }}</option>@endforeach
        </select>
    </div>
    <button class="btn btn-primary"><i class="bi bi-funnel" aria-hidden="true"></i>Filtrer</button>
</form>

<div id="kanban" class="kanban" data-transitions='@json($transitions)' data-encadrement="{{ $u->estEncadrement() ? '1' : '0' }}">
    @foreach ($colonnes as $col)
        @php $s = $col['statut']; @endphp
        <section class="kanban__colonne" data-statut="{{ $s->value }}" style="--colonne-couleur: {{ $s->hex() }}" aria-labelledby="kc-{{ $s->value }}">
            <div class="kanban__entete">
                <h2 id="kc-{{ $s->value }}"><i class="bi {{ $s->icone() }} me-1" style="color: {{ $s->hex() }}" aria-hidden="true"></i>{{ $s->libelle() }}</h2>
                <span class="chip" data-compteur>{{ $col['dossiers']->count() }}</span>
            </div>
            <div class="kanban__liste">
                @foreach ($col['dossiers'] as $d)
                    @php $collab = $d->intervenant(\App\Enums\RoleDossier::Collaborateur); @endphp
                    <article class="kanban__carte {{ $d->estEnRetard() ? 'retard' : '' }}" draggable="true" tabindex="0"
                             data-id="{{ $d->id }}" data-statut="{{ $d->statut->value }}" data-url="{{ route('dossiers.statut', $d) }}">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <a class="code" href="{{ route('dossiers.show', $d) }}">{{ $d->code }}</a>
                            <div class="dropdown">
                                <button class="btn btn-sm p-0 px-1 text-muted" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Déplacer {{ $d->code }}"><i class="bi bi-three-dots" aria-hidden="true"></i></button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><h3 class="dropdown-header">Déplacer vers</h3></li>
                                    @foreach (\App\Enums\StatutDossier::ordonnes() as $cible)
                                        <li><a class="dropdown-item" href="#" data-deplacer-vers="{{ $cible->value }}">{{ $cible->libelle() }}</a></li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                        <div class="client">{{ $d->client }}</div>
                        <div class="meta">
                            <span title="Échéance"><i class="bi bi-flag" aria-hidden="true"></i> {{ date_fr($d->echeance, 'd/m') }}</span>
                            <span class="num">{{ heures($d->heures_realisees, false) }}/{{ heures($d->heures_prevues) }}</span>
                            @if ($collab)<span class="avatar avatar--sm" title="{{ $collab->nom_complet }}">{{ $collab->initiales }}</span>@endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endforeach
</div>
@endsection

@push('scripts')
    @vite('resources/js/pages/kanban.js')
@endpush
