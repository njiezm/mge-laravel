<?php

namespace App\Planification\Contrats;

use App\Enums\RoleDossier;
use App\Models\Dossier;
use App\Planification\Suggestion;
use Illuminate\Support\Collection;

/**
 * Point d'extension de la « planification intelligente ».
 *
 * L'implémentation active est fondée sur des règles (RegleSuggestionProvider).
 * Un fournisseur IA pourra implémenter cette interface plus tard et être
 * sélectionné via config('planification.suggestions'), sans toucher aux écrans.
 */
interface SuggestionProvider
{
    /** Identifiant court du fournisseur (affiché dans l'interface). */
    public function nom(): string;

    /**
     * Propose des intervenants pour reprendre un rôle sur un dossier,
     * du plus pertinent au moins pertinent.
     *
     * @return Collection<int,Suggestion>
     */
    public function suggererReaffectation(Dossier $dossier, RoleDossier $role, int $limite = 3): Collection;
}
