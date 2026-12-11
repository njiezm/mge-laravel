<?php

return [
    // « saisie » (actif) ou « suite_expert » (désactivé, à venir).
    'provider' => env('TEMPS_PROVIDER', 'saisie'),

    // Identifiants lus uniquement depuis .env : ne jamais les écrire dans le code.
    'suite_expert' => [
        'url' => env('SUITE_EXPERT_URL'),
        'identifiant' => env('SUITE_EXPERT_IDENTIFIANT'),
        'mot_de_passe' => env('SUITE_EXPERT_MOT_DE_PASSE'),
        'actif' => false,
    ],
];
