<?php

namespace App\Console\Commands;

use App\Planification\MoteurPlanification;
use Illuminate\Console\Command;

class AnalyserPlanification extends Command
{
    protected $signature = 'planification:analyser';

    protected $description = 'Détecte retards, risques de dépassement, échéances proches et surcharges, et met à jour les alertes';

    public function handle(MoteurPlanification $moteur): int
    {
        $r = $moteur->analyser();
        $this->info("{$r['creees']} alerte(s) créée(s), {$r['fermees']} alerte(s) fermée(s).");

        return self::SUCCESS;
    }
}
