@extends('layouts.app', ['titre' => 'Journal d\'audit'])

@section('contenu')
<div class="page-entete">
    <div><div class="page-entete__sur">Administration</div><h1>Journal d'audit</h1><p class="page-entete__intro">Toutes les actions enregistrées : connexions, statuts, réaffectations, imports, exports, comptes.</p></div>
</div>
<section class="carte">
    <form class="barre-filtres" method="get">
        <div>
            <label for="action" class="form-label">Action</label>
            <select id="action" name="action" class="form-select" data-soumettre-auto>
                <option value="">Toutes</option>
                @foreach ($actions as $a)<option value="{{ $a }}" @selected(($f['action'] ?? '') === $a)>{{ \App\Services\Journal::libelle($a) }}</option>@endforeach
            </select>
        </div>
    </form>
    <div class="table-responsive">
        <table class="table table-mg table-sm">
            <thead><tr><th>Date</th><th>Personne</th><th>Action</th><th>Objet</th><th>Détail</th><th>IP</th></tr></thead>
            <tbody>
                @forelse ($entrees as $e)
                    <tr>
                        <td class="num text-nowrap">{{ $e->created_at?->format('d/m/Y H:i') }}</td>
                        <td>{{ $e->user?->nom_complet ?? 'Système' }}</td>
                        <td>{{ \App\Services\Journal::libelle($e->action) }}</td>
                        <td>@if ($e->cible_type === 'dossier' && $e->cible_id)<a href="{{ route('dossiers.show', $e->cible_id) }}">Dossier #{{ $e->cible_id }}</a>@else{{ $e->cible_type }}@endif</td>
                        <td class="small">{{ $e->message }}</td>
                        <td class="small text-muted">{{ $e->ip }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-etat-vide titre="Journal vide" icone="bi-journal" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="carte__pied">{{ $entrees->links() }}</div>
</section>
@endsection
