<?php

namespace App\Http\Controllers;

use App\Enums\StatutDossier;
use App\Ia\AssistantCampagne;
use App\Ia\ReglagesIa;
use App\Models\Alerte;
use App\Models\Dossier;
use App\Planification\ProjectionCampagne;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TableauDeBordController extends Controller
{
    public function __invoke(Request $request, ProjectionCampagne $projection, ReglagesIa $ia, AssistantCampagne $assistant): View
    {
        $user = $request->user();
        $dossiers = Dossier::query()->visiblesPar($user)
            ->get(['id', 'code', 'client', 'statut', 'date_debut', 'date_fin', 'echeance', 'heures_prevues', 'heures_realisees']);

        $aujourdhui = today();
        $enCours = [StatutDossier::EnCours, StatutDossier::RevueEnCours, StatutDossier::RevueAssocie];
        $kpi = [
            'en_cours' => $dossiers->filter(fn ($d) => in_array($d->statut, $enCours, true))->count(),
            'en_retard' => $dossiers->filter(fn (Dossier $d) => $d->estEnRetard())->count(),
            'echeance_7j' => $dossiers->filter(fn ($d) => ! $d->statut->estTermine() && $d->echeance
                && $d->echeance->betweenIncluded($aujourdhui, $aujourdhui->copy()->addDays(7)))->count(),
            'heures_prevues' => round($dossiers->sum('heures_prevues'), 1),
            'heures_realisees' => round($dossiers->sum('heures_realisees'), 1),
            'total' => $dossiers->count(),
            'termines' => $dossiers->filter(fn ($d) => $d->statut->estTermine())->count(),
        ];
        $proj = $projection->calculer($dossiers);

        $mesDossiers = Dossier::query()->affecteA($user->id)->with('affectations.user')->orderBy('date_debut')->get();
        $dossierEnCours = $mesDossiers->first(fn ($d) => in_array($d->statut, [...$enCours, StatutDossier::EnRetard], true));
        $prochain = $mesDossiers->first(fn ($d) => $d->statut === StatutDossier::NonTraite && $d->id !== $dossierEnCours?->id);

        $alertes = Alerte::query()->ouvertes()->visiblesPar($user)->with('dossier:id,code,client')
            ->orderByRaw("CASE niveau WHEN 'critique' THEN 0 WHEN 'attention' THEN 1 ELSE 2 END")
            ->latest()->limit(6)->get();

        $repartition = [];
        foreach (StatutDossier::ordonnes() as $s) {
            $repartition[] = ['libelle' => $s->libelle(), 'valeur' => $dossiers->where('statut', $s)->count(), 'couleur' => $s->hex()];
        }

        $prochainesEcheances = $dossiers->filter(fn ($d) => ! $d->statut->estTermine() && $d->echeance && $d->echeance->gte($aujourdhui))
            ->sortBy('echeance')->take(5);

        // Assistant IA : associé, chef de mission et admin, si l'IA est activée. Aucun appel ici :
        // la synthèse n'est générée qu'au clic, puis lue dans le cache.
        $assistantIa = $user->estEncadrement() && $ia->utilisable()
            ? ['synthese' => $assistant->synthese()]
            : null;
        $iaAActiver = $user->estAdmin() && ! $ia->utilisable();

        return view('tableau-de-bord', compact('kpi', 'proj', 'dossierEnCours', 'prochain', 'alertes', 'repartition', 'prochainesEcheances', 'assistantIa', 'iaAActiver'));
    }
}
