@extends('layouts.invite', ['titre' => 'Nouveau mot de passe'])

@section('contenu')
    <h1 class="h3 mb-1">Nouveau mot de passe</h1>
    <p class="text-muted mb-4">12 caractères minimum, avec majuscule, minuscule, chiffre et symbole.</p>
    <form method="post" action="{{ route('password.update') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="mb-3">
            <label for="email" class="form-label">E-mail</label>
            <input id="email" name="email" type="email" class="form-control" value="{{ old('email', $email) }}" autocomplete="email" required>
        </div>
        <div class="mb-3">
            <label for="password" class="form-label">Nouveau mot de passe</label>
            <input id="password" name="password" type="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" required>
        </div>
        <div class="mb-4">
            <label for="password_confirmation" class="form-label">Confirmation</label>
            <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password" required>
        </div>
        <button class="btn btn-primary w-100 py-2">Réinitialiser</button>
    </form>
@endsection
