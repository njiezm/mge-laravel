<?php

namespace App\Planification;

use App\Enums\NiveauAlerte;
use App\Enums\TypeAlerte;

/**
 * Risque détecté sur un dossier ou un collaborateur.
 */
final class Risque
{
    public function __construct(
        public readonly TypeAlerte $type,
        public readonly NiveauAlerte $niveau,
        public readonly string $titre,
        public readonly string $message,
    ) {}
}
