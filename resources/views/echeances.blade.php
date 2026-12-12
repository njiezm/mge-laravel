@extends('layouts.app', ['titre' => 'Échéances'])

@section('contenu')
<div class="page-entete">
    <div>
        <div class="page-entete__sur">Encadrement</div>
        <h1>Échéances</h1>
        <p class="page-entete__intro">Dossiers dont la liasse n'est pas envoyée, classés par échéance, avec le rapport entre heures réalisées et heures prévues.</p>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4"><x-kpi libelle="Échéances dépassées" :valeur="$compteurs['depassees']" icone="bi-exclamation-octagon" couleur="rouge" :lien="route('echeances', ['periode' => 'depassees'])" /></div>
    <div class="col-md-4"><x-kpi libelle="Sous 7 jours" :valeur="$compteurs['7']" icone="bi-hourglass-split" couleur="orange" :lien="route('echeances', ['periode' => '7'])" /></div>
    <div class="col-md-4"><x-kpi libelle="Sous 30 jours" :valeur="$compteurs['30']" icone="bi-calendar-week" couleur="indigo" :lien="route('echeances', ['periode' => '30'])" /></div>
</div>

<section class="carte">
    <form class="barre-filtres" method="get">
        <div>
            <label for="periode" class="form-label">Période</label>
            <select id="periode" name="periode" class="form-select" data-soumettre-auto>
                @foreach (['depassees' => 'Dépassées', '7' => 'Sous 7 jours', '30' => 'Sous 30 jours', 'toutes' => 'Toutes'] as $v => $l)
                    <option value="{{ $v }}" @selected($periode === $v)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="statut" class="form-label">Statut</label>
            <select id="statut" name="statut" class="form-select" data-soumettre-auto>
                <option value="">Tous</option>
                @foreach (\App\Enums\StatutDossier::options() as $v => $l)@if ($v !== 'liasse_envoyee')<option value="{{ $v }}" @selected(($f['statut'] ?? '') === $v)>{{ $l }}</option>@endif @endforeach
            </select>
        </div>
        <div>
            <label for="portefeuille" class="form-label">Portefeuille</label>
            <select id="portefeuille" name="portefeuille" class="form-select" data-soumettre-auto>
                <option value="">Tous</option>
                @foreach ($portefeuilles as $p)<option value="{{ $p }}" @selected(($f['portefeuille'] ?? '') === $p)>{{ $p }}</option>@endforeach
            </select>
        </div>
        <noscript><button class="btn btn-primary">Filtrer</button></noscript>
    </form>
    @if ($dossiers->isEmpty())
        <x-etat-vide titre="Aucune échéance sur cette période" icone="bi-calendar-check" />
    @else
        <div class="table-responsive">
            <table class="table table-hover table-mg">
                <thead>
                    <tr>
                        <th scope="col">Échéance</th><th scope="col">Dossier</th><th scope="col">Collaborateur</th><th scope="col">Statut</th>
                        <th scope="col" class="text-end">Prévues</th><th scope="col" class="text-end">Réalisées</th><th scope="col" style="min-width:160px">Ratio réalisé / prévu</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($dossiers as $d)
                        @php $jours = (int) today()->diffInDays($d->echeance, false); @endphp
                        <tr class="ligne-cliquable" data-href="{{ route('dossiers.show', $d) }}">
                            <td class="num">
                                <span class="fw-bold {{ $jours < 0 ? 'text-danger' : ($jours <= 7 ? 'text-warning' : '') }}">{{ date_fr($d->echeance) }}</span>
                                <div class="cellule-secondaire">{{ $jours < 0 ? 'il y a '.abs($jours).' j' : ($jours === 0 ? 'aujourd\'hui' : 'dans '.$jours.' j') }}</div>
                            </td>
                            <td><a href="{{ route('dossiers.show', $d) }}" class="cellule-principale lien-fiche" title="Ouvrir la fiche du dossier">{{ $d->code }} <i class="bi bi-arrow-right-short" aria-hidden="true"></i></a><div class="cellule-secondaire">{{ $d->client }}</div></td>
                            <td>{{ $d->intervenant(\App\Enums\RoleDossier::Collaborateur)?->nom_complet ?? '—' }}</td>
                            <td><x-badge-statut :statut="$d->statut" /></td>
                            <td class="text-end num">{{ heures($d->heures_prevues) }}</td>
                            <td class="text-end num">{{ heures($d->heures_realisees) }}</td>
                            <td><x-jauge-heures :prevues="$d->heures_prevues" :realisees="$d->heures_realisees" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="carte__pied">{{ $dossiers->links() }}</div>
    @endif
</section>
@endsection
