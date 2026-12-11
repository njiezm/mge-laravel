@extends($obligatoire ? 'layouts.invite' : 'layouts.app', ['titre' => 'Mot de passe'])

@section('contenu')
    <div class="{{ $obligatoire ? '' : 'carte carte__corps' }}" style="{{ $obligatoire ? '' : 'max-width:520px' }}">
        <h1 class="h3 mb-1">{{ $obligatoire ? 'Première connexion' : 'Changer mon mot de passe' }}</h1>
        <p class="text-muted mb-4">
            @if ($obligatoire)
                Pour sécuriser votre compte, choisissez votre propre mot de passe avant de continuer.
            @else
                Choisissez un nouveau mot de passe.
            @endif
        </p>
        <form method="post" action="{{ route('premiere-connexion.update') }}" novalidate>
            @csrf @method('put')
            <div class="mb-3">
                <label for="mot_de_passe_actuel" class="form-label">{{ $obligatoire ? 'Mot de passe provisoire' : 'Mot de passe actuel' }}</label>
                <input id="mot_de_passe_actuel" name="mot_de_passe_actuel" type="password" class="form-control @error('mot_de_passe_actuel') is-invalid @enderror" autocomplete="current-password" required>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Nouveau mot de passe</label>
                <input id="password" name="password" type="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" aria-describedby="aide-mdp" required>
                <div id="aide-mdp" class="form-text">12 caractères minimum, avec majuscule, minuscule, chiffre et symbole.</div>
            </div>
            <div class="mb-4">
                <label for="password_confirmation" class="form-label">Confirmation</label>
                <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password" required>
            </div>
            <button class="btn btn-primary w-100 py-2">Enregistrer mon mot de passe</button>
        </form>
        @if ($obligatoire)
            <form method="post" action="{{ route('logout') }}" class="mt-3 text-center">@csrf
                <button class="btn btn-link btn-sm text-muted">Se déconnecter</button>
            </form>
        @endif
    </div>
@endsection
