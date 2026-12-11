<?php

namespace Database\Factories;

use App\Enums\StatutDossier;
use App\Models\Dossier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Dossiers fictifs pour les tests.
 *
 * @extends Factory<Dossier>
 */
class DossierFactory extends Factory
{
    public function definition(): array
    {
        $debut = now()->startOfDay()->subDays(10);

        return [
            'code' => 'T'.fake()->unique()->numberBetween(10000, 99999),
            'client' => 'Client test '.fake()->unique()->numberBetween(1, 99999),
            'type' => 'Liasse IS',
            'portefeuille' => 'Portefeuille A',
            'date_reception' => $debut->copy()->subDays(5),
            'date_debut' => $debut,
            'date_fin' => $debut->copy()->addDays(30),
            'echeance' => $debut->copy()->addDays(30),
            'heures_prevues' => 20,
            'heures_realisees' => 0,
            'statut' => StatutDossier::NonTraite,
        ];
    }

    public function statut(StatutDossier $statut): static
    {
        return $this->state(fn () => ['statut' => $statut]);
    }
}
