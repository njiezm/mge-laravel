@extends('layouts.app', ['titre' => 'Alertes'])

@section('contenu')
<div class="page-entete">
    <div>
        <div class="page-entete__sur">Planification intelligente</div>
        <h1>Alertes</h1>
        <p class="page-entete__intro">Retards, risques de dépassement, échéances proches et surcharges détectés automatiquement par les règles de planification, plus les alertes créées à la main.</p>
    </div>
</div>

<section class="carte">
    <form class="barre-filtres" method="get">
        <div>
            <label for="etat" class="form-label">État</label>
            <select id="etat" name="etat" class="form-select" data-soumettre-auto>
                @foreach (['ouvertes' => 'Ouvertes', 'levees' => 'Levées', 'toutes' => 'Toutes'] as $v => $l)
                    <option value="{{ $v }}" @selected($etat === $v)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="niveau" class="form-label">Niveau</label>
            <select id="niveau" name="niveau" class="form-select" data-soumettre-auto>
                <option value="">Tous</option>
                @foreach (\App\Enums\NiveauAlerte::cases() as $n)
                    <option value="{{ $n->value }}" @selected(($f['niveau'] ?? '') === $n->value)>{{ $n->libelle() }}</option>
                @endforeach
            </select>
        </div>
        <noscript><button class="btn btn-primary">Filtrer</button></noscript>
    </form>
    @if ($alertes->isEmpty())
        <x-etat-vide titre="Aucune alerte" icone="bi-check2-circle" texte="Rien à signaler avec ces filtres." />
    @else
        <ul class="liste-alertes">
            @foreach ($alertes as $a)
                @include('alertes._ligne', ['a' => $a])
            @endforeach
        </ul>
        <div class="carte__pied">{{ $alertes->links() }}</div>
    @endif
</section>
@endsection
