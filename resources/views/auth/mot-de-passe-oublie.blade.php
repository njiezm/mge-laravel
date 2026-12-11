@extends('layouts.invite', ['titre' => 'Mot de passe oublié'])

@section('contenu')
    <h1 class="h3 mb-1">Mot de passe oublié</h1>
    <p class="text-muted mb-4">Indiquez votre adresse e-mail : vous recevrez un lien pour choisir un nouveau mot de passe.</p>
    <form method="post" action="{{ route('password.email') }}" novalidate>
        @csrf
        <div class="mb-4">
            <label for="email" class="form-label">E-mail</label>
            <input id="email" name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" autocomplete="email" required autofocus>
        </div>
        <button class="btn btn-primary w-100 py-2">Envoyer le lien</button>
    </form>
    <p class="mt-4 mb-0 small"><a href="{{ route('login') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Retour à la connexion</a></p>
@endsection
