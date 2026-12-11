<?php

namespace App\Http\Controllers;

use App\Support\Changelog;
use App\Support\Comparatif;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Page Nouveautés : changelog et comparatif avec l'ancienne version.
 * L'ouvrir efface le point « nouveau » du menu jusqu'à la version suivante.
 */
class NouveautesController extends Controller
{
    public function __invoke(Request $request): View
    {
        $version = (string) config('mgp.version');
        $user = $request->user();
        if ($user->aDesNouveautes()) {
            $user->forceFill(['nouveautes_vues_version' => $version])->save();
        }

        return view('nouveautes', [
            'version' => $version,
            'dateVersion' => Changelog::dateVersion($version),
            'changelog' => Changelog::html(),
            'comparatif' => Comparatif::lignes(),
        ]);
    }
}
