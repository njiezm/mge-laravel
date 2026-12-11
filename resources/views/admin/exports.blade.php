@extends('layouts.app', ['titre' => 'Exports'])

@section('contenu')
<div class="page-entete">
    <div><div class="page-entete__sur">Administration</div><h1>Exports</h1><p class="page-entete__intro">Téléchargez les données en CSV, Excel ou PDF, ou programmez un envoi régulier par e-mail.</p></div>
</div>
<div class="row g-3">
    <div class="col-xl-5">
        <section class="carte h-100">
            <div class="carte__entete"><h2>Export immédiat</h2></div>
            <form method="get" action="{{ route('admin.exports.telecharger') }}" class="carte__corps">
                <div class="mb-3">
                    <label for="jeu" class="form-label">Données</label>
                    <select id="jeu" name="jeu" class="form-select">@foreach ($jeux as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select>
                </div>
                <fieldset class="mb-4">
                    <legend class="form-label">Format</legend>
                    <div class="d-flex gap-3">
                        @foreach ($formats as $v => $l)
                            <div class="form-check"><input class="form-check-input" type="radio" name="format" value="{{ $v }}" id="f-{{ $v }}" @checked($v === 'xlsx')><label class="form-check-label" for="f-{{ $v }}">{{ $l }}</label></div>
                        @endforeach
                    </div>
                </fieldset>
                <button class="btn btn-primary"><i class="bi bi-download" aria-hidden="true"></i>Télécharger</button>
            </form>
        </section>
    </div>
    <div class="col-xl-7">
        <section class="carte h-100">
            <div class="carte__entete"><div><h2>Nouvel export planifié</h2><p class="sous-titre">Envoyé par e-mail en pièce jointe (tâche planifiée toutes les 5 minutes).</p></div></div>
            <form method="post" action="{{ route('admin.exports-planifies.store') }}" class="carte__corps row g-3">
                @csrf
                <div class="col-md-6"><label for="ep-nom" class="form-label">Nom</label><input id="ep-nom" name="nom" class="form-control" value="{{ old('nom', 'Point hebdomadaire') }}" required maxlength="120"></div>
                <div class="col-md-6"><label for="ep-jeu" class="form-label">Données</label><select id="ep-jeu" name="jeu" class="form-select">@foreach ($jeux as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></div>
                <div class="col-md-4"><label for="ep-format" class="form-label">Format</label><select id="ep-format" name="format" class="form-select">@foreach ($formats as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></div>
                <div class="col-md-4"><label for="ep-freq" class="form-label">Fréquence</label><select id="ep-freq" name="frequence" class="form-select"><option value="quotidien">Chaque jour</option><option value="hebdomadaire" selected>Chaque semaine</option><option value="mensuel">Chaque mois</option></select></div>
                <div class="col-md-2"><label for="ep-jour" class="form-label">Jour</label><input id="ep-jour" type="number" name="jour" min="1" max="28" value="1" class="form-control" aria-describedby="aide-jour"></div>
                <div class="col-md-2"><label for="ep-heure" class="form-label">Heure</label><input id="ep-heure" type="time" name="heure" value="08:00" class="form-control" required></div>
                <div class="col-12"><div id="aide-jour" class="form-text mt-0">Jour : 1 = lundi … 7 = dimanche (hebdomadaire), ou jour du mois (mensuel).</div></div>
                <div class="col-12"><label for="ep-dest" class="form-label">Destinataires</label><input id="ep-dest" name="destinataires" class="form-control" placeholder="associe@exemple.fr, chef@exemple.fr" required value="{{ old('destinataires') }}"></div>
                <div class="col-12"><button class="btn btn-primary"><i class="bi bi-calendar-plus" aria-hidden="true"></i>Programmer</button></div>
            </form>
        </section>
    </div>
    <div class="col-12">
        <section class="carte">
            <div class="carte__entete"><h2>Exports planifiés</h2></div>
            @if ($planifies->isEmpty())
                <x-etat-vide titre="Aucun export planifié" icone="bi-calendar2-week" />
            @else
                <div class="table-responsive">
                    <table class="table table-mg">
                        <thead><tr><th>Nom</th><th>Données</th><th>Fréquence</th><th>Destinataires</th><th>Dernier envoi</th><th>Prochain envoi</th><th class="text-end">Actions</th></tr></thead>
                        <tbody>
                            @foreach ($planifies as $p)
                                <tr>
                                    <td class="cellule-principale">{{ $p->nom }} @unless ($p->actif)<span class="badge-statut badge-statut--gris">En pause</span>@endunless</td>
                                    <td>{{ $jeux[$p->jeu] ?? $p->jeu }} · {{ strtoupper($p->format) }}</td>
                                    <td>{{ ['quotidien' => 'Quotidien', 'hebdomadaire' => 'Hebdomadaire', 'mensuel' => 'Mensuel'][$p->frequence] ?? $p->frequence }} à {{ $p->heure }}</td>
                                    <td class="small">{{ implode(', ', $p->listeDestinataires()) }}</td>
                                    <td class="small num">{{ $p->dernier_envoi_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td class="small num">{{ $p->prochain_envoi_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <form method="post" action="{{ route('admin.exports-planifies.envoyer', $p) }}">@csrf<button class="btn btn-sm btn-light" title="Envoyer maintenant"><i class="bi bi-send" aria-hidden="true"></i><span class="visually-hidden">Envoyer maintenant</span></button></form>
                                            <form method="post" action="{{ route('admin.exports-planifies.basculer', $p) }}">@csrf @method('patch')<button class="btn btn-sm btn-light">{{ $p->actif ? 'Pause' : 'Reprendre' }}</button></form>
                                            <form method="post" action="{{ route('admin.exports-planifies.destroy', $p) }}" data-confirmer="Supprimer l'export « {{ $p->nom }} » ?">@csrf @method('delete')<button class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="bi bi-trash" aria-hidden="true"></i><span class="visually-hidden">Supprimer</span></button></form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</div>
@endsection
