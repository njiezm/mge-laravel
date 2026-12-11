<?php

namespace App\Temps;

use RuntimeException;

/**
 * Connecteur Suite Expert : DÉSACTIVÉ.
 *
 * L'ancienne application récupérait les temps en « scrapant » Suite Expert avec
 * des identifiants écrits en clair dans le code. Ce mode n'est pas repris.
 *
 * TODO : implémenter la synchronisation via une API officielle ou un export
 * fourni par l'éditeur (fichier déposé, webservice), jamais par scraping.
 * Les identifiants sont lus uniquement depuis .env (SUITE_EXPERT_*),
 * via config('temps.suite_expert'), et ne doivent jamais être versionnés.
 */
class SuiteExpertProvider implements TempsProvider
{
    /** @param array{url:?string,identifiant:?string,mot_de_passe:?string,actif:bool} $config */
    public function __construct(private readonly array $config) {}

    public function nom(): string
    {
        return 'suite_expert';
    }

    public function libelle(): string
    {
        return 'Suite Expert (non disponible)';
    }

    public function estActif(): bool
    {
        return false;
    }

    public function heuresRealisees(array $dossierIds): array
    {
        // En attendant le connecteur, les temps déjà importés restent consultables.
        return (new SaisieTempsProvider)->heuresRealisees($dossierIds);
    }

    public function synchroniser(): int
    {
        throw new RuntimeException('Le connecteur Suite Expert n\'est pas encore disponible : utilisez la saisie ou l\'import CSV des temps.');
    }

    public function estConfigure(): bool
    {
        return ! empty($this->config['url']) && ! empty($this->config['identifiant']) && ! empty($this->config['mot_de_passe']);
    }
}
