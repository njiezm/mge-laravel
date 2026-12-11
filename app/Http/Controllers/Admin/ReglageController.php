<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReglagesRequest;
use App\Planification\JoursFeriesMartinique;
use App\Planification\MoteurPlanification;
use App\Services\Journal;
use App\Services\PlanificateurDossier;
use App\Support\Reglages;
use App\Temps\TempsProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ReglageController extends Controller
{
    public function edit(Reglages $reglages, TempsProvider $temps): View
    {
        $debut = $reglages->saisonDebut();
        $fin = $reglages->saisonFin();
        $moisSaison = [];
        $c = $debut->copy()->startOfMonth();
        while ($c->lte($fin) && count($moisSaison) < 24) {
            $moisSaison[] = $c->copy();
            $c->addMonthNoOverflow();
        }
        $choisis = array_map(fn (Carbon $m) => $m->format('Y-m'), $reglages->moisVentilation());

        $feries = [];
        foreach (array_unique([$debut->year, $fin->year]) as $annee) {
            $feries += JoursFeriesMartinique::pour($annee);
        }

        return view('admin.reglages', [
            'r' => $reglages->tout(),
            'moisSaison' => $moisSaison,
            'moisChoisis' => $choisis,
            'feries' => $feries,
            'temps' => $temps,
        ]);
    }

    public function update(ReglagesRequest $request, Reglages $reglages, Journal $journal): RedirectResponse
    {
        $liste = fn (?string $s) => array_values(array_filter(array_map('trim', preg_split('/\r\n|\n|;/', (string) $s))));
        $v = $request->validated();
        $reglages->enregistrer([
            'cabinet_nom' => $v['cabinet_nom'],
            'saison_debut' => Carbon::parse($v['saison_debut'])->toDateString(),
            'saison_fin' => Carbon::parse($v['saison_fin'])->toDateString(),
            'mois_ventilation' => $v['mois_ventilation'] ?? null,
            'part_chef' => round($v['part_chef'] / 100, 4),
            'part_associe' => round($v['part_associe'] / 100, 4),
            'heures_par_jour' => (float) $v['heures_par_jour'],
            'seuil_echeance_jours' => (int) $v['seuil_echeance_jours'],
            'seuil_justification_ventilation' => (float) $v['seuil_justification_ventilation'],
            'seuil_risque_depassement' => round($v['seuil_risque_depassement'] / 100, 4),
            'sla_heures_defaut' => (int) $v['sla_heures_defaut'],
            'types_dossier' => $liste($v['types_dossier'] ?? ''),
            'portefeuilles' => $liste($v['portefeuilles'] ?? ''),
        ]);
        $journal->ecrire('reglages', null, null, 'Réglages de saison mis à jour');

        return back()->with('succes', 'Réglages enregistrés.');
    }

    public function analyser(MoteurPlanification $moteur): RedirectResponse
    {
        $r = $moteur->analyser();

        return back()->with('succes', "Analyse terminée : {$r['creees']} alerte(s) créée(s), {$r['fermees']} fermée(s).");
    }
}
