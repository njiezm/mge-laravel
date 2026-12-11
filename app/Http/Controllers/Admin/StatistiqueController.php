<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RoleDossier;
use App\Enums\StatutDossier;
use App\Http\Controllers\Controller;
use App\Models\Affectation;
use App\Models\Dossier;
use App\Models\TempsRealise;
use App\Planification\AnalyseCharge;
use App\Planification\ProjectionCampagne;
use App\Support\Reglages;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StatistiqueController extends Controller
{
    public function __invoke(Reglages $reglages, AnalyseCharge $charge, ProjectionCampagne $projection): View
    {
        $parStatut = Dossier::query()->select('statut', DB::raw('COUNT(*) as n'))->groupBy('statut')->pluck('n', 'statut');
        $statuts = collect(StatutDossier::ordonnes())->map(fn ($s) => ['libelle' => $s->libelle(), 'valeur' => (int) ($parStatut[$s->value] ?? 0), 'couleur' => $s->hex()]);

        $parPortefeuille = Dossier::query()
            ->selectRaw("COALESCE(portefeuille, 'Non renseigné') as libelle, COUNT(*) as n, SUM(heures_prevues) as prevues, SUM(heures_realisees) as realisees")
            ->groupBy('libelle')->orderBy('libelle')->get();

        $mois = $reglages->moisVentilation();
        $repartition = $charge->repartition();
        $chargeMois = collect($mois)->map(fn ($m) => [
            'libelle' => ucfirst($m->locale('fr')->translatedFormat('M Y')),
            'charge' => round($repartition->sum(fn ($l) => $l['mois'][$m->format('Y-m-01')]['charge']), 1),
            'capacite' => round($repartition->sum(fn ($l) => $l['mois'][$m->format('Y-m-01')]['capacite']), 1),
        ]);

        $parCollaborateur = Affectation::query()
            ->join('users', 'users.id', '=', 'affectations.user_id')
            ->join('dossiers', 'dossiers.id', '=', 'affectations.dossier_id')
            ->where('affectations.role_dossier', RoleDossier::Collaborateur->value)
            ->selectRaw("users.prenom || ' ' || users.nom as nom, COUNT(*) as total, SUM(CASE WHEN dossiers.statut = 'liasse_envoyee' THEN 1 ELSE 0 END) as termines")
            ->groupBy('users.id', 'users.prenom', 'users.nom')->orderBy('users.nom')->get();

        $tempsParSemaine = TempsRealise::query()
            ->selectRaw("date_trunc('week', date)::date as semaine, SUM(heures) as heures")
            ->groupBy('semaine')->orderBy('semaine')->limit(30)->get();

        return view('admin.statistiques', [
            'statuts' => $statuts,
            'parPortefeuille' => $parPortefeuille,
            'chargeMois' => $chargeMois,
            'parCollaborateur' => $parCollaborateur,
            'tempsParSemaine' => $tempsParSemaine,
            'proj' => $projection->calculer(),
            'total' => (int) $parStatut->sum(),
        ]);
    }
}
