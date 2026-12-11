<?php

namespace App\Planification;

use App\Models\User;

/**
 * Proposition d'intervenant pour un dossier.
 */
final class Suggestion
{
    public function __construct(
        public readonly User $user,
        public readonly float $chargeHeures,
        public readonly float $capaciteHeures,
        public readonly string $raison,
    ) {}

    public function tauxCharge(): float
    {
        return $this->capaciteHeures > 0 ? round($this->chargeHeures / $this->capaciteHeures, 3) : 1.0;
    }
}
