@extends('layouts.app', ['titre' => $utilisateur->exists ? 'Modifier un compte' : 'Nouveau compte'])

@section('contenu')
<nav class="mb-2 small"><a href="{{ route('admin.utilisateurs.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Comptes</a></nav>
<div class="page-entete">
    <div>
        <div class="page-entete__sur">Administration</div>
        <h1>{{ $utilisateur->exists ? $utilisateur->nom_complet : 'Nouveau compte' }}</h1>
        @unless ($utilisateur->exists)<p class="page-entete__intro">Un mot de passe provisoire sera généré ; la personne devra le changer à sa première connexion.</p>@endunless
    </div>
</div>
<form method="post" action="{{ $utilisateur->exists ? route('admin.utilisateurs.update', $utilisateur) : route('admin.utilisateurs.store') }}" class="carte" style="max-width:760px">
    @csrf
    @if ($utilisateur->exists) @method('put') @endif
    <div class="carte__corps row g-3">
        <div class="col-md-6"><label for="prenom" class="form-label">Prénom</label><input id="prenom" name="prenom" class="form-control" value="{{ old('prenom', $utilisateur->prenom) }}" maxlength="120" autocomplete="off"></div>
        <div class="col-md-6"><label for="nom" class="form-label">Nom</label><input id="nom" name="nom" class="form-control @error('nom') is-invalid @enderror" value="{{ old('nom', $utilisateur->nom) }}" maxlength="120" required autocomplete="off"></div>
        <div class="col-md-4"><label for="code" class="form-label">Code</label><input id="code" name="code" class="form-control text-uppercase @error('code') is-invalid @enderror" value="{{ old('code', $utilisateur->code) }}" maxlength="40" required aria-describedby="aide-code"><div id="aide-code" class="form-text">Le code utilisé dans le fichier Excel (ex. « JRO »).</div></div>
        <div class="col-md-8"><label for="email" class="form-label">E-mail</label><input id="email" name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $utilisateur->email) }}" required autocomplete="off"></div>
        <div class="col-md-6">
            <label for="role" class="form-label">Rôle</label>
            <select id="role" name="role" class="form-select">
                @foreach (\App\Enums\Role::options() as $v => $l)<option value="{{ $v }}" @selected(old('role', $utilisateur->role?->value) === $v)>{{ $l }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-6"><label for="temps_travail" class="form-label">Temps de travail (%)</label><input id="temps_travail" name="temps_travail" type="number" min="10" max="100" step="5" class="form-control" value="{{ old('temps_travail', $utilisateur->temps_travail ?? 100) }}" aria-describedby="aide-tt"><div id="aide-tt" class="form-text">Module la capacité mensuelle (temps partiel).</div></div>
    </div>
    <div class="carte__pied d-flex gap-2 justify-content-end">
        <a href="{{ route('admin.utilisateurs.index') }}" class="btn btn-light">Annuler</a>
        <button class="btn btn-primary">{{ $utilisateur->exists ? 'Enregistrer' : 'Créer le compte' }}</button>
    </div>
</form>
@endsection
