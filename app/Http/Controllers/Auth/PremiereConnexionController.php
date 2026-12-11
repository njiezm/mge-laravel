<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\NouveauMotDePasseRequest;
use App\Services\Journal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PremiereConnexionController extends Controller
{
    public function edit(Request $request): View
    {
        return view('auth.premiere-connexion', ['obligatoire' => $request->user()->doit_changer_mdp]);
    }

    public function update(NouveauMotDePasseRequest $request, Journal $journal): RedirectResponse
    {
        $request->user()->forceFill([
            'password' => $request->string('password'),
            'doit_changer_mdp' => false,
        ])->save();
        $request->session()->regenerate();
        $journal->ecrire('mdp_change', 'user', $request->user()->id);

        return redirect()->route('tableau-de-bord')->with('succes', 'Mot de passe mis à jour.');
    }
}
