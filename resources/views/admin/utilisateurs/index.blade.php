@extends('layouts.app', ['titre' => 'Comptes'])

@section('contenu')
<div class="page-entete">
    <div>
        <div class="page-entete__sur">Administration</div>
        <h1>Comptes utilisateurs</h1>
        <p class="page-entete__intro">Un compte n'est jamais supprimé : il est désactivé, pour conserver l'historique des dossiers.</p>
    </div>
    <div class="page-entete__actions">
        <a href="{{ route('admin.utilisateurs.create') }}" class="btn btn-primary"><i class="bi bi-person-plus" aria-hidden="true"></i>Nouveau compte</a>
    </div>
</div>

@if ($mdp = session('mot_de_passe_provisoire'))
    <div class="alert alert-warning" role="alert">
        <div class="fw-bold mb-1"><i class="bi bi-key me-1" aria-hidden="true"></i>Mot de passe provisoire de {{ $mdp['code'] }} ({{ $mdp['email'] }})</div>
        <code class="fs-6 user-select-all">{{ $mdp['mdp'] }}</code>
        <div class="small mt-1">Transmettez-le par un canal sûr : il ne sera plus affiché. La personne devra le changer à sa première connexion.</div>
    </div>
@endif

<section class="carte">
    <form class="barre-filtres" method="get">
        <div class="champ-recherche"><label for="q" class="form-label">Recherche</label><input id="q" name="q" type="search" class="form-control" value="{{ $f['q'] ?? '' }}" placeholder="Nom, e-mail ou code"></div>
        <div>
            <label for="role" class="form-label">Rôle</label>
            <select id="role" name="role" class="form-select" data-soumettre-auto>
                <option value="">Tous</option>
                @foreach (\App\Enums\Role::options() as $v => $l)<option value="{{ $v }}" @selected(($f['role'] ?? '') === $v)>{{ $l }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="etat" class="form-label">État</label>
            <select id="etat" name="etat" class="form-select" data-soumettre-auto>
                @foreach (['actifs' => 'Actifs', 'inactifs' => 'Désactivés', 'tous' => 'Tous'] as $v => $l)<option value="{{ $v }}" @selected($etat === $v)>{{ $l }}</option>@endforeach
            </select>
        </div>
        <button class="btn btn-primary"><i class="bi bi-funnel" aria-hidden="true"></i>Filtrer</button>
    </form>
    <div class="table-responsive">
        <table class="table table-hover table-mg">
            <thead><tr><th>Personne</th><th>Code</th><th>Rôle</th><th class="text-end">Dossiers</th><th>Dernière connexion</th><th>État</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
                @forelse ($utilisateurs as $x)
                    <tr class="{{ $x->actif ? '' : 'opacity-75' }}">
                        <td><div class="d-flex align-items-center gap-2"><span class="avatar avatar--sm">{{ $x->initiales }}</span><div><div class="cellule-principale">{{ $x->nom_complet }}</div><div class="cellule-secondaire">{{ $x->email }}</div></div></div></td>
                        <td><code>{{ $x->code }}</code></td>
                        <td>{{ $x->role->libelle() }}@if ($x->temps_travail < 100)<div class="cellule-secondaire">{{ $x->temps_travail }} %</div>@endif</td>
                        <td class="text-end num">{{ $x->affectations_count }}</td>
                        <td class="small text-muted">{{ $x->derniere_connexion_at?->diffForHumans() ?? 'jamais' }}@if ($x->doit_changer_mdp)<div><span class="badge-statut badge-statut--orange badge-statut--sans-point">Mot de passe provisoire</span></div>@endif</td>
                        <td>{!! $x->actif ? '<span class="badge-statut badge-statut--vert">Actif</span>' : '<span class="badge-statut badge-statut--gris">Désactivé</span>' !!}</td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('admin.utilisateurs.edit', $x) }}" class="btn btn-sm btn-light" title="Modifier"><i class="bi bi-pencil" aria-hidden="true"></i><span class="visually-hidden">Modifier {{ $x->nom_complet }}</span></a>
                                <form method="post" action="{{ route('admin.utilisateurs.mot-de-passe', $x) }}" data-confirmer="Générer un nouveau mot de passe provisoire pour {{ $x->nom_complet }} ?">@csrf @method('patch')
                                    <button class="btn btn-sm btn-light" title="Nouveau mot de passe provisoire"><i class="bi bi-key" aria-hidden="true"></i><span class="visually-hidden">Mot de passe provisoire</span></button>
                                </form>
                                @unless ($x->is(auth()->user()))
                                    <form method="post" action="{{ route('admin.utilisateurs.activation', $x) }}" data-confirmer="{{ $x->actif ? 'Désactiver' : 'Réactiver' }} le compte de {{ $x->nom_complet }} ?">@csrf @method('patch')
                                        <button class="btn btn-sm {{ $x->actif ? 'btn-outline-danger' : 'btn-outline-success' }}">{{ $x->actif ? 'Désactiver' : 'Réactiver' }}</button>
                                    </form>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-etat-vide titre="Aucun compte" icone="bi-people" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="carte__pied">{{ $utilisateurs->links() }}</div>
</section>
@endsection
