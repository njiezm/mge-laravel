<?php

namespace App\Ia;

use App\Models\Dossier;
use App\Models\User;

/**
 * Règle de confidentialité de la couche IA : ce qui part vers Claude.
 *
 * - Dossier : son code (ou « D » + identifiant s'il n'a pas de code). Le nom de la
 *   société n'est ajouté que si l'admin a coché « Envoyer les noms des dossiers à l'IA ».
 * - Personne : toujours son code collaborateur (ou « P » + identifiant), jamais son nom.
 */
class Pseudonymiseur
{
    public function __construct(private readonly ReglagesIa $reglages) {}

    public function dossier(Dossier $dossier): string
    {
        $ref = $this->refDossier($dossier);
        if ($this->reglages->envoyerNomsDossiers() && filled($dossier->client)) {
            return $ref.' · '.$dossier->client;
        }

        return $ref;
    }

    /** Code seul, sans le nom, quelle que soit l'option. */
    public function refDossier(Dossier $dossier): string
    {
        return filled($dossier->code) ? (string) $dossier->code : 'D'.$dossier->id;
    }

    public function personne(?User $user): ?string
    {
        if ($user === null) {
            return null;
        }

        return filled($user->code) ? (string) $user->code : 'P'.$user->id;
    }
}
