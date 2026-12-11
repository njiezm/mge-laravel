<?php

namespace App\Temps;

/**
 * Source des temps réels passés sur les dossiers.
 *
 * Implémentations :
 *  - SaisieTempsProvider (active) : saisie dans l'application + import CSV ;
 *  - SuiteExpertProvider (désactivée) : future synchronisation avec Suite Expert.
 * Sélection via config('temps.provider') / TEMPS_PROVIDER.
 */
interface TempsProvider
{
    public function nom(): string;

    public function libelle(): string;

    public function estActif(): bool;

    /**
     * Cumul des heures réalisées par dossier.
     *
     * @param  list<int>  $dossierIds
     * @return array<int,float>
     */
    public function heuresRealisees(array $dossierIds): array;

    /**
     * Récupère les temps depuis la source externe et les enregistre.
     * Retourne le nombre de lignes importées.
     */
    public function synchroniser(): int;
}
