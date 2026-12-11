<?php

namespace App\Planification;

use Illuminate\Support\Carbon;

/**
 * Résultat de la projection de fin de campagne.
 */
final class Projection
{
    public function __construct(
        public readonly int $dossiersTotal,
        public readonly int $dossiersTermines,
        public readonly float $heuresPrevues,
        public readonly float $heuresRealisees,
        public readonly float $avancement,          // 0..1, pondéré par les heures prévues
        public readonly int $joursOuvresEcoules,
        public readonly int $joursOuvresRestants,
        public readonly float $rythmeParJour,       // part d'avancement par jour ouvré
        public readonly ?Carbon $dateFinEstimee,
        public readonly Carbon $finSaison,
        public readonly int $ecartJours,             // > 0 : retard estimé, < 0 : avance
    ) {}

    public function estEnRetard(): bool
    {
        return $this->dateFinEstimee === null || $this->dateFinEstimee->gt($this->finSaison);
    }
}
