<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Déconnecte un compte désactivé et impose le changement de mot de passe
 * à la première connexion (doit_changer_mdp).
 */
class CompteActifEtMotDePasse
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        if (! $user->actif) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['identifiant' => 'Ce compte est désactivé.']);
        }

        if ($user->doit_changer_mdp && ! $request->routeIs('premiere-connexion*', 'logout')) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Changement de mot de passe requis.'], 403)
                : redirect()->route('premiere-connexion');
        }

        return $next($request);
    }
}
