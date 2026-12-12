@extends('layouts.public', ['titre' => 'Guide du fichier annuel'])

@php
    $aides = [
        'code' => ['Obligatoire', 'Identifiant unique du dossier, par exemple D1001. Il sert à reconnaître le dossier d\'une année sur l\'autre : si le code existe déjà, le dossier est mis à jour au lieu d\'être recréé.'],
        'client' => ['Conseillé', 'Nom de la société ou du client. S\'il est vide, le code dossier est affiché à la place.'],
        'groupe_client' => ['Facultatif', 'Groupe auquel appartient le client, pour regrouper plusieurs sociétés.'],
        'type' => ['Facultatif', 'Type de dossier (BIC IS, BNC, SCI…), tel que vous le nommez au cabinet.'],
        'portefeuille' => ['Facultatif', 'Portefeuille de rattachement.'],
        'collaborateur' => ['Conseillé', 'Code du collaborateur qui traite le dossier (son code de connexion MG Planner, par exemple COLLAB01).'],
        'chef' => ['Facultatif', 'Code du chef de mission.'],
        'associe' => ['Facultatif', 'Code de l\'associé.'],
        'heures_prevues' => ['Conseillé', 'Budget d\'heures du dossier, entre 0 et 2 000. La virgule est acceptée : 12,5. Les heures sont réparties entre collaborateur, chef et associé.'],
        'date_reception' => ['Facultatif', 'Date de réception des pièces. Elle sert à proposer les dates de travail.'],
        'echeance' => ['Conseillé', 'Date limite du dossier (dépôt de la liasse). Sans échéance, la date de fin prévue est utilisée.'],
        'date_debut' => ['Facultatif', 'Début prévu du travail. À remplir avec la date de fin, sinon MG Planner les calcule.'],
        'date_fin' => ['Facultatif', 'Fin prévue du travail. Elle ne peut pas précéder la date de début.'],
        'critere' => ['Facultatif', 'Nombre entier repris de l\'ancien fichier du cabinet (par exemple un niveau de priorité).'],
    ];
    $ancien = [
        'N°Dossier' => 'Code dossier',
        'Nom Société' => 'Client',
        'Collab 2025' => 'Collaborateur',
        'CDM 2025' => 'Chef de mission',
        'Associé' => 'Associé',
        'Temps prévi collab hors conso 2025' => 'Heures prévues',
        'Date réception' => 'Date réception',
        'Critère' => 'Critère',
    ];
@endphp

@section('contenu')
<div class="page-entete">
    <div>
        <div class="page-entete__sur">Guide public · sans connexion</div>
        <h1>Préparer le fichier Excel annuel des dossiers</h1>
        <p class="page-entete__intro">Chaque début de saison fiscale, la liste des dossiers du cabinet est importée dans MG Planner à partir d'un fichier Excel. Ce guide explique comment le préparer pour que l'import se passe du premier coup.</p>
    </div>
    <div class="page-entete__actions">
        <a href="{{ route('guide-fichier.modele') }}" class="btn btn-primary"><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i> Modèle vide</a>
        <a href="{{ route('guide-fichier.exemple') }}" class="btn btn-light"><i class="bi bi-file-earmark-check" aria-hidden="true"></i> Exemple rempli</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <section class="carte mb-3" aria-labelledby="t-etapes">
            <div class="carte__entete"><div><h2 id="t-etapes">Les étapes, pas à pas</h2></div></div>
            <div class="carte__corps">
                <ol class="guide-etapes">
                    <li><strong>Partez du bon fichier.</strong> Téléchargez le <a href="{{ route('guide-fichier.modele') }}">modèle vide</a>, ou gardez le fichier habituel du cabinet : ses anciens en-têtes sont reconnus (voir plus bas).</li>
                    <li><strong>Une ligne par dossier, une seule ligne d'en-têtes.</strong> Pas de lignes de titre fusionnées au-dessus, pas de sous-totaux. Les lignes entièrement vides sont ignorées.</li>
                    <li><strong>Remplissez au moins le code dossier.</strong> Ajoutez de préférence le client, le collaborateur, les heures prévues et l'échéance : ce sont eux qui font fonctionner le planning et les alertes.</li>
                    <li><strong>Utilisez les codes des collaborateurs</strong>, pas leurs noms : le même code que pour se connecter à MG Planner.</li>
                    <li><strong>Enregistrez en .xlsx</strong> (le .xls et le .csv sont aussi acceptés).</li>
                    <li><strong>Importez :</strong> un administrateur se connecte, ouvre <em>Administration › Imports</em> et dépose le fichier.</li>
                    <li><strong>Vérifiez l'aperçu.</strong> Rien n'est enregistré à cette étape : chaque ligne est contrôlée, les erreurs et avertissements sont listés ligne par ligne. Corrigez le fichier si besoin et déposez-le de nouveau.</li>
                    <li><strong>Confirmez.</strong> Si des codes collaborateurs n'existent pas encore, MG Planner propose de créer les comptes ou d'ignorer ces affectations. Les dates de travail manquantes sont calculées automatiquement, en jours ouvrés.</li>
                </ol>
            </div>
        </section>

        <section class="carte mb-3" aria-labelledby="t-colonnes">
            <div class="carte__entete"><div><h2 id="t-colonnes">Les colonnes du fichier</h2><p class="sous-titre">L'ordre des colonnes n'a pas d'importance. Les majuscules, accents et années en fin d'en-tête sont ignorés.</p></div></div>
            <div class="table-responsive">
                <table class="table table-mg mb-0">
                    <caption class="visually-hidden">Colonnes attendues dans le fichier annuel</caption>
                    <thead><tr><th scope="col">En-tête</th><th scope="col">Statut</th><th scope="col">Contenu attendu</th></tr></thead>
                    <tbody>
                        @foreach ($entetes as $cle => $libelle)
                            @php [$statut, $texte] = $aides[$cle] ?? ['Facultatif', '']; @endphp
                            <tr>
                                <th scope="row" class="text-nowrap">{{ $libelle }}</th>
                                <td><span class="badge {{ $statut === 'Obligatoire' ? 'text-bg-danger' : ($statut === 'Conseillé' ? 'text-bg-warning' : 'text-bg-light') }}">{{ $statut }}</span></td>
                                <td class="small">{{ $texte }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="carte mb-3" aria-labelledby="t-exemple">
            <div class="carte__entete"><div><h2 id="t-exemple">À quoi ressemble un fichier correct</h2><p class="sous-titre">Données inventées, pour l'exemple.</p></div></div>
            <div class="table-responsive">
                <table class="table table-mg table-sm mb-0 small">
                    <caption class="visually-hidden">Exemple de fichier annuel</caption>
                    <thead><tr>@foreach ($entetes as $libelle)<th scope="col" class="text-nowrap">{{ $libelle }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach ($exemples as $ligne)
                            <tr>@foreach ($ligne as $v)<td class="text-nowrap">{{ is_float($v) ? number_format($v, 1, ',', ' ') : $v }}</td>@endforeach</tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <div class="col-lg-4">
        <section class="carte mb-3" aria-labelledby="t-formats">
            <div class="carte__entete"><div><h2 id="t-formats">Formats acceptés</h2></div></div>
            <div class="carte__corps small">
                <p class="mb-2"><strong>Dates</strong> : une vraie date Excel, ou du texte au format 15/05/2027, 15/05/27, 2027-05-15, 15-05-2027 ou 15.05.2027.</p>
                <p class="mb-2"><strong>Heures</strong> : un nombre, avec virgule ou point (12,5 ou 12.5).</p>
                <p class="mb-0"><strong>Fichier</strong> : .xlsx, .xls ou .csv. Si le classeur a plusieurs feuilles, MG Planner choisit celle dont les en-têtes sont reconnus.</p>
            </div>
        </section>

        <section class="carte mb-3" aria-labelledby="t-ancien">
            <div class="carte__entete"><div><h2 id="t-ancien">L'ancien fichier du cabinet</h2><p class="sous-titre">Ces en-têtes sont reconnus tels quels.</p></div></div>
            <div class="carte__corps small">
                <ul class="list-unstyled mb-0">
                    @foreach ($ancien as $vieux => $nouveau)
                        <li class="d-flex justify-content-between gap-2 py-1 border-bottom"><span>« {{ $vieux }} »</span><span class="text-muted text-end">→ {{ $nouveau }}</span></li>
                    @endforeach
                </ul>
                <p class="mt-2 mb-0">L'année en fin d'en-tête (« Collab 2026 », « CDM 2027 »…) peut changer chaque saison : elle est ignorée.</p>
            </div>
        </section>

        <section class="carte mb-3" aria-labelledby="t-erreurs">
            <div class="carte__entete"><div><h2 id="t-erreurs">Erreurs fréquentes</h2></div></div>
            <div class="carte__corps small">
                <ul class="ps-3 mb-0">
                    <li class="mb-1"><strong>Code dossier manquant ou en double</strong> : chaque ligne doit avoir un code, différent des autres.</li>
                    <li class="mb-1"><strong>Heures non numériques</strong> : retirez le texte (« 12 h », « env. 10 ») pour ne garder que le nombre.</li>
                    <li class="mb-1"><strong>Date invalide</strong> : vérifiez le format, ou que la cellule n'est pas du texte mal saisi.</li>
                    <li class="mb-1"><strong>Date de fin avant la date de début</strong> : inversez-les ou laissez-les vides.</li>
                    <li><strong>Code collaborateur inconnu</strong> : vérifiez l'orthographe, ou laissez MG Planner créer le compte à la confirmation.</li>
                </ul>
            </div>
        </section>
    </div>
</div>
@endsection
