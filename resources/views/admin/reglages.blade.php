@extends('layouts.app', ['titre' => 'Réglages de saison'])

@section('contenu')
<div class="page-entete">
    <div>
        <div class="page-entete__sur">Administration</div>
        <h1>Réglages de saison</h1>
        <p class="page-entete__intro">Ces paramètres pilotent la planification : dates de saison, mois de ventilation, répartition des heures, seuils d'alerte.</p>
    </div>
    <div class="page-entete__actions">
        <form method="post" action="{{ route('admin.planification.analyser') }}">@csrf
            <button class="btn btn-orange"><i class="bi bi-stars" aria-hidden="true"></i>Relancer l'analyse de planification</button>
        </form>
    </div>
</div>

<form method="post" action="{{ route('admin.reglages.update') }}">
    @csrf @method('put')
    <div class="row g-3">
        <div class="col-xl-8">
            <section class="carte mb-3">
                <div class="carte__entete"><h2>Saison fiscale</h2></div>
                <div class="carte__corps row g-3">
                    <div class="col-md-12"><label for="cabinet_nom" class="form-label">Nom du cabinet</label><input id="cabinet_nom" name="cabinet_nom" class="form-control" value="{{ old('cabinet_nom', $r['cabinet_nom']) }}" required></div>
                    <div class="col-md-6"><label for="saison_debut" class="form-label">Début de saison</label><input id="saison_debut" type="date" name="saison_debut" class="form-control" value="{{ old('saison_debut', $r['saison_debut']) }}" required></div>
                    <div class="col-md-6"><label for="saison_fin" class="form-label">Fin de saison</label><input id="saison_fin" type="date" name="saison_fin" class="form-control" value="{{ old('saison_fin', $r['saison_fin']) }}" required></div>
                    <fieldset class="col-12">
                        <legend class="form-label">Mois de ventilation</legend>
                        <div class="d-flex flex-wrap gap-3">
                            @foreach ($moisSaison as $m)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="mois_ventilation[]" value="{{ $m->format('Y-m') }}" id="mv-{{ $m->format('Y-m') }}" @checked(in_array($m->format('Y-m'), $moisChoisis, true))>
                                    <label class="form-check-label" for="mv-{{ $m->format('Y-m') }}">{{ ucfirst($m->translatedFormat('F Y')) }}</label>
                                </div>
                            @endforeach
                        </div>
                        <div class="form-text">Si vous changez les dates de saison, enregistrez d'abord, puis ajustez les mois proposés.</div>
                    </fieldset>
                </div>
            </section>
            <section class="carte mb-3">
                <div class="carte__entete"><div><h2>Répartition et capacité</h2><p class="sous-titre">Appliquées à l'import : le collaborateur reçoit le reste des heures.</p></div></div>
                <div class="carte__corps row g-3">
                    <div class="col-md-4"><label for="part_chef" class="form-label">Part du chef de mission (%)</label><input id="part_chef" type="number" step="0.5" min="0" max="60" name="part_chef" class="form-control" value="{{ old('part_chef', $r['part_chef'] * 100) }}" required></div>
                    <div class="col-md-4"><label for="part_associe" class="form-label">Part de l'associé (%)</label><input id="part_associe" type="number" step="0.5" min="0" max="60" name="part_associe" class="form-control" value="{{ old('part_associe', $r['part_associe'] * 100) }}" required></div>
                    <div class="col-md-4"><label for="heures_par_jour" class="form-label">Heures par jour ouvré</label><input id="heures_par_jour" type="number" step="0.25" min="1" max="12" name="heures_par_jour" class="form-control" value="{{ old('heures_par_jour', $r['heures_par_jour']) }}" required></div>
                </div>
            </section>
            <section class="carte mb-3">
                <div class="carte__entete"><h2>Seuils de la planification intelligente</h2></div>
                <div class="carte__corps row g-3">
                    <div class="col-md-6"><label for="seuil_echeance_jours" class="form-label">Alerte « échéance proche » (jours)</label><input id="seuil_echeance_jours" type="number" min="1" max="60" name="seuil_echeance_jours" class="form-control" value="{{ old('seuil_echeance_jours', $r['seuil_echeance_jours']) }}" required></div>
                    <div class="col-md-6"><label for="seuil_risque_depassement" class="form-label">Risque de dépassement à partir de (% des heures)</label><input id="seuil_risque_depassement" type="number" min="50" max="100" name="seuil_risque_depassement" class="form-control" value="{{ old('seuil_risque_depassement', $r['seuil_risque_depassement'] * 100) }}" required></div>
                    <div class="col-md-6"><label for="seuil_justification_ventilation" class="form-label">Justification de ventilation obligatoire dès (h)</label><input id="seuil_justification_ventilation" type="number" min="1" max="200" step="0.5" name="seuil_justification_ventilation" class="form-control" value="{{ old('seuil_justification_ventilation', $r['seuil_justification_ventilation']) }}" required></div>
                    <div class="col-md-6"><label for="sla_heures_defaut" class="form-label">SLA par défaut (h)</label><input id="sla_heures_defaut" type="number" min="1" max="720" name="sla_heures_defaut" class="form-control" value="{{ old('sla_heures_defaut', $r['sla_heures_defaut']) }}" required></div>
                </div>
            </section>
            <section class="carte mb-3">
                <div class="carte__entete"><h2>Listes</h2></div>
                <div class="carte__corps row g-3">
                    <div class="col-md-6"><label for="types_dossier" class="form-label">Types de dossiers (un par ligne)</label><textarea id="types_dossier" name="types_dossier" rows="6" class="form-control">{{ old('types_dossier', implode("\n", (array) $r['types_dossier'])) }}</textarea></div>
                    <div class="col-md-6"><label for="portefeuilles" class="form-label">Portefeuilles (un par ligne)</label><textarea id="portefeuilles" name="portefeuilles" rows="6" class="form-control">{{ old('portefeuilles', implode("\n", (array) $r['portefeuilles'])) }}</textarea></div>
                </div>
            </section>
            <div class="d-flex justify-content-end mb-4"><button class="btn btn-primary btn-lg">Enregistrer les réglages</button></div>
        </div>
        <div class="col-xl-4">
            <section class="carte mb-3">
                <div class="carte__entete"><div><h2>Jours fériés (Martinique)</h2><p class="sous-titre">Calculés automatiquement, Pâques compris.</p></div></div>
                <ul class="list-unstyled mb-0 small">
                    @foreach ($feries as $date => $nom)
                        <li class="d-flex justify-content-between px-3 py-2 border-bottom"><span>{{ $nom }}</span><span class="num text-muted">{{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('D j M Y') }}</span></li>
                    @endforeach
                </ul>
            </section>
            <section class="carte">
                <div class="carte__entete"><h2>Temps réels</h2></div>
                <div class="carte__corps small">
                    <p class="mb-1">Source active : <strong>{{ $temps->libelle() }}</strong></p>
                    <p class="text-muted mb-0">Le connecteur Suite Expert est désactivé : les temps se saisissent dans les fiches ou s'importent en CSV (page Import).</p>
                </div>
            </section>
        </div>
    </div>
</form>
@endsection
