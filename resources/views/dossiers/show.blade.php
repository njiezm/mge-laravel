@extends('layouts.app', ['titre' => $dossier->code.' · '.$dossier->client])

@php
    use App\Enums\RoleDossier;
    $u = auth()->user();
    $peutPiloter = $u->can('piloter', $dossier);
    $ratio = $dossier->ratioHeures();
@endphp

@section('contenu')
<div id="fiche-dossier">
<nav aria-label="Fil d'Ariane" class="mb-2 small">
    <a href="{{ route('dossiers.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Dossiers</a>
</nav>

<div class="page-entete">
    <div>
        <div class="page-entete__sur">{{ $dossier->code }}@if ($dossier->type) · {{ $dossier->type }}@endif</div>
        <h1>{{ $dossier->client }}</h1>
        <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
            <x-badge-statut :statut="$dossier->statut" class="fs-6" />
            @if ($dossier->estEnRetard() && $dossier->statut !== \App\Enums\StatutDossier::EnRetard)
                <span class="badge-statut badge-statut--rouge">Échéance dépassée</span>
            @endif
            @if ($dossier->groupe_client)<span class="chip"><i class="bi bi-diagram-3" aria-hidden="true"></i>{{ $dossier->groupe_client }}</span>@endif
            @if ($dossier->portefeuille)<span class="chip"><i class="bi bi-briefcase" aria-hidden="true"></i>{{ $dossier->portefeuille }}</span>@endif
        </div>
    </div>
    <div class="page-entete__actions">
        @if ($transitions)
            <div class="dropdown">
                <button class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-arrow-left-right" aria-hidden="true"></i>Changer le statut</button>
                <ul class="dropdown-menu dropdown-menu-end">
                    @foreach ($transitions as $t)
                        <li>
                            <form method="post" action="{{ route('dossiers.statut', $dossier) }}">@csrf @method('patch')
                                <input type="hidden" name="statut" value="{{ $t->value }}">
                                <button class="dropdown-item d-flex align-items-center gap-2"><i class="bi {{ $t->icone() }}" aria-hidden="true"></i>{{ $t->libelle() }}</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
        <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#modale-dates"><i class="bi bi-calendar-range" aria-hidden="true"></i>Dates</button>
        @if ($peutPiloter)
            <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#modale-reaffecter"><i class="bi bi-person-gear" aria-hidden="true"></i>Réaffecter</button>
        @endif
        <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#modale-alerte"><i class="bi bi-bell-plus" aria-hidden="true"></i>Alerte</button>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        {{-- Synthèse --}}
        <section class="carte mb-3" aria-labelledby="t-synthese">
            <div class="carte__entete"><h2 id="t-synthese">Synthèse</h2></div>
            <div class="carte__corps">
                <dl class="infos">
                    <div><dt>Réception</dt><dd>{{ date_fr($dossier->date_reception) }}</dd></div>
                    <div><dt>Début prévu</dt><dd>{{ date_fr($dossier->date_debut) }}</dd></div>
                    <div><dt>Fin prévue</dt><dd>{{ date_fr($dossier->date_fin) }}</dd></div>
                    <div><dt>Échéance</dt><dd class="{{ $dossier->estEnRetard() ? 'text-danger' : '' }}">{{ date_fr($dossier->echeance) }}</dd></div>
                    <div><dt>Heures prévues</dt><dd class="num">{{ heures($dossier->heures_prevues) }}</dd></div>
                    <div><dt>Heures réalisées</dt><dd class="num">{{ heures($dossier->heures_realisees) }} @if ($ratio !== null)<span class="text-muted fw-normal">({{ round($ratio * 100) }} %)</span>@endif</dd></div>
                    <div><dt>SLA</dt><dd>{{ $dossier->sla_heures }} h</dd></div>
                    <div><dt>Pièces critiques</dt><dd>{!! $dossier->pieces_critiques_ok ? '<span class="text-success"><i class="bi bi-check-circle-fill"></i> Complètes</span>' : '<span class="text-warning"><i class="bi bi-hourglass"></i> Incomplètes</span>' !!}</dd></div>
                </dl>
                <div class="mt-3"><x-jauge-heures :prevues="$dossier->heures_prevues" :realisees="$dossier->heures_realisees" /></div>
            </div>
        </section>

        {{-- Workflow --}}
        <section class="carte mb-3" aria-labelledby="t-workflow">
            <div class="carte__entete">
                <div><h2 id="t-workflow">Workflow fiscal</h2><p class="sous-titre">Passer à l'étape suivante demande des pièces critiques complètes.</p></div>
                <form method="post" action="{{ route('dossiers.workflow', $dossier) }}" class="d-flex gap-2 align-items-center">
                    @csrf @method('patch')
                    <label for="etape_workflow" class="visually-hidden">Étape</label>
                    <select id="etape_workflow" name="etape_workflow" class="form-select form-select-sm">
                        @foreach ($etapes as $e)<option value="{{ $e->value }}" @selected($dossier->etape_workflow === $e)>{{ $e->libelle() }}</option>@endforeach
                    </select>
                    <button class="btn btn-sm btn-doux">Appliquer</button>
                </form>
            </div>
            <div class="carte__corps">
                <ol class="etapes">
                    @foreach ($etapes as $e)
                        <li class="{{ $e->rang() < $dossier->etape_workflow->rang() ? 'faite' : ($e === $dossier->etape_workflow ? 'courante' : '') }}" @if($e === $dossier->etape_workflow) aria-current="step" @endif>{{ $e->libelle() }}</li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- Ventilation --}}
        <section class="carte mb-3" aria-labelledby="t-ventil">
            <div class="carte__entete">
                <div><h2 id="t-ventil">Ventilation des heures</h2><p class="sous-titre">Heures prévues par intervenant et par mois de la saison.</p></div>
            </div>
            <form method="post" action="{{ route('dossiers.ventilation', $dossier) }}">
                @csrf @method('patch')
                <div class="table-responsive">
                    <table class="table table-mg ventilation-table">
                        <thead>
                            <tr>
                                <th scope="col">Intervenant</th>
                                @foreach ($mois as $m)<th scope="col" class="text-end">{{ ucfirst($m->translatedFormat('M Y')) }}</th>@endforeach
                                <th scope="col" class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($dossier->affectations->sortBy(fn ($a) => $a->role_dossier->ordre()) as $a)
                                <tr>
                                    <th scope="row" class="fw-semibold">{{ $a->user->nom_complet }}<div class="cellule-secondaire fw-normal">{{ $a->role_dossier->libelle() }}</div></th>
                                    @foreach ($mois as $m)
                                        @php $cle = $m->format('Y-m-01'); $val = $ventilation[$a->user_id][$cle] ?? 0; @endphp
                                        <td class="text-end">
                                            @if ($peutPiloter)
                                                <label class="visually-hidden" for="v-{{ $a->user_id }}-{{ $cle }}">{{ $a->user->nom_complet }}, {{ $m->translatedFormat('F Y') }}</label>
                                                <input id="v-{{ $a->user_id }}-{{ $cle }}" name="ventilation[{{ $a->user_id }}][{{ $cle }}]" inputmode="decimal" class="form-control form-control-sm ms-auto num" value="{{ rtrim(rtrim(number_format($val, 2, ',', ''), '0'), ',') ?: '0' }}">
                                            @else
                                                <span class="num">{{ heures($val, false) }}</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="text-end fw-bold num" data-total-ligne>{{ heures(array_sum($ventilation[$a->user_id] ?? []), false) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr><th scope="row" colspan="{{ count($mois) + 1 }}" class="text-end">Total</th><td class="text-end fw-bold num" data-total-general></td></tr>
                        </tfoot>
                    </table>
                </div>
                @if ($peutPiloter)
                    <div class="carte__pied d-flex flex-wrap gap-2 align-items-end">
                        <div class="flex-grow-1">
                            <label for="justification" class="form-label">Justification <span class="text-muted fw-normal">(obligatoire pour un écart de {{ heures($seuilJustification) }} ou plus)</span></label>
                            <input id="justification" name="justification" class="form-control form-control-sm" maxlength="500" value="{{ old('justification') }}">
                        </div>
                        <button class="btn btn-primary btn-sm">Enregistrer la ventilation</button>
                    </div>
                @endif
            </form>
        </section>

        {{-- Temps réels --}}
        <section class="carte mb-3" aria-labelledby="t-temps">
            <div class="carte__entete">
                <div><h2 id="t-temps">Temps réels</h2><p class="sous-titre">Saisie dans MG Planner ou import CSV (Suite Expert : connecteur à venir).</p></div>
            </div>
            <form method="post" action="{{ route('dossiers.temps', $dossier) }}" class="barre-filtres">
                @csrf
                <div><label for="t-date" class="form-label">Date</label><input id="t-date" type="date" name="date" class="form-control" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" required></div>
                <div><label for="t-heures" class="form-label">Heures</label><input id="t-heures" name="heures" inputmode="decimal" class="form-control" style="min-width:90px;width:90px" placeholder="2,5" required></div>
                @if ($u->estEncadrement())
                    <div>
                        <label for="t-user" class="form-label">Pour</label>
                        <select id="t-user" name="user_id" class="form-select">
                            @foreach ($dossier->affectations as $a)<option value="{{ $a->user_id }}" @selected($a->user_id === $u->id)>{{ $a->user->nom_complet }}</option>@endforeach
                        </select>
                    </div>
                @endif
                <div class="champ-recherche"><label for="t-com" class="form-label">Commentaire</label><input id="t-com" name="commentaire" class="form-control" maxlength="250"></div>
                <button class="btn btn-doux"><i class="bi bi-plus-lg" aria-hidden="true"></i>Ajouter</button>
            </form>
            @if ($dossier->temps->isEmpty())
                <x-etat-vide titre="Aucun temps saisi" icone="bi-stopwatch" />
            @else
                <div class="table-responsive">
                    <table class="table table-mg table-sm">
                        <thead><tr><th>Date</th><th>Intervenant</th><th class="text-end">Heures</th><th>Source</th><th>Commentaire</th></tr></thead>
                        <tbody>
                            @foreach ($dossier->temps as $t)
                                <tr>
                                    <td class="num">{{ date_fr($t->date) }}</td>
                                    <td>{{ $t->user?->nom_complet ?? '—' }}</td>
                                    <td class="text-end num">{{ heures($t->heures) }}</td>
                                    <td><span class="small text-muted">{{ ['saisie' => 'Saisie', 'import_csv' => 'Import CSV', 'suite_expert' => 'Suite Expert'][$t->source] ?? $t->source }}</span></td>
                                    <td class="small">{{ $t->commentaire }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Historique --}}
        <section class="carte" aria-labelledby="t-histo">
            <div class="carte__entete"><h2 id="t-histo">Historique</h2></div>
            <ul class="nav nav-tabs px-3 pt-2" role="tablist">
                <li class="nav-item" role="presentation"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#h-audit" type="button" role="tab" aria-controls="h-audit" aria-selected="true">Journal d'audit</button></li>
                <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#h-ventil" type="button" role="tab" aria-controls="h-ventil" aria-selected="false">Ventilation</button></li>
            </ul>
            <div class="tab-content">
                <div class="tab-pane fade show active" id="h-audit" role="tabpanel">
                    @forelse ($audit as $l)
                        <div class="d-flex gap-3 px-3 py-2 border-bottom small">
                            <span class="text-muted num text-nowrap">{{ $l->created_at?->format('d/m/Y H:i') }}</span>
                            <span><strong>{{ \App\Services\Journal::libelle($l->action) }}</strong> — {{ $l->message }} <span class="text-muted">· {{ $l->user?->nom_complet ?? 'Système' }}</span></span>
                        </div>
                    @empty
                        <x-etat-vide titre="Aucune action enregistrée" icone="bi-journal" />
                    @endforelse
                </div>
                <div class="tab-pane fade" id="h-ventil" role="tabpanel">
                    @forelse ($dossier->historiqueVentilation as $h)
                        <div class="d-flex gap-3 px-3 py-2 border-bottom small">
                            <span class="text-muted num text-nowrap">{{ $h->created_at?->format('d/m/Y H:i') }}</span>
                            <span>{{ $h->user?->nom_complet }}, {{ $h->mois->translatedFormat('F Y') }} : {{ heures($h->ancienne_valeur) }} → <strong>{{ heures($h->nouvelle_valeur) }}</strong>
                                @if ($h->justification)<em class="text-muted">« {{ $h->justification }} »</em>@endif
                                <span class="text-muted">· {{ $h->auteur?->nom_complet ?? 'Système' }}</span></span>
                        </div>
                    @empty
                        <x-etat-vide titre="Ventilation jamais modifiée" icone="bi-clock-history" />
                    @endforelse
                </div>
            </div>
        </section>
    </div>

    <div class="col-xl-4">
        {{-- Intervenants --}}
        <section class="carte mb-3" aria-labelledby="t-interv">
            <div class="carte__entete"><h2 id="t-interv">Intervenants</h2></div>
            <ul class="list-unstyled mb-0">
                @foreach ($dossier->affectations->sortBy(fn ($a) => $a->role_dossier->ordre()) as $a)
                    <li class="px-3 py-3 border-bottom">
                        <div class="d-flex align-items-center gap-2">
                            <span class="avatar avatar--sm {{ $a->role_dossier === RoleDossier::Collaborateur ? '' : 'avatar--orange' }}">{{ $a->user->initiales }}</span>
                            <div class="flex-grow-1">
                                <div class="fw-bold text-titre">{{ $a->user->nom_complet }}</div>
                                <div class="small text-muted">{{ $a->role_dossier->libelle() }} · {{ heures($a->heures_prevues) }}</div>
                            </div>
                        </div>
                        @if ($u->estEncadrement() || $a->user_id === $u->id)
                            <form method="post" action="{{ route('dossiers.commentaire', $dossier) }}" class="mt-2">
                                @csrf @method('patch')
                                <input type="hidden" name="affectation_id" value="{{ $a->id }}">
                                <label for="com-{{ $a->id }}" class="visually-hidden">Commentaire de {{ $a->user->nom_complet }}</label>
                                <div class="input-group input-group-sm">
                                    <input id="com-{{ $a->id }}" name="commentaire" class="form-control" value="{{ $a->commentaire }}" maxlength="2000" placeholder="Commentaire…">
                                    <button class="btn btn-light" title="Enregistrer le commentaire"><i class="bi bi-check2" aria-hidden="true"></i><span class="visually-hidden">Enregistrer</span></button>
                                </div>
                            </form>
                        @elseif ($a->commentaire)
                            <p class="small text-muted mt-2 mb-0">{{ $a->commentaire }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- Planification intelligente --}}
        <section class="carte mb-3" aria-labelledby="t-risques">
            <div class="carte__entete"><div><h2 id="t-risques"><i class="bi bi-stars text-warning me-1" aria-hidden="true"></i>Analyse de planification</h2><p class="sous-titre">Règles : retard, dépassement, échéance.</p></div></div>
            @if (empty($risques))
                <x-etat-vide titre="Aucun risque détecté" icone="bi-shield-check" />
            @else
                <ul class="liste-alertes">
                    @foreach ($risques as $r)
                        <li class="alerte-ligne">
                            <div class="alerte-ligne__icone alerte-ligne__icone--{{ $r->niveau->value }}"><i class="bi {{ $r->niveau->icone() }}" aria-hidden="true"></i></div>
                            <div><div class="alerte-ligne__titre">{{ $r->titre }}</div><p class="alerte-ligne__message">{{ $r->message }}</p></div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Alertes --}}
        <section class="carte mb-3" aria-labelledby="t-alertes">
            <div class="carte__entete"><h2 id="t-alertes">Alertes</h2></div>
            @if ($dossier->alertes->isEmpty())
                <x-etat-vide titre="Aucune alerte" icone="bi-bell-slash" />
            @else
                <ul class="liste-alertes">
                    @foreach ($dossier->alertes as $a)
                        @include('alertes._ligne', ['a' => $a, 'compact' => true])
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Checklist --}}
        <section class="carte" aria-labelledby="t-check">
            <div class="carte__entete"><h2 id="t-check">Checklist des pièces</h2></div>
            <form method="post" action="{{ route('dossiers.checklist', $dossier) }}">
                @csrf @method('patch')
                <div class="carte__corps">
                    @foreach ($dossier->checklist as $item)
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="faits[]" value="{{ $item->id }}" id="ck-{{ $item->id }}" @checked($item->fait)>
                            <label class="form-check-label" for="ck-{{ $item->id }}">
                                <span class="fw-semibold">{{ $item->libelle }}</span>
                                <span class="small text-muted">· {{ $item->categorie }}{{ $item->obligatoire ? ' · obligatoire' : '' }}</span>
                                @if ($item->fait && $item->auteur)<span class="d-block small text-muted">Coché par {{ $item->auteur->nom_complet }} le {{ $item->fait_le?->format('d/m/Y') }}</span>@endif
                            </label>
                        </div>
                    @endforeach
                </div>
                <div class="carte__pied"><button class="btn btn-sm btn-primary">Enregistrer la checklist</button></div>
            </form>
        </section>
    </div>
</div>

{{-- Modale : dates --}}
<div class="modal fade" id="modale-dates" tabindex="-1" aria-labelledby="titre-dates" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" method="post" action="{{ route('dossiers.dates', $dossier) }}">
            @csrf @method('patch')
            <div class="modal-header"><h2 class="modal-title h5" id="titre-dates">Modifier les dates</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-6"><label for="d-debut" class="form-label">Début</label><input id="d-debut" type="date" name="date_debut" class="form-control" value="{{ $dossier->date_debut?->toDateString() }}" required></div>
                    <div class="col-6"><label for="d-fin" class="form-label">Fin</label><input id="d-fin" type="date" name="date_fin" class="form-control" value="{{ $dossier->date_fin?->toDateString() }}" required></div>
                    <div class="col-12"><label for="d-ech" class="form-label">Échéance</label><input id="d-ech" type="date" name="echeance" class="form-control" value="{{ $dossier->echeance?->toDateString() }}"></div>
                </div>
                <p class="small text-muted mt-3 mb-0">La ventilation mensuelle est recalculée sur les jours ouvrés (fériés de la Martinique exclus).</p>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button><button class="btn btn-primary">Enregistrer</button></div>
        </form>
    </div>
</div>

{{-- Modale : réaffectation --}}
@if ($peutPiloter)
<div class="modal fade" id="modale-reaffecter" tabindex="-1" aria-labelledby="titre-reaff" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" method="post" action="{{ route('dossiers.reaffecter', $dossier) }}">
            @csrf @method('patch')
            <div class="modal-header"><h2 class="modal-title h5" id="titre-reaff">Réaffecter le dossier</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="reaffecter-role" class="form-label">Rôle à réaffecter</label>
                    <select id="reaffecter-role" name="role_dossier" class="form-select">
                        @foreach ($roles as $r)<option value="{{ $r->value }}">{{ $r->libelle() }}</option>@endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label for="reaffecter-user" class="form-label">Nouvel intervenant</label>
                    <select id="reaffecter-user" name="user_id" class="form-select" required>
                        @foreach ($candidats as $c)<option value="{{ $c->id }}">{{ $c->nom_complet }} — {{ $c->role->libelle() }}</option>@endforeach
                    </select>
                </div>
                <div class="small fw-bold text-muted mt-3 mb-1"><i class="bi bi-stars text-warning" aria-hidden="true"></i> Suggestions (le moins chargé avec le bon rôle)</div>
                <div id="suggestions" class="d-flex flex-wrap gap-2" data-url="{{ route('dossiers.suggestions', $dossier) }}" aria-live="polite"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button><button class="btn btn-primary">Réaffecter</button></div>
        </form>
    </div>
</div>
@endif

{{-- Modale : alerte --}}
<div class="modal fade" id="modale-alerte" tabindex="-1" aria-labelledby="titre-alerte" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" method="post" action="{{ route('dossiers.alertes.store', $dossier) }}">
            @csrf
            <div class="modal-header"><h2 class="modal-title h5" id="titre-alerte">Nouvelle alerte</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label for="a-titre" class="form-label">Titre</label><input id="a-titre" name="titre" class="form-control" maxlength="160" required></div>
                <div class="mb-3"><label for="a-msg" class="form-label">Message</label><textarea id="a-msg" name="message" class="form-control" rows="3" maxlength="1000"></textarea></div>
                <div><label for="a-niv" class="form-label">Niveau</label>
                    <select id="a-niv" name="niveau" class="form-select">@foreach (\App\Enums\NiveauAlerte::cases() as $n)<option value="{{ $n->value }}" @selected($n->value === 'attention')>{{ $n->libelle() }}</option>@endforeach</select>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button><button class="btn btn-primary">Créer l'alerte</button></div>
        </form>
    </div>
</div>
</div>
@endsection

@push('scripts')
    @vite('resources/js/pages/dossier.js')
@endpush
