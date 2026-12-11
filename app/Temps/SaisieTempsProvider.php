<?php

namespace App\Temps;

use App\Models\TempsRealise;

/**
 * Temps réels saisis dans MG Planner (fiche dossier) ou importés en CSV.
 */
class SaisieTempsProvider implements TempsProvider
{
    public function nom(): string
    {
        return 'saisie';
    }

    public function libelle(): string
    {
        return 'Saisie et import CSV';
    }

    public function estActif(): bool
    {
        return true;
    }

    public function heuresRealisees(array $dossierIds): array
    {
        if ($dossierIds === []) {
            return [];
        }

        return TempsRealise::query()
            ->whereIn('dossier_id', $dossierIds)
            ->groupBy('dossier_id')
            ->selectRaw('dossier_id, SUM(heures) as total')
            ->pluck('total', 'dossier_id')
            ->map(fn ($v) => round((float) $v, 2))
            ->all();
    }

    public function synchroniser(): int
    {
        // Rien à synchroniser : les temps sont déjà en base.
        return 0;
    }
}
