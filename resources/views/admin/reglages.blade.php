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

{{-- Couche IA (Claude) : formulaire séparé, la clé API n'est jamais réaffichée --}}
<section class="carte mb-4" id="ia" aria-labelledby="t-ia">
    <div class="carte__entete">
        <div>
            <h2 id="t-ia"><i class="bi bi-robot text-accent me-1" aria-hidden="true"></i>Intelligence artificielle (Claude)</h2>
            <p class="sous-titre">MG Planner calcule, Claude explique : l'IA résume et classe les résultats des règles, elle ne les remplace pas.</p>
        </div>
        @if ($ia->utilisable())
            <span class="badge-statut badge-statut--vert">Activée</span>
        @elseif ($ia->active())
            <span class="badge-statut badge-statut--orange">Activée, clé manquante</span>
        @else
            <span class="badge-statut badge-statut--gris">Désactivée</span>
        @endif
    </div>
    <div class="carte__corps">
        <div class="row g-4">
            <div class="col-xl-7">
                <form method="post" action="{{ route('admin.reglages.ia.update') }}" autocomplete="off">
                    @csrf @method('put')
                    <div class="form-check form-switch mb-3">
                        <input type="hidden" name="active" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="ia-active" name="active" value="1" @checked(old('active', $ia->active()))>
                        <label class="form-check-label fw-semibold" for="ia-active">Activer l'IA</label>
                        <div class="form-text">Synthèse de campagne et question libre sur le tableau de bord, suggestions de réaffectation expliquées.</div>
                    </div>

                    <div class="mb-3">
                        <label for="ia-cle" class="form-label">Clé API Anthropic</label>
                        <input id="ia-cle" type="password" name="cle_api" class="form-control @error('cle_api') is-invalid @enderror"
                               placeholder="{{ $ia->aUneCle() ? 'Clé enregistrée '.$ia->cleMasquee().' : laisser vide pour la garder' : 'sk-ant-…' }}"
                               autocomplete="new-password" spellcheck="false" aria-describedby="ia-cle-aide">
                        @error('cle_api')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div id="ia-cle-aide" class="form-text">
                            @if ($ia->aUneCle())
                                Clé enregistrée, se termine par <strong class="num">{{ mb_substr($ia->cleMasquee(), -4) }}</strong>. Pour la remplacer, collez la nouvelle clé ; sinon laissez le champ vide.
                            @else
                                Aucune clé enregistrée. Créez une clé dans la console Anthropic (console.anthropic.com › API Keys), puis collez-la ici.
                            @endif
                            Elle est chiffrée avant d'être enregistrée et n'est plus jamais affichée.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="ia-modele" class="form-label">Modèle</label>
                        <select id="ia-modele" name="modele" class="form-select">
                            @foreach (\App\Ia\ReglagesIa::modeles() as $id => $libelle)
                                <option value="{{ $id }}" @selected(old('modele', $ia->modele()) === $id)>{{ $libelle }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-check mb-3">
                        <input type="hidden" name="noms_dossiers" value="0">
                        <input class="form-check-input" type="checkbox" id="ia-noms" name="noms_dossiers" value="1" @checked(old('noms_dossiers', $ia->envoyerNomsDossiers()))>
                        <label class="form-check-label" for="ia-noms">Envoyer les noms des dossiers à l'IA</label>
                        <div class="form-text">Décoché (recommandé) : seuls les codes dossier partent vers l'IA, jamais le nom de la société.</div>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn btn-primary"><i class="bi bi-check2" aria-hidden="true"></i>Enregistrer les réglages de l'IA</button>
                    </div>
                </form>

                @if ($ia->aUneCle())
                    <div class="d-flex flex-wrap gap-2 mt-3 pt-3 border-top">
                        <form method="post" action="{{ route('admin.reglages.ia.tester') }}">@csrf
                            <button class="btn btn-light" data-desactiver-envoi><i class="bi bi-plug" aria-hidden="true"></i>Tester la connexion</button>
                        </form>
                        <form method="post" action="{{ route('admin.reglages.ia.cle.destroy') }}" data-confirmer="Supprimer la clé API ? L'IA sera désactivée.">@csrf @method('delete')
                            <button class="btn btn-outline-danger"><i class="bi bi-trash" aria-hidden="true"></i>Supprimer la clé</button>
                        </form>
                    </div>
                @endif
            </div>

            <div class="col-xl-5">
                <div class="encart-ia small">
                    <h3 class="h6 fw-bold"><i class="bi bi-shield-lock me-1" aria-hidden="true"></i>Ce qui part vers l'IA</h3>
                    <ul class="mb-3">
                        <li>Uniquement les données de planification déjà calculées par MG Planner : statuts, dates, heures prévues et réalisées, charge, capacité, projection, alertes.</li>
                        <li><strong>Dossiers :</strong> leur code (ex. « 41207 »). Le nom de la société ne part que si la case « Envoyer les noms des dossiers » est cochée.</li>
                        <li><strong>Personnes :</strong> toujours leur code collaborateur, jamais leur nom ni leur e-mail.</li>
                        <li>Jamais : pièces, commentaires, checklists, montants, comptes et mots de passe.</li>
                    </ul>
                    <h3 class="h6 fw-bold"><i class="bi bi-calculator me-1" aria-hidden="true"></i>Qui décide</h3>
                    <p class="mb-3">Les règles de MG Planner (jours ouvrés, fériés de la Martinique, capacité, échéances) restent la référence. L'IA ne propose jamais une personne que les règles jugent incompatible. Si elle est désactivée, lente ou en erreur, MG Planner continue avec les règles seules.</p>
                    <h3 class="h6 fw-bold"><i class="bi bi-receipt me-1" aria-hidden="true"></i>Coût et traçabilité</h3>
                    <p class="mb-1">Chaque appel est facturé sur le compte Anthropic du cabinet et inscrit au journal d'audit (modèle, jetons consommés). La synthèse n'est générée qu'à la demande.</p>
                    <p class="mb-0 text-muted">Ce mois-ci : <strong class="num">{{ $iaConso['appels'] }}</strong> appel(s), <span class="num">{{ number_format($iaConso['jetons_entree'], 0, ',', ' ') }}</span> jetons envoyés, <span class="num">{{ number_format($iaConso['jetons_sortie'], 0, ',', ' ') }}</span> jetons reçus.</p>
                    @if ($suggestionsReglesSeules)
                        <p class="mt-3 mb-0 text-warning-emphasis"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>Les suggestions de réaffectation restent calculées par les règles seules : le serveur est réglé sur <code>PLANIFICATION_SUGGESTIONS=regles</code> (mettre <code>auto</code> dans <code>.env</code> pour que l'IA les explique).</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
