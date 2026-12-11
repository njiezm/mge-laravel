<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ConnexionRequest;
use App\Models\User;
use App\Services\Journal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ConnexionController extends Controller
{
    public function create(): View
    {
        return view('auth.connexion');
    }

    public function store(ConnexionRequest $request, Journal $journal): RedirectResponse
    {
        $identifiant = trim($request->string('identifiant'));
        $user = User::query()
            ->where(fn ($q) => $q->whereRaw('LOWER(email) = ?', [mb_strtolower($identifiant)])->orWhereRaw('UPPER(code) = ?', [mb_strtoupper($identifiant)]))
            ->first();

        if (! $user || ! Hash::check($request->string('password'), $user->password)) {
            throw ValidationException::withMessages(['identifiant' => 'Identifiants incorrects.']);
        }
        if (! $user->actif) {
            throw ValidationException::withMessages(['identifiant' => 'Ce compte est désactivé. Contactez l\'administrateur.']);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $user->forceFill(['derniere_connexion_at' => now()])->save();
        $journal->ecrire('connexion', 'user', $user->id);

        if ($user->doit_changer_mdp) {
            return redirect()->route('premiere-connexion');
        }

        return redirect()->intended(route('tableau-de-bord'));
    }

    public function destroy(Request $request, Journal $journal): RedirectResponse
    {
        $journal->ecrire('deconnexion', 'user', $request->user()?->id);
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('statut', 'Vous êtes déconnecté.');
    }
}
