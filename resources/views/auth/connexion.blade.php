@extends('layouts.invite', ['titre' => 'Connexion'])

@section('contenu')
    <h1 class="h3 mb-1">Connexion</h1>
    <p class="text-muted mb-4">Accédez au planning de la saison fiscale.</p>
    <form method="post" action="{{ route('login.store') }}" novalidate>
        @csrf
        <div class="mb-3">
            <label for="identifiant" class="form-label">E-mail ou code collaborateur</label>
            <input id="identifiant" name="identifiant" type="text" class="form-control @error('identifiant') is-invalid @enderror"
                   value="{{ old('identifiant') }}" autocomplete="username" autofocus required>
        </div>
        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-baseline">
                <label for="password" class="form-label">Mot de passe</label>
                <a href="{{ route('password.request') }}" class="small">Mot de passe oublié ?</a>
            </div>
            <input id="password" name="password" type="password" class="form-control" autocomplete="current-password" required>
        </div>
        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="remember" value="1" id="remember">
            <label class="form-check-label" for="remember">Rester connecté sur cet appareil</label>
        </div>
        <button class="btn btn-primary w-100 py-2">Se connecter <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
    </form>
    <p class="small text-muted mt-4 mb-0"><i class="bi bi-shield-lock me-1" aria-hidden="true"></i>Après plusieurs essais infructueux, la connexion est bloquée une minute.</p>
    <p class="small mt-2 mb-0"><a href="{{ route('guide-fichier') }}"><i class="bi bi-file-earmark-spreadsheet me-1" aria-hidden="true"></i>Guide du fichier Excel annuel</a></p>
@endsection
