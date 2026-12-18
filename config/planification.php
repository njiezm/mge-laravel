<?php

use App\Planification\Ia\ClaudeSuggestionProvider;
use App\Planification\Regles\RegleSuggestionProvider;

return [
    /*
    | Fournisseur de suggestions de réaffectation (« planification intelligente »).
    | « auto »   : les règles calculent les candidats ; si l'IA est activée dans
    |              Administration › Réglages, Claude les classe et les explique.
    |              Sans IA (désactivée, sans clé, en erreur, trop lente) : règles seules.
    | « regles » : règles seules, même si l'IA est activée.
    | Tout fournisseur implémente App\Planification\Contrats\SuggestionProvider.
    */
    'suggestions' => env('PLANIFICATION_SUGGESTIONS', 'auto'),

    'fournisseurs' => [
        'auto' => ClaudeSuggestionProvider::class,
        'regles' => RegleSuggestionProvider::class,
    ],
];
