@extends('layouts.app', ['titre' => $portee === 'miens' ? 'Mes dossiers' : 'Dossiers'])

@php
    use App\Enums\RoleDossier;
    $u = auth()->user();
@endphp

@section('contenu')
<div class="page-entete">
    <div>
        <div class="page-entete__sur">Dossiers</div>
        <h1>{{ $portee === 'miens' ? 'Mes dossiers' : 'Tous les dossiers' }}</h1>
        <p class="page-entete__intro">{{ $dossiers->total() }} dossier{{ $dossiers->total() > 1 ? 's' : '' }}. Triez en cliquant sur les en-têtes de colonnes.</p>
    </div>
    @if ($u->estEncadrement())
        <div class="page-entete__actions">
            <div class="btn-group" role="group" aria-label="Portée">
                <a href="{{ request()->fullUrlWithQuery(['portee' => 'miens', 'page' => null]) }}" class="btn btn-sm {{ $portee === 'miens' ? 'btn-primary' : 'btn-light' }}">Mes dossiers</a>
                <a href="{{ request()->fullUrlWithQuery(['portee' => 'tous', 'page' => null]) }}" class="btn btn-sm {{ $portee === 'tous' ? 'btn-primary' : 'btn-light' }}">Tout le cabinet</a>
            </div>
        </div>
    @endif
</div>

<section class="carte">
    <form class="barre-filtres" method="get" aria-label="Filtres">
        <input type="hidden" name="portee" value="{{ $portee }}">
        <input type="hidden" name="tri" value="{{ $tri }}">
        <input type="hidden" name="sens" value="{{ $sens }}">
        <div class="champ-recherche">
            <label for="q" class="form-label">Recherche</label>
            <input id="q" type="search" name="q" class="form-control" value="{{ $f['q'] ?? '' }}" placeholder="Code, client ou groupe">
        </div>
        <div>
            <label for="statut" class="form-label">Statut</label>
            <select id="statut" name="statut" class="form-select" data-soumettre-auto>
                <option value="">Tous</option>
                @foreach (\App\Enums\StatutDossier::options() as $v => $l)<option value="{{ $v }}" @selected(($f['statut'] ?? '') === $v)>{{ $l }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="portefeuille" class="form-label">Portefeuille</label>
            <select id="portefeuille" name="portefeuille" class="form-select" data-soumettre-auto>
                <option value="">Tous</option>
                @foreach ($portefeuilles as $p)<option value="{{ $p }}" @selected(($f['portefeuille'] ?? '') === $p)>{{ $p }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="type" class="form-label">Type</label>
            <select id="type" name="type" class="form-select" data-soumettre-auto>
                <option value="">Tous</option>
                @foreach ($types as $t)<option value="{{ $t }}" @selected(($f['type'] ?? '') === $t)>{{ $t }}</option>@endforeach
            </select>
        </div>
        @if ($portee === 'tous' && $utilisateurs->isNotEmpty())
            <div>
                <label for="user_id" class="form-label">Intervenant</label>
                <select id="user_id" name="user_id" class="form-select" data-soumettre-auto>
                    <option value="">Tous</option>
                    @foreach ($utilisateurs as $x)<option value="{{ $x->id }}" @selected((int) ($f['user_id'] ?? 0) === $x->id)>{{ $x->nom_complet }}</option>@endforeach
                </select>
            </div>
        @endif
        <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" name="retard" value="1" id="retard" @checked(request()->boolean('retard')) data-soumettre-auto>
            <label class="form-check-label" for="retard">En retard seulement</label>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-funnel" aria-hidden="true"></i>Filtrer</button>
            <a href="{{ route('dossiers.index', ['portee' => $portee]) }}" class="btn btn-light">Réinitialiser</a>
        </div>
    </form>

    @if ($dossiers->isEmpty())
        <x-etat-vide titre="Aucun dossier" icone="bi-folder2-open" texte="Aucun dossier ne correspond à ces critères." />
    @else
        <div class="table-responsive">
            <table class="table table-hover table-mg">
                <caption class="visually-hidden">Liste des dossiers</caption>
                <thead>
                    <tr>
                        <x-tri colonne="code" libelle="Dossier" :tri="$tri" :sens="$sens" />
                        <th scope="col">Intervenants</th>
                        <x-tri colonne="statut" libelle="Statut" :tri="$tri" :sens="$sens" />
                        <x-tri colonne="date_debut" libelle="Début" :tri="$tri" :sens="$sens" />
                        <x-tri colonne="date_fin" libelle="Fin" :tri="$tri" :sens="$sens" />
                        <x-tri colonne="echeance" libelle="Échéance" :tri="$tri" :sens="$sens" />
                        <x-tri colonne="heures_prevues" libelle="Heures" :tri="$tri" :sens="$sens" classe="text-end" />
                        <th scope="col" style="min-width:140px">Consommé</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($dossiers as $d)
                        @php $retard = $d->estEnRetard(); @endphp
                        <tr class="ligne-cliquable" data-href="{{ route('dossiers.show', $d) }}">
                            <td>
                                <a href="{{ route('dossiers.show', $d) }}" class="cellule-principale lien-fiche" title="Ouvrir la fiche du dossier">{{ $d->code }} <i class="bi bi-arrow-right-short" aria-hidden="true"></i></a>
                                <div class="cellule-secondaire text-truncate" style="max-width:300px">{{ $d->client }}@if ($d->portefeuille) · {{ $d->portefeuille }}@endif</div>
                            </td>
                            <td>
                                <div class="d-flex gap-1">
                                    @foreach ([RoleDossier::Collaborateur, RoleDossier::Chef, RoleDossier::Associe] as $r)
                                        @if ($x = $d->intervenant($r))
                                            <span class="avatar avatar--sm {{ $r === RoleDossier::Collaborateur ? '' : 'avatar--orange' }}" title="{{ $r->libelle() }} : {{ $x->nom_complet }}">{{ $x->initiales }}</span>
                                        @endif
                                    @endforeach
                                </div>
                            </td>
                            <td><x-badge-statut :statut="$d->statut" /></td>
                            <td class="num">{{ date_fr($d->date_debut) }}</td>
                            <td class="num">{{ date_fr($d->date_fin) }}</td>
                            <td class="num {{ $retard ? 'text-danger fw-bold' : '' }}">
                                {{ date_fr($d->echeance) }}
                                @if ($retard)<i class="bi bi-exclamation-circle ms-1" aria-label="En retard"></i>@endif
                            </td>
                            <td class="text-end num">{{ heures($d->heures_prevues) }}</td>
                            <td><x-jauge-heures :prevues="$d->heures_prevues" :realisees="$d->heures_realisees" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="carte__pied d-flex flex-wrap justify-content-between align-items-center gap-2">
            <form method="get" class="d-flex align-items-center gap-2">
                @foreach (request()->except(['par_page', 'page']) as $k => $v)
                    @if (is_string($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif
                @endforeach
                <label for="par_page" class="small text-muted text-nowrap">Lignes par page</label>
                <select id="par_page" name="par_page" class="form-select form-select-sm w-auto" data-soumettre-auto>
                    @foreach ([10, 25, 50, 100] as $n)<option value="{{ $n }}" @selected($dossiers->perPage() === $n)>{{ $n }}</option>@endforeach
                </select>
            </form>
            {{ $dossiers->links() }}
        </div>
    @endif
</section>
@endsection
