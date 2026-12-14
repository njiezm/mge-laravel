@extends('layouts.app', ['titre' => 'Import · '.$import->nom_original])

@php
    $lignes = collect($r['lignes'] ?? []);
    $erreurs = $lignes->filter(fn ($l) => ! empty($l['erreurs']));
    $exec = $r['execution'] ?? null;
    $libellesRoles = ['collaborateur' => 'Collaborateur', 'chef' => 'Chef de mission', 'associe' => 'Associé'];
@endphp

@section('contenu')
<nav class="mb-2 small"><a href="{{ route('admin.imports.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Imports</a></nav>
<div class="page-entete">
    <div>
        <div class="page-entete__sur">Import · {{ $import->libelleStatut() }}</div>
        <h1>{{ $import->nom_original }}</h1>
        <p class="page-entete__intro">Feuille « {{ $r['feuille'] ?? '?' }} » · {{ $import->total_lignes }} lignes analysées le {{ $import->created_at->format('d/m/Y à H:i') }}.</p>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-3"><x-kpi libelle="Lignes" :valeur="$import->total_lignes" icone="bi-list-ol" couleur="navy" /></div>
    <div class="col-md-3"><x-kpi libelle="Valides" :valeur="$import->lignes_valides" icone="bi-check2-circle" couleur="vert" /></div>
    <div class="col-md-3"><x-kpi libelle="En erreur" :valeur="$import->lignes_erreurs" icone="bi-x-octagon" couleur="rouge" detail="Ignorées à l'import" /></div>
    <div class="col-md-3"><x-kpi libelle="Personnes inconnues" :valeur="count($r['manquants'] ?? [])" icone="bi-person-plus" couleur="orange" /></div>
</div>

@if ($exec)
    <section class="carte carte--accent mb-3">
        <div class="carte__entete"><h2><i class="bi bi-check2-all text-success me-1" aria-hidden="true"></i>Rapport d'exécution</h2></div>
        <div class="carte__corps">
            <p class="mb-2"><strong>{{ $exec['crees'] }}</strong> dossier(s) créé(s), <strong>{{ $exec['mis_a_jour'] }}</strong> mis à jour, <strong>{{ $exec['ignores'] }}</strong> ligne(s) ignorée(s).</p>
            @if (! empty($exec['comptes_crees']))
                <p class="mb-1"><strong>{{ count($exec['comptes_crees']) }} compte(s) créé(s)</strong> avec une adresse provisoire à corriger dans « Comptes », puis à doter d'un mot de passe provisoire :</p>
                <p class="small">@foreach ($exec['comptes_crees'] as $c)<span class="chip me-1 mb-1">{{ $c['code'] }} · {{ $c['role'] }}</span>@endforeach</p>
            @endif
            @if (! empty($exec['avertissements']))
                <details><summary class="small">Avertissements ({{ count($exec['avertissements']) }})</summary><ul class="small mt-2">@foreach ($exec['avertissements'] as $a)<li>{{ $a }}</li>@endforeach</ul></details>
            @endif
        </div>
    </section>
@endif
@if ($import->estEnCours())
    @php $etat = $import->etat(); @endphp
    <section class="carte mb-3" id="suivi-import" data-url="{{ route('admin.imports.progression', $import) }}">
        <div class="carte__corps">
            <div class="d-flex align-items-center gap-2 mb-2" role="status" aria-live="polite">
                <span class="spinner-border spinner-border-sm text-primary" aria-hidden="true"></span>
                <strong data-suivi="titre">{{ $etat['statut'] === 'en_attente' ? 'Import en attente de traitement' : 'Import en cours' }}</strong>
                <span class="text-muted small ms-auto" data-suivi="detail">
                    @if ($etat['lots']) Lot {{ $etat['lot'] }} sur {{ $etat['lots'] }} · {{ $etat['lignes'] }} / {{ $etat['total'] }} ligne(s) @endif
                </span>
            </div>
            <div class="progress" style="height:10px" role="progressbar" aria-label="Avancement de l'import" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $etat['pourcentage'] }}">
                <div class="progress-bar progress-bar-striped progress-bar-animated" data-suivi="barre" style="width: {{ $etat['lots'] ? $etat['pourcentage'] : 100 }}%"></div>
            </div>
            <p class="small text-muted mt-2 mb-0">Cette page se met à jour seule ; le rapport s'affiche à la fin.</p>
            <div class="alert alert-warning mt-3 mb-0" data-suivi="bloque" @if (! $etat['bloque']) hidden @endif>
                <p class="mb-2"><strong>L'import n'avance pas.</strong>
                    Il attend un traitement en arrière-plan que rien n'exécute sur le serveur, ou il a été coupé en route.
                    « Lancer maintenant » le traite tout de suite, sur cette page (les dossiers déjà importés sont mis à jour, pas dupliqués).</p>
                @if (config('queue.default') !== 'sync')
                    <p class="small mb-2">Pour que les prochains imports se fassent directement : <code>QUEUE_CONNECTION=sync</code> dans le <code>.env</code> du serveur, puis <code>php artisan config:cache</code>.</p>
                @endif
                <form method="post" action="{{ route('admin.imports.relancer', $import) }}" class="m-0">@csrf
                    <button class="btn btn-warning btn-sm" data-desactiver-envoi><i class="bi bi-play-fill" aria-hidden="true"></i>Lancer maintenant</button>
                </form>
            </div>
        </div>
    </section>
    @push('scripts')
    <script>
        (function () {
            var bloc = document.getElementById('suivi-import');
            if (!bloc) return;
            var champ = function (nom) { return bloc.querySelector('[data-suivi="' + nom + '"]'); };
            var arrete = false;
            // « Lancer maintenant » envoyé : on laisse la requête finir sans recharger la page.
            bloc.addEventListener('submit', function () { arrete = true; });
            function suivre() {
                if (arrete) return;
                fetch(bloc.dataset.url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
                    .then(function (r) { return r.ok ? r.json() : null; })
                    .then(function (e) {
                        if (!e) return setTimeout(suivre, 5000);
                        if (!e.en_cours) { location.reload(); return; }
                        champ('titre').textContent = e.statut === 'en_attente' ? 'Import en attente de traitement' : 'Import en cours';
                        champ('detail').textContent = e.lots ? 'Lot ' + e.lot + ' sur ' + e.lots + ' · ' + e.lignes + ' / ' + e.total + ' ligne(s)' : '';
                        champ('barre').style.width = (e.lots ? e.pourcentage : 100) + '%';
                        champ('barre').parentElement.setAttribute('aria-valuenow', e.pourcentage);
                        champ('bloque').hidden = !e.bloque;
                        setTimeout(suivre, 2000);
                    })
                    .catch(function () { setTimeout(suivre, 5000); });
            }
            setTimeout(suivre, 2000);
        })();
    </script>
    @endpush
@endif
@if (! empty($r['echec']))
    <div class="alert alert-danger">L'import a échoué : {{ $r['echec'] }}</div>
@endif

@if ($import->statut === 'apercu')
    <section class="carte mb-3">
        <div class="carte__entete"><h2>2. Confirmer l'import</h2></div>
        <form method="post" action="{{ route('admin.imports.confirmer', $import) }}" class="carte__corps">
            @csrf
            @if (! empty($r['manquants']))
                <p class="mb-2">Ces codes n'existent pas encore parmi les comptes :</p>
                <p>@foreach ($r['manquants'] as $code => $role)<span class="chip me-1 mb-1">{{ $code }} · {{ $libellesRoles[$role] ?? $role }}</span>@endforeach</p>
                <div class="form-check mb-1">
                    <input class="form-check-input" type="radio" name="choix_manquants" id="cm-creer" value="creer" onchange="this.form.creer_manquants.value=1;this.form.ignorer_manquants.value=0">
                    <label class="form-check-label" for="cm-creer">Créer ces comptes (mot de passe provisoire, changement obligatoire, adresse à corriger ensuite)</label>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="radio" name="choix_manquants" id="cm-ignorer" value="ignorer" onchange="this.form.creer_manquants.value=0;this.form.ignorer_manquants.value=1">
                    <label class="form-check-label" for="cm-ignorer">Ne pas les créer : les dossiers sont importés sans ces intervenants</label>
                </div>
                <input type="hidden" name="creer_manquants" value="0"><input type="hidden" name="ignorer_manquants" value="0">
            @endif
            <p class="small text-muted">Les dossiers existants (même code) sont mis à jour sans perdre leur statut. Les dates sont proposées en jours ouvrés à partir de la réception, la répartition suit les réglages ({{ round(app(\App\Support\Reglages::class)->partChef() * 100) }} % chef, {{ round(app(\App\Support\Reglages::class)->partAssocie() * 100) }} % associé).</p>
            @php
                $tailleLot = (int) config('mgp.import_taille_lot');
                $grosFichier = $import->lignes_valides > (int) config('mgp.import_seuil_gros_fichier');
                $sync = config('queue.default') === 'sync';
            @endphp
            @if ($grosFichier)
                <div class="alert alert-warning d-flex gap-2" role="status">
                    <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                    <div>
                        <strong>Gros fichier : {{ $import->lignes_valides }} lignes.</strong>
                        Elles seront traitées par lots de {{ $tailleLot }} ({{ (int) ceil($import->lignes_valides / max(1, $tailleLot)) }} lots).
                        @if ($sync)
                            L'écran peut mettre plusieurs minutes à répondre : ne fermez pas la page et ne cliquez pas deux fois. Si le serveur coupe la requête, les lots déjà traités sont conservés ; relancez le même fichier pour terminer (les dossiers existants sont mis à jour, pas dupliqués).
                        @else
                            Le traitement se fait en arrière-plan : revenez sur cette page pour suivre la progression.
                        @endif
                    </div>
                </div>
            @endif
            <button class="btn btn-primary" @disabled($import->lignes_valides === 0) data-desactiver-envoi><i class="bi bi-play-fill" aria-hidden="true"></i>Importer {{ $import->lignes_valides }} ligne(s) valide(s)</button>
        </form>
    </section>
@endif

@if ($erreurs->isNotEmpty())
    <section class="carte mb-3">
        <div class="carte__entete"><h2 class="text-danger">Rapport d'erreurs</h2></div>
        <div class="table-responsive">
            <table class="table table-mg table-sm">
                <thead><tr><th>Ligne</th><th>Code</th><th>Erreurs</th></tr></thead>
                <tbody>@foreach ($erreurs as $l)<tr><td class="num">{{ $l['numero'] }}</td><td><code>{{ $l['donnees']['code'] ?: '—' }}</code></td><td class="small text-danger">{{ implode(' ', $l['erreurs']) }}</td></tr>@endforeach</tbody>
            </table>
        </div>
    </section>
@endif

<section class="carte">
    <div class="carte__entete"><div><h2>Aperçu</h2><p class="sous-titre">50 premières lignes · colonnes reconnues : {{ implode(', ', $r['colonnes'] ?? []) }}</p></div></div>
    <div class="table-responsive">
        <table class="table table-mg table-sm">
            <thead><tr><th>Ligne</th><th>Code</th><th>Client</th><th>Intervenants</th><th class="text-end">Heures</th><th>Réception</th><th>Échéance</th><th>Contrôle</th></tr></thead>
            <tbody>
                @foreach ($lignes->take(50) as $l)
                    @php $d = $l['donnees']; @endphp
                    <tr class="{{ $l['erreurs'] ? 'table-danger' : '' }}">
                        <td class="num">{{ $l['numero'] }}</td>
                        <td><code>{{ $d['code'] }}</code> @if ($l['nouveau'] ?? false)<span class="chip">nouveau</span>@endif</td>
                        <td>{{ $d['client'] }}</td>
                        <td class="small">{{ implode(' / ', $d['intervenants'] ?? []) ?: '—' }}</td>
                        <td class="text-end num">{{ heures($d['heures_prevues']) }}</td>
                        <td class="num">{{ $d['date_reception'] ? \Illuminate\Support\Carbon::parse($d['date_reception'])->format('d/m/Y') : '—' }}</td>
                        <td class="num">{{ $d['echeance'] ? \Illuminate\Support\Carbon::parse($d['echeance'])->format('d/m/Y') : '—' }}</td>
                        <td class="small">
                            @if ($l['erreurs'])<span class="text-danger"><i class="bi bi-x-circle" aria-hidden="true"></i> {{ implode(' ', $l['erreurs']) }}</span>
                            @elseif ($l['avertissements'])<span class="text-warning"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> {{ implode(' ', $l['avertissements']) }}</span>
                            @else<span class="text-success"><i class="bi bi-check2" aria-hidden="true"></i> OK</span>@endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection
