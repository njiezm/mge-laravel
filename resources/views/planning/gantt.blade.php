@extends('layouts.app', ['titre' => $titre])

@php
    $r = app(\App\Support\Reglages::class);
    $feries = [];
    foreach (array_unique([$r->saisonDebut()->year, $r->saisonFin()->year, now()->year]) as $annee) {
        foreach (\App\Planification\JoursFeriesMartinique::pour($annee) as $date => $nom) {
            $feries[] = ['date' => $date, 'name' => $nom];
        }
    }
@endphp

@section('contenu')
<div class="page-entete">
    <div>
        <div class="page-entete__sur">Planning</div>
        <h1>{{ $titre }}</h1>
        <p class="page-entete__intro">{{ $mien ? 'Vos dossiers dans le temps, du début prévu à la fin prévue.' : 'Tous les dossiers de la saison, regroupés par collaborateur.' }} Les jours fériés de la Martinique sont surlignés.</p>
    </div>
    <div class="page-entete__actions">
        <div class="btn-group" role="group" aria-label="Échelle du planning">
            <button type="button" class="btn btn-light btn-sm" data-vue-gantt="Day" aria-pressed="false">Jour</button>
            <button type="button" class="btn btn-light btn-sm active" data-vue-gantt="Week" aria-pressed="true">Semaine</button>
            <button type="button" class="btn btn-light btn-sm" data-vue-gantt="Month" aria-pressed="false">Mois</button>
        </div>
        <button type="button" id="gantt-aujourdhui" class="btn btn-light btn-sm"><i class="bi bi-crosshair" aria-hidden="true"></i>Aujourd'hui</button>
    </div>
</div>

<section class="carte">
    <form id="filtres-gantt" class="barre-filtres">
        @unless ($mien)
            <div>
                <label for="g-user" class="form-label">Collaborateur</label>
                <select id="g-user" name="user_id" class="form-select">
                    <option value="">Tous</option>
                    @foreach ($utilisateurs as $u)<option value="{{ $u->id }}">{{ $u->nom_complet }}</option>@endforeach
                </select>
            </div>
        @endunless
        <div>
            <label for="g-statut" class="form-label">Statut</label>
            <select id="g-statut" name="statut" class="form-select">
                <option value="">Tous</option>
                @foreach (\App\Enums\StatutDossier::options() as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="g-pf" class="form-label">Portefeuille</label>
            <select id="g-pf" name="portefeuille" class="form-select">
                <option value="">Tous</option>
                @foreach ($portefeuilles as $p)<option value="{{ $p }}">{{ $p }}</option>@endforeach
            </select>
        </div>
        <div class="ms-auto d-flex flex-column align-items-end gap-1">
            <span id="gantt-compteur" class="chip" aria-live="polite">…</span>
            <div class="legende" aria-hidden="true">
                @foreach (\App\Enums\StatutDossier::ordonnes() as $s)
                    <span><i style="background: {{ $s->hex() }}"></i>{{ $s->libelle() }}</span>
                @endforeach
            </div>
        </div>
    </form>
    <div class="gantt-cadre">
        <div id="gantt" data-url="{{ route('planning.donnees') }}" data-mien="{{ $mien ? '1' : '0' }}" data-feries='@json($feries)'></div>
        <div id="gantt-vide" hidden>
            <x-etat-vide titre="Aucun dossier à afficher" icone="bi-bar-chart-steps" texte="Modifiez les filtres ou importez les dossiers de la saison." />
        </div>
    </div>
</section>
@endsection

@push('scripts')
    @vite('resources/js/pages/gantt.js')
@endpush
