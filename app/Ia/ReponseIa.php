<?php

namespace App\Ia;

/**
 * Réponse de Claude : texte, ou données décodées quand un format JSON a été demandé.
 */
final class ReponseIa
{
    /** @param array<string,mixed>|null $donnees */
    public function __construct(
        public readonly string $texte,
        public readonly ?array $donnees,
        public readonly string $modele,
        public readonly int $jetonsEntree,
        public readonly int $jetonsSortie,
    ) {}
}
