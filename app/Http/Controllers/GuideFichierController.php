<?php

namespace App\Http\Controllers;

use App\Import\Entetes;
use App\Import\ModeleClasseur;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Page publique (sans connexion) : comment préparer le fichier Excel annuel
 * des dossiers avant de l'importer dans MG Planner.
 */
class GuideFichierController extends Controller
{
    public function __invoke(): View
    {
        return view('guide-fichier', [
            'entetes' => Entetes::MODELE,
            'exemples' => ModeleClasseur::EXEMPLES,
        ]);
    }

    public function modele(): StreamedResponse
    {
        return ModeleClasseur::telecharger();
    }

    public function exemple(): StreamedResponse
    {
        return ModeleClasseur::telecharger(avecExemples: true);
    }
}
