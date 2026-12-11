<?php

namespace App\Http\Controllers;

use App\Planification\AnalyseCharge;
use App\Planification\ProjectionCampagne;
use App\Support\Reglages;
use Illuminate\View\View;

/**
 * Répartition de la charge par collaborateur et par mois (encadrement).
 */
class RepartitionController extends Controller
{
    public function __invoke(AnalyseCharge $charge, ProjectionCampagne $projection, Reglages $reglages): View
    {
        $lignes = $charge->repartition();
        $mois = $reglages->moisVentilation();
        $totauxMois = [];
        foreach ($mois as $m) {
            $cle = $m->format('Y-m-01');
            $totauxMois[$cle] = [
                'charge' => round($lignes->sum(fn ($l) => $l['mois'][$cle]['charge']), 1),
                'capacite' => round($lignes->sum(fn ($l) => $l['mois'][$cle]['capacite']), 1),
            ];
        }

        return view('repartition', [
            'lignes' => $lignes,
            'mois' => $mois,
            'totauxMois' => $totauxMois,
            'surcharges' => $charge->surcharges(),
            'proj' => $projection->calculer(),
            'heuresParJour' => $reglages->heuresParJour(),
        ]);
    }
}
