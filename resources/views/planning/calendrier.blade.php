@extends('layouts.app', ['titre' => 'Calendrier'])

@section('contenu')
<div class="page-entete">
    <div>
        <div class="page-entete__sur">Planning</div>
        <h1>Calendrier</h1>
        <p class="page-entete__intro">Les dossiers sur leur période de traitement. Les jours fériés de la Martinique sont hachurés.</p>
    </div>
</div>
<section class="carte">
    <div class="barre-filtres">
        @if ($utilisateurs->isNotEmpty())
            <div>
                <label for="cal-user" class="form-label">Afficher</label>
                <select id="cal-user" class="form-select">
                    <option value="moi">Mes dossiers</option>
                    <option value="tous">Tout le cabinet</option>
                    @foreach ($utilisateurs as $u)<option value="{{ $u->id }}">{{ $u->nom_complet }}</option>@endforeach
                </select>
            </div>
        @endif
        <fieldset>
            <legend class="form-label mb-1">Statuts</legend>
            <div class="d-flex flex-wrap gap-2">
                @foreach (\App\Enums\StatutDossier::ordonnes() as $s)
                    <div class="form-check form-check-inline m-0">
                        <input class="form-check-input" type="checkbox" name="cal-statut" value="{{ $s->value }}" id="cs-{{ $s->value }}" checked>
                        <label class="form-check-label small" for="cs-{{ $s->value }}"><x-badge-statut :statut="$s" /></label>
                    </div>
                @endforeach
            </div>
        </fieldset>
    </div>
    <div class="calendrier-cadre">
        <div id="calendrier" data-url="{{ route('calendrier.evenements') }}"></div>
    </div>
</section>
@endsection

@push('scripts')
    @vite('resources/js/pages/calendrier.js')
@endpush
