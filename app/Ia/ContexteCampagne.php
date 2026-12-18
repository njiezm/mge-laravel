<?php

namespace App\Ia;

use App\Enums\NiveauAlerte;
use App\Enums\RoleDossier;
use App\Enums\StatutDossier;
use App\Models\Alerte;
use App\Models\Dossier;
use App\Planification\AnalyseCharge;
use App\Planification\ProjectionCampagne;
use App\Support\Reglages;
use Illuminate\Support\Carbon;

/**
 * Données de planification envoyées à Claude : uniquement les indicateurs déjà calculés
 * par MG Planner (projection, retards, surcharges, charge, alertes ouvertes),
 * avec les dossiers et les personnes désignés par leur code (voir Pseudonymiseur).
 *
 * Claude lit ces chiffres ; il ne les recalcule pas.
 */
class ContexteCampagne
{
    private const MAX_RETARDS = 25;

    private const MAX_ALERTES = 30;

    private const MAX_ECHEANCES = 20;

    public function __construct(
        private readonly ProjectionCampagne $projection,
        private readonly AnalyseCharge $charge,
        private readonly Reglages $reglages,
        private readonly Pseudonymiseur $pseudo,
    ) {}

    /** @return array<string,mixed> */
    public function construire(?Carbon $aujourdhui = null): array
    {
        $aujourdhui = ($aujourdhui ?? today())->copy()->startOfDay();
        $dossiers = Dossier::query()->with('affectations.user')->get();
        $proj = $this->projection->calculer($dossiers, $aujourdhui);

        $parStatut = [];
        foreach (StatutDossier::ordonnes() as $s) {
            $parStatut[$s->libelle()] = $dossiers->where('statut', $s)->count();
        }

        $collab = fn (Dossier $d) => $this->pseudo->personne($d->intervenant(RoleDossier::Collaborateur));
        $chef = fn (Dossier $d) => $this->pseudo->personne($d->intervenant(RoleDossier::Chef));

        $enRetard = $dossiers->filter(fn (Dossier $d) => $d->estEnRetard());
        $retards = $enRetard
            ->map(function (Dossier $d) use ($aujourdhui, $collab, $chef) {
                $limite = $d->echeance ?? $d->date_fin;

                return [
                    'dossier' => $this->pseudo->dossier($d),
                    'type' => $d->type,
                    'statut' => $d->statut->libelle(),
                    'echeance' => $limite?->toDateString(),
                    'jours_de_retard' => $limite && $limite->lt($aujourdhui) ? (int) $limite->diffInDays($aujourdhui) : 0,
                    'heures_prevues' => round((float) $d->heures_prevues, 1),
                    'heures_realisees' => round((float) $d->heures_realisees, 1),
                    'collaborateur' => $collab($d),
                    'chef_de_mission' => $chef($d),
                ];
            })
            ->sortByDesc('jours_de_retard')->take(self::MAX_RETARDS)->values()->all();

        $echeances = $dossiers
            ->filter(fn (Dossier $d) => ! $d->statut->estTermine() && ! $d->estEnRetard() && $d->echeance
                && $d->echeance->betweenIncluded($aujourdhui, $aujourdhui->copy()->addDays(14)))
            ->sortBy('echeance')->take(self::MAX_ECHEANCES)
            ->map(fn (Dossier $d) => [
                'dossier' => $this->pseudo->dossier($d),
                'echeance' => $d->echeance->toDateString(),
                'statut' => $d->statut->libelle(),
                'heures_prevues' => round((float) $d->heures_prevues, 1),
                'heures_realisees' => round((float) $d->heures_realisees, 1),
                'collaborateur' => $collab($d),
            ])->values()->all();

        $charge = $this->charge->repartition()
            ->map(fn (array $l) => [
                'personne' => $this->pseudo->personne($l['user']),
                'role' => $l['user']->role->libelle(),
                'temps_de_travail_pct' => (int) $l['user']->temps_travail,
                'charge_saison_h' => $l['total'],
                'capacite_saison_h' => $l['capacite'],
                'taux_charge_pct' => $l['capacite'] > 0 ? (int) round($l['total'] / $l['capacite'] * 100) : null,
            ])->values()->all();

        $surcharges = array_map(fn (array $s) => [
            'personne' => $this->pseudo->personne($s['user']),
            'mois' => $s['mois']->format('Y-m'),
            'charge_h' => round($s['charge'], 1),
            'capacite_h' => round($s['capacite'], 1),
            'depassement_h' => round($s['charge'] - $s['capacite'], 1),
        ], $this->charge->surcharges());

        $alertes = Alerte::query()->ouvertes()->with(['dossier', 'user'])
            ->orderByRaw("CASE niveau WHEN 'critique' THEN 0 WHEN 'attention' THEN 1 ELSE 2 END")
            ->latest()->get();
        $alertesParType = [];
        foreach ($alertes as $a) {
            $alertesParType[$a->type->libelle()] = ($alertesParType[$a->type->libelle()] ?? 0) + 1;
        }

        return [
            'date_du_jour' => $aujourdhui->toDateString(),
            'cabinet' => 'MG Expertise (Martinique)',
            'saison' => [
                'debut' => $this->reglages->saisonDebut()->toDateString(),
                'fin' => $this->reglages->saisonFin()->toDateString(),
                'heures_par_jour_ouvre' => $this->reglages->heuresParJour(),
                'jours_feries' => 'Martinique (22 mai, 21 juillet, Pâques, Ascension, Pentecôte et fériés nationaux exclus des jours ouvrés)',
            ],
            'projection' => [
                'dossiers_total' => $proj->dossiersTotal,
                'liasses_envoyees' => $proj->dossiersTermines,
                'avancement_pondere_pct' => round($proj->avancement * 100, 1),
                'heures_prevues' => $proj->heuresPrevues,
                'heures_realisees' => $proj->heuresRealisees,
                'jours_ouvres_ecoules' => $proj->joursOuvresEcoules,
                'jours_ouvres_restants' => $proj->joursOuvresRestants,
                'date_fin_estimee' => $proj->dateFinEstimee?->toDateString(),
                'fin_de_saison' => $proj->finSaison->toDateString(),
                'ecart_jours_ouvres' => $proj->ecartJours,
                'lecture_ecart' => 'positif = retard estimé sur la fin de saison, négatif = avance',
            ],
            'dossiers_par_statut' => $parStatut,
            'dossiers_en_retard' => ['nombre' => $enRetard->count(), 'les_plus_en_retard' => $retards],
            'echeances_14_jours' => $echeances,
            'charge_par_personne' => $charge,
            'surcharges_mensuelles' => $surcharges,
            'alertes_ouvertes' => [
                'nombre' => $alertes->count(),
                'critiques' => $alertes->where('niveau', NiveauAlerte::Critique)->count(),
                'par_type' => $alertesParType,
                'liste' => $alertes->take(self::MAX_ALERTES)->map(fn (Alerte $a) => [
                    'type' => $a->type->libelle(),
                    'niveau' => $a->niveau->libelle(),
                    'dossier' => $a->dossier ? $this->pseudo->dossier($a->dossier) : null,
                    'personne' => $this->pseudo->personne($a->user),
                    'depuis' => $a->created_at?->toDateString(),
                ])->values()->all(),
            ],
        ];
    }
}
