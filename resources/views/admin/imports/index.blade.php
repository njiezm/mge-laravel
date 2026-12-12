@extends('layouts.app', ['titre' => 'Import'])

@section('contenu')
<div class="page-entete">
    <div><div class="page-entete__sur">Administration</div><h1>Import des dossiers</h1><p class="page-entete__intro">Fichier Excel (.xlsx, .xls) ou CSV. Le fichier est d'abord analysé ligne par ligne ; rien n'est enregistré avant votre confirmation.</p></div>
    <div class="page-entete__actions"><a href="{{ route('guide-fichier') }}" class="btn btn-light" target="_blank" rel="noopener"><i class="bi bi-question-circle" aria-hidden="true"></i>Guide du fichier</a><a href="{{ route('admin.imports.modele') }}" class="btn btn-light"><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i>Modèle vide</a></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <section class="carte h-100">
            <div class="carte__entete"><h2>1. Téléverser le fichier des dossiers</h2></div>
            <form method="post" action="{{ route('admin.imports.store') }}" enctype="multipart/form-data" class="carte__corps">
                @csrf
                <label for="fichier" class="form-label">Fichier</label>
                <input id="fichier" type="file" name="fichier" class="form-control mb-2" accept=".xlsx,.xls,.csv" required>
                <p class="form-text">Colonnes reconnues : Code dossier (ou N°Dossier), Client (ou Nom Société), Groupe, Type, Portefeuille, Collaborateur (ou Collab 2025), Chef de mission (ou CDM 2025), Associé, Heures prévues (ou « Temps prévi collab hors conso »), Date réception, Échéance, Date début, Date fin, Critère. Les codes des personnes sont ceux des comptes.</p>
                <button class="btn btn-primary"><i class="bi bi-search" aria-hidden="true"></i>Analyser le fichier</button>
            </form>
        </section>
    </div>
    <div class="col-lg-5">
        <section class="carte h-100">
            <div class="carte__entete"><div><h2>Temps réels (CSV)</h2><p class="sous-titre">En attendant le connecteur Suite Expert.</p></div></div>
            <form method="post" action="{{ route('admin.imports.temps') }}" enctype="multipart/form-data" class="carte__corps">
                @csrf
                <label for="fichier_temps" class="form-label">Fichier CSV</label>
                <input id="fichier_temps" type="file" name="fichier_temps" class="form-control mb-2" accept=".csv,.txt" required>
                <p class="form-text">En-têtes : <code>code_dossier;code_collaborateur;date;heures;commentaire</code> (séparateur « ; » ou « , », dates JJ/MM/AAAA ou AAAA-MM-JJ).</p>
                <button class="btn btn-doux"><i class="bi bi-upload" aria-hidden="true"></i>Importer les temps</button>
            </form>
            @if ($e = session('erreurs_temps'))
                <div class="carte__pied"><div class="fw-bold small mb-1">Lignes ignorées :</div><ul class="small mb-0">@foreach ($e as $x)<li>{{ $x }}</li>@endforeach</ul></div>
            @endif
        </section>
    </div>
</div>

<section class="carte">
    <div class="carte__entete"><h2>Imports récents</h2></div>
    @if ($imports->isEmpty())
        <x-etat-vide titre="Aucun import" icone="bi-upload" texte="Téléchargez le modèle vide, remplissez-le puis téléversez-le." />
    @else
        <div class="table-responsive">
            <table class="table table-hover table-mg">
                <thead><tr><th>Date</th><th>Fichier</th><th>Par</th><th>État</th><th class="text-end">Lignes</th><th class="text-end">Valides</th><th class="text-end">Erreurs</th></tr></thead>
                <tbody>
                    @foreach ($imports as $i)
                        <tr>
                            <td class="num">{{ $i->created_at->format('d/m/Y H:i') }}</td>
                            <td><a href="{{ route('admin.imports.show', $i) }}" class="cellule-principale">{{ $i->nom_original }}</a></td>
                            <td>{{ $i->user?->nom_complet }}</td>
                            <td><span class="badge-statut badge-statut--{{ ['apercu' => 'indigo', 'en_attente' => 'orange', 'en_cours' => 'bleu', 'termine' => 'vert', 'echoue' => 'rouge'][$i->statut] ?? 'gris' }}">{{ $i->libelleStatut() }}</span></td>
                            <td class="text-end num">{{ $i->total_lignes }}</td>
                            <td class="text-end num">{{ $i->lignes_valides }}</td>
                            <td class="text-end num {{ $i->lignes_erreurs ? 'text-danger fw-bold' : '' }}">{{ $i->lignes_erreurs }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
