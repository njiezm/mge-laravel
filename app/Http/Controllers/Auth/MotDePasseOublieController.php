<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class MotDePasseOublieController extends Controller
{
    public function create(): View
    {
        return view('auth.mot-de-passe-oublie');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email', 'max:190']], [], ['email' => 'e-mail']);

        // Réponse identique que le compte existe ou non (pas d'énumération des comptes).
        Password::sendResetLink(['email' => mb_strtolower($request->string('email')), 'actif' => true]);

        return back()->with('statut', 'Si un compte actif correspond à cette adresse, un lien de réinitialisation vient d\'être envoyé.');
    }
}
