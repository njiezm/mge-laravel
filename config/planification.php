<?php

return [
    /*
    | Fournisseur de suggestions de la « planification intelligente ».
    | « regles » : implémentation par règles (seule disponible).
    | Un fournisseur IA pourra être ajouté ici plus tard : il devra implémenter
    | App\Planification\Contrats\SuggestionProvider.
    */
    'suggestions' => env('PLANIFICATION_SUGGESTIONS', 'regles'),

    'fournisseurs' => [
        'regles' => App\Planification\Regles\RegleSuggestionProvider::class,
    ],
];
