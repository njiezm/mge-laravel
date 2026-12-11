@extends('layouts.app', ['titre' => 'Répartition de la charge'])

@php
    $classe = function (array $v) {
        if ($v['charge'] <= 0) return 'vide';
        if ($v['charge'] > $v['capacite']) return 'surcharge';
        $t = $v['taux'];
        return $t >= 0.85 ? 'haute' : ($t >= 0.5 ? 'moyenne' : 'faible');
    };
@endphp

@section('contenu')
<div class="page-entete">
    <div>
        <div class="page-entete__sur">Encadrement</div>
        <h1>Répartition de la charge</h1>
        <p class="page-entete__intro">Heures ventilées par collaborateur et par mois, comparées à la capacité : jours ouvrés hors fériés de la Martinique × {{ heures($heuresParJour) }} par jour × temps de travail.</p>
    </div>
    <div class="page-entete__actions">
        <a href="{{ route('planning.global') }}" class="btn btn-light"><i class="bi bi-bar-chart-steps" aria-hidden="true"></i>Planning global</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4"><x-kpi libelle="Surcharges détectées" :valeur="count($surcharges)" icone="bi-person-exclamation" couleur="rouge" detail="Mois où la charge dépasse la capacité" /></div>
    <div class="col-md-4"><x-kpi libelle="Avancement de la campagne" :valeur="round($proj->avancement * 100).' %'" icone="bi-graph-up-arrow" couleur="vert" :detail="$proj->dossiersTermines.' / '.$proj->dossiersTotal.' liasses envoyées'" /></div>
    <div class="col-md-4"><x-kpi libelle="Fin estimée" :valeur="$proj->dateFinEstimee ? $proj->dateFinEstimee->translatedFormat('j M') : '—'" icone="bi-flag" :couleur="$proj->estEnRetard() ? 'orange' : 'indigo'" :detail="'Fin de saison : '.date_fr($proj->finSaison)" /></div>
</div>

<section class="carte mb-3">
    <div class="carte__entete">
        <div><h2>Charge par collaborateur et par mois</h2><p class="sous-titre">Heures prévues / capacité du mois</p></div>
        <div class="legende" aria-hidden="true">
            <span><i class="charge-cellule--faible"></i>&lt; 50 %</span><span><i class="charge-cellule--moyenne"></i>50–85 %</span><span><i class="charge-cellule--haute"></i>85–100 %</span><span><i class="charge-cellule--surcharge"></i>Surcharge</span>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-mg">
            <thead>
                <tr>
                    <th scope="col">Collaborateur</th>
                    @foreach ($mois as $m)<th scope="col" class="text-center">{{ ucfirst($m->translatedFormat('M Y')) }}</th>@endforeach
                    <th scope="col" class="text-end">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($lignes as $l)
                    <tr>
                        <th scope="row">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar--sm">{{ $l['user']->initiales }}</span>
                                <div><div class="fw-bold text-titre">{{ $l['user']->nom_complet }}</div><div class="cellule-secondaire fw-normal">{{ $l['user']->role->libelle() }}@if ($l['user']->temps_travail < 100) · {{ $l['user']->temps_travail }} %@endif</div></div>
                            </div>
                        </th>
                        @foreach ($l['mois'] as $v)
                            <td><div class="charge-cellule charge-cellule--{{ $classe($v) }}" title="{{ heures($v['charge']) }} / {{ heures($v['capacite']) }}">{{ $v['charge'] > 0 ? heures($v['charge'], false) : '—' }}<small>/ {{ heures($v['capacite'], false) }}</small></div></td>
                        @endforeach
                        <td class="text-end num fw-bold">{{ heures($l['total']) }}<div class="cellule-secondaire fw-normal">/ {{ heures($l['capacite']) }}</div></td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th scope="row">Cabinet</th>
                    @foreach ($totauxMois as $t)<td class="text-center num fw-bold">{{ heures($t['charge'], false) }}<div class="cellule-secondaire fw-normal">/ {{ heures($t['capacite'], false) }}</div></td>@endforeach
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
</section>

@if ($surcharges)
    <section class="carte">
        <div class="carte__entete"><h2>Surcharges et pistes de rééquilibrage</h2></div>
        <ul class="liste-alertes">
            @foreach ($surcharges as $s)
                <li class="alerte-ligne">
                    <div class="alerte-ligne__icone alerte-ligne__icone--critique"><i class="bi bi-person-exclamation" aria-hidden="true"></i></div>
                    <div>
                        <div class="alerte-ligne__titre">{{ $s['user']->nom_complet }} — {{ $s['mois']->translatedFormat('F Y') }}</div>
                        <p class="alerte-ligne__message">{{ heures($s['charge']) }} prévues pour {{ heures($s['capacite']) }} de capacité ({{ heures($s['charge'] - $s['capacite']) }} de trop). Depuis la fiche d'un de ses dossiers, « Réaffecter » propose les collaborateurs les moins chargés.</p>
                        <a href="{{ route('dossiers.index', ['portee' => 'tous', 'user_id' => $s['user']->id, 'tri' => 'date_debut']) }}" class="small">Voir ses dossiers</a>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>
@endif
@endsection
