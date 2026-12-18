@extends('layouts.app', ['titre' => 'Tableau de bord'])

@php
    $u = auth()->user();
    $avancement = (int) round($proj->avancement * 100);
    $graphique = ['type' => 'doughnut', 'data' => [
        'labels' => array_column($repartition, 'libelle'),
        'datasets' => [['data' => array_column($repartition, 'valeur'), 'backgroundColor' => array_column($repartition, 'couleur'), 'borderWidth' => 0]],
    ]];
@endphp

@section('contenu')
<div class="page-entete">
    <div>
        <div class="page-entete__sur">{{ ucfirst(now()->translatedFormat('l j F Y')) }}</div>
        <h1>Bonjour {{ $u->prenom ?: $u->nom }}</h1>
        <p class="page-entete__intro">
            {{ $u->estEncadrement() ? 'Vue d\'ensemble du cabinet' : 'Vos dossiers' }} pour la saison du {{ date_fr(app(\App\Support\Reglages::class)->saisonDebut()) }} au {{ date_fr($proj->finSaison) }}.
        </p>
    </div>
    <div class="page-entete__actions">
        <a href="{{ route('planning.mien') }}" class="btn btn-light"><i class="bi bi-person-workspace" aria-hidden="true"></i>Mon planning</a>
        <a href="{{ route('kanban') }}" class="btn btn-primary"><i class="bi bi-kanban" aria-hidden="true"></i>Kanban</a>
    </div>
</div>

<div class="row g-3 mb-4" data-visite="kpi">
    <div class="col-6 col-xl">
        <x-kpi libelle="Dossiers en cours" :valeur="$kpi['en_cours']" icone="bi-play-circle" couleur="indigo"
               :detail="$kpi['total'].' dossier'.($kpi['total'] > 1 ? 's' : '').' au total'" :lien="route('dossiers.index', ['portee' => $u->estEncadrement() ? 'tous' : null])" />
    </div>
    <div class="col-6 col-xl">
        <x-kpi libelle="En retard" :valeur="$kpi['en_retard']" icone="bi-exclamation-octagon" couleur="rouge"
               detail="Échéance dépassée ou déclarée" :lien="route('dossiers.index', ['retard' => 1])" />
    </div>
    <div class="col-6 col-xl">
        <x-kpi libelle="Échéance sous 7 jours" :valeur="$kpi['echeance_7j']" icone="bi-hourglass-split" couleur="orange"
               detail="Liasse non envoyée" :lien="$u->estEncadrement() ? route('echeances', ['periode' => '7']) : route('dossiers.index', ['tri' => 'echeance'])" />
    </div>
    <div class="col-6 col-xl">
        <x-kpi libelle="Heures réalisées" :valeur="heures($kpi['heures_realisees'], false)" icone="bi-stopwatch" couleur="bleu"
               :detail="'sur '.heures($kpi['heures_prevues']).' prévues'" />
    </div>
    <div class="col-12 col-xl">
        <x-kpi libelle="Avancement campagne" :valeur="$avancement.' %'" icone="bi-graph-up-arrow" couleur="vert"
               :detail="$kpi['termines'].' liasse'.($kpi['termines'] > 1 ? 's' : '').' envoyée'.($kpi['termines'] > 1 ? 's' : '')">
            <div class="jauge jauge--vert mt-2" role="progressbar" aria-label="Avancement de la campagne" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $avancement }}"><div class="jauge__barre" style="width: {{ $avancement }}%"></div></div>
        </x-kpi>
    </div>
</div>

@if ($assistantIa)
    @php($synthese = $assistantIa['synthese'])
    <section class="carte mb-4 assistant-ia" id="assistant-ia" aria-labelledby="t-assistant-ia" data-visite="assistant-ia">
        <div class="carte__entete">
            <div>
                <h2 id="t-assistant-ia"><i class="bi bi-robot text-accent me-1" aria-hidden="true"></i>Assistant IA</h2>
                <p class="sous-titre">Claude lit les indicateurs calculés par MG Planner, les résume et propose des priorités.</p>
            </div>
        </div>
        <div class="carte__corps">
            <p class="assistant-ia__rappel mb-3"><i class="bi bi-info-circle-fill" aria-hidden="true"></i><span>Les chiffres font foi dans MG Planner : l'IA les commente, elle ne les recalcule pas. Vérifiez une proposition dans Échéances, Répartition ou la fiche dossier avant d'agir.</span></p>
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <h3 class="h6 fw-bold mb-0">Synthèse de la campagne</h3>
                        <form method="post" action="{{ route('ia.synthese') }}">@csrf
                            <button class="btn btn-sm {{ $synthese ? 'btn-light' : 'btn-primary' }}" data-desactiver-envoi>
                                <i class="bi bi-stars" aria-hidden="true"></i>{{ $synthese ? 'Régénérer la synthèse' : 'Générer la synthèse' }}
                            </button>
                        </form>
                    </div>
                    @if ($synthese)
                        <p class="small text-muted mb-2">Générée le {{ \Illuminate\Support\Carbon::parse($synthese['genere_le'])->timezone(config('app.timezone'))->translatedFormat('j F Y à H:i') }}. Elle s'efface à la prochaine analyse de planification (6 h au plus).</p>
                        <ul class="assistant-ia__points mb-3">
                            @foreach ($synthese['points'] as $p)<li>{{ $p }}</li>@endforeach
                        </ul>
                        @if ($synthese['actions'])
                            <h4 class="small fw-bold text-uppercase text-muted mb-1" style="letter-spacing:.05em">3 actions prioritaires</h4>
                            <ol class="assistant-ia__actions">
                                @foreach ($synthese['actions'] as $a)
                                    <li><strong>{{ $a['titre'] }}</strong>@if ($a['detail'])<br><span class="small">{{ $a['detail'] }}</span>@endif</li>
                                @endforeach
                            </ol>
                        @endif
                    @else
                        <p class="text-muted small mb-0">Aucune synthèse pour le moment. Cliquez sur « Générer la synthèse » : l'IA résume la projection, les retards, les surcharges et les alertes ouvertes, puis propose 3 actions prioritaires (quelques secondes).</p>
                    @endif
                </div>
                <div class="col-lg-5">
                    <h3 class="h6 fw-bold mb-2">Demander à l'IA</h3>
                    <form method="post" action="{{ route('ia.question') }}">@csrf
                        <label for="ia-question" class="form-label small">Votre question sur la planification</label>
                        <textarea id="ia-question" name="question" rows="3" class="form-control mb-2" maxlength="{{ config('ia.question_max_caracteres') }}" required
                                  placeholder="Ex. : Quels dossiers traiter en priorité cette semaine ? Qui a de la marge en avril ?">{{ session('ia_question', old('question')) }}</textarea>
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <span class="small text-muted">Réponse limitée aux données de planification de MG Planner.</span>
                            <button class="btn btn-sm btn-primary" data-desactiver-envoi><i class="bi bi-send" aria-hidden="true"></i>Demander</button>
                        </div>
                    </form>
                    @if (session('ia_reponse'))
                        <div class="assistant-ia__reponse mt-3" aria-live="polite">
                            {!! \Illuminate\Support\Str::markdown(session('ia_reponse'), ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@elseif ($iaAActiver)
    <p class="small text-muted mb-4"><i class="bi bi-robot me-1" aria-hidden="true"></i>Couche IA (Claude) non activée : synthèse de campagne et question libre s'activent dans <a href="{{ route('admin.reglages.edit') }}#ia">Administration › Réglages</a>.</p>
@endif

<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <section class="carte h-100" aria-labelledby="t-encours" data-visite="encours">
            <div class="carte__entete"><h2 id="t-encours"><i class="bi bi-lightning-charge text-warning me-1" aria-hidden="true"></i>Mon dossier en cours</h2></div>
            <div class="carte__corps">
                @if ($dossierEnCours)
                    <div class="dossier-focus">
                        <div class="dossier-focus__code">{{ $dossierEnCours->code }}</div>
                        <div class="dossier-focus__client">{{ $dossierEnCours->client }}</div>
                        <div><x-badge-statut :statut="$dossierEnCours->statut" /></div>
                        <div class="dossier-focus__meta">
                            <span><i class="bi bi-calendar-range" aria-hidden="true"></i>{{ date_fr($dossierEnCours->date_debut) }} → {{ date_fr($dossierEnCours->date_fin) }}</span>
                            <span><i class="bi bi-flag" aria-hidden="true"></i>Échéance {{ date_fr($dossierEnCours->echeance) }}</span>
                        </div>
                        <x-jauge-heures :prevues="$dossierEnCours->heures_prevues" :realisees="$dossierEnCours->heures_realisees" />
                        <a href="{{ route('dossiers.show', $dossierEnCours) }}" class="btn btn-doux btn-sm align-self-start mt-1">Ouvrir la fiche <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    </div>
                @else
                    <x-etat-vide titre="Aucun dossier en cours" icone="bi-cup-hot" texte="Rien n'est en traitement pour vous en ce moment." />
                @endif
            </div>
        </section>
    </div>
    <div class="col-lg-4">
        <section class="carte h-100" aria-labelledby="t-prochain">
            <div class="carte__entete"><h2 id="t-prochain"><i class="bi bi-skip-forward text-accent me-1" aria-hidden="true"></i>Prochain dossier</h2></div>
            <div class="carte__corps">
                @if ($prochain)
                    <div class="dossier-focus">
                        <div class="dossier-focus__code">{{ $prochain->code }}</div>
                        <div class="dossier-focus__client">{{ $prochain->client }}</div>
                        <div><x-badge-statut :statut="$prochain->statut" /></div>
                        <div class="dossier-focus__meta">
                            <span><i class="bi bi-play" aria-hidden="true"></i>Début prévu le {{ date_fr($prochain->date_debut) }}</span>
                            <span><i class="bi bi-clock" aria-hidden="true"></i>{{ heures($prochain->heures_prevues) }} prévues</span>
                        </div>
                        <a href="{{ route('dossiers.show', $prochain) }}" class="btn btn-doux btn-sm align-self-start mt-auto">Préparer le dossier <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    </div>
                @else
                    <x-etat-vide titre="Aucun dossier à venir" icone="bi-calendar-check" texte="Tous vos dossiers sont démarrés ou terminés." />
                @endif
            </div>
        </section>
    </div>
    <div class="col-lg-4">
        <section class="carte h-100" aria-labelledby="t-proj">
            <div class="carte__entete">
                <div>
                    <h2 id="t-proj">Projection de fin de campagne</h2>
                    <p class="sous-titre">Au rythme actuel, calculé en jours ouvrés</p>
                </div>
            </div>
            <div class="carte__corps">
                @if ($proj->dateFinEstimee)
                    <div class="projection__chiffre">{{ $proj->dateFinEstimee->translatedFormat('j M Y') }}</div>
                    <p class="mt-2 mb-3">
                        @if ($proj->estEnRetard())
                            <span class="badge-statut badge-statut--rouge">{{ $proj->ecartJours }} j ouvrés après la fin de saison</span>
                        @else
                            <span class="badge-statut badge-statut--vert">{{ abs($proj->ecartJours) }} j ouvrés d'avance</span>
                        @endif
                    </p>
                @else
                    <div class="projection__chiffre">—</div>
                    <p class="text-muted small mt-2">Pas encore assez d'avancement pour estimer une date.</p>
                @endif
                <dl class="infos" style="grid-template-columns:1fr 1fr">
                    <div><dt>Fin de saison</dt><dd>{{ date_fr($proj->finSaison) }}</dd></div>
                    <div><dt>Jours ouvrés restants</dt><dd class="num">{{ $proj->joursOuvresRestants }}</dd></div>
                </dl>
            </div>
        </section>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <section class="carte h-100" aria-labelledby="t-alertes">
            <div class="carte__entete">
                <h2 id="t-alertes" data-visite="alertes-tdb">Alertes</h2>
                <a href="{{ route('alertes.index') }}" class="btn btn-sm btn-light">Tout voir</a>
            </div>
            @if ($alertes->isEmpty())
                <x-etat-vide titre="Aucune alerte ouverte" icone="bi-check2-circle" texte="Pas de retard ni de dépassement détecté." />
            @else
                <ul class="liste-alertes">
                    @foreach ($alertes as $a)
                        @include('alertes._ligne', ['a' => $a, 'compact' => true])
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
    <div class="col-lg-5">
        <section class="carte h-100" aria-labelledby="t-repart">
            <div class="carte__entete"><h2 id="t-repart">Répartition par statut</h2></div>
            <div class="carte__corps">
                <div class="anneau">
                    <canvas aria-label="Répartition des dossiers par statut" role="img" data-graphique="{{ json_encode($graphique) }}"></canvas>
                </div>
                @if ($prochainesEcheances->isNotEmpty())
                    <h3 class="h6 mt-4 mb-2 font-sans text-muted text-uppercase small fw-bold" style="letter-spacing:.06em;font-family:inherit">Prochaines échéances</h3>
                    <ul class="list-unstyled mb-0 small">
                        @foreach ($prochainesEcheances as $d)
                            <li class="d-flex justify-content-between py-1 border-bottom">
                                <span class="text-truncate me-2"><strong>{{ $d->code }}</strong> · {{ $d->client }}</span>
                                <span class="num text-muted flex-shrink-0">{{ date_fr($d->echeance) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
    @vite('resources/js/pages/graphiques.js')
@endpush
