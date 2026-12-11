<?php

namespace App\Planification;

use App\Enums\StatutDossier;
use App\Models\Dossier;
use App\Support\Reglages;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Projection de la fin de campagne au rythme actuel.
 *
 * Avancement = moyenne de l'avancement des dossiers (selon leur statut)
 * pondérée par les heures prévues. Rythme = avancement / jours ouvrés écoulés
 * depuis le début de saison. Date estimée = aujourd'hui + reste / rythme (en jours ouvrés).
 */
class ProjectionCampagne
{
    public function __construct(private readonly Reglages $reglages) {}

    /** @param Collection<int,Dossier>|null $dossiers */
    public function calculer(?Collection $dossiers = null, ?Carbon $aujourdhui = null): Projection
    {
        $aujourdhui = ($aujourdhui ?? today())->copy()->startOfDay();
        $dossiers ??= Dossier::query()->get(['id', 'statut', 'heures_prevues', 'heures_realisees']);
        $debut = $this->reglages->saisonDebut();
        $fin = $this->reglages->saisonFin();

        $poidsTotal = 0.0;
        $poidsFait = 0.0;
        $termines = 0;
        foreach ($dossiers as $d) {
            $poids = max(1.0, (float) $d->heures_prevues);
            $poidsTotal += $poids;
            $poidsFait += $poids * $d->statut->avancement();
            if ($d->statut === StatutDossier::LiasseEnvoyee) {
                $termines++;
            }
        }
        $avancement = $poidsTotal > 0 ? $poidsFait / $poidsTotal : 0.0;

        $finEcoulee = $aujourdhui->copy()->subDay()->min($fin);
        $ecoules = $aujourdhui->gt($debut) ? CalendrierOuvre::joursOuvres($debut, $finEcoulee) : 0;
        $restantsSaison = $aujourdhui->lte($fin) ? CalendrierOuvre::joursOuvres($aujourdhui, $fin) : 0;
        $rythme = $ecoules > 0 ? $avancement / $ecoules : 0.0;

        $dateEstimee = null;
        if ($avancement >= 1.0) {
            $dateEstimee = $aujourdhui->copy();
        } elseif ($rythme > 0) {
            $joursNecessaires = (int) ceil((1 - $avancement) / $rythme);
            $dateEstimee = CalendrierOuvre::ajouterJoursOuvres($aujourdhui, max(1, $joursNecessaires));
        }

        $ecart = $dateEstimee
            ? ($dateEstimee->gt($fin) ? CalendrierOuvre::joursOuvres($fin->copy()->addDay(), $dateEstimee) : -CalendrierOuvre::joursOuvres($dateEstimee->copy()->addDay(), $fin))
            : 0;

        return new Projection(
            dossiersTotal: $dossiers->count(),
            dossiersTermines: $termines,
            heuresPrevues: round((float) $dossiers->sum('heures_prevues'), 1),
            heuresRealisees: round((float) $dossiers->sum('heures_realisees'), 1),
            avancement: round($avancement, 4),
            joursOuvresEcoules: $ecoules,
            joursOuvresRestants: $restantsSaison,
            rythmeParJour: round($rythme, 5),
            dateFinEstimee: $dateEstimee,
            finSaison: $fin,
            ecartJours: $ecart,
        );
    }
}
