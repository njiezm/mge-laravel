<?php

/*
| Couche IA (Claude, API Anthropic).
|
| L'activation, la clé API, le modèle et l'option « noms des dossiers » se règlent
| dans Administration › Réglages (table « reglages », clé chiffrée). Rien ici n'est secret.
*/
return [
    // Adresses de l'API : modifiables par .env (proxy d'entreprise, serveur de démonstration local).
    'url' => env('IA_URL', 'https://api.anthropic.com/v1/messages'),

    // Utilisé par « Tester la connexion » : vérifie la clé et l'accès au modèle, sans consommer de jetons.
    'url_modeles' => env('IA_URL_MODELES', 'https://api.anthropic.com/v1/models'),

    // Version de l'API Messages envoyée dans l'en-tête « anthropic-version ».
    'version_api' => '2026-10-21',

    // Modèles proposés dans les réglages. Le premier est le modèle par défaut.
    'modeles' => [
        'claude-sonnet-5-5' => 'Claude Sonnet 5.5 : bon équilibre qualité, rapidité et coût (recommandé)',
        'claude-haiku-5-5' => 'Claude Haiku 5.5 : le plus rapide et le moins cher',
        'claude-opus-5-5' => 'Claude Opus 5.5 : le plus poussé, plus lent et plus cher',
    ],

    // Repli côté serveur sur un autre modèle si celui choisi refuse de répondre.
    // Proposé par l'API pour Sonnet 5.5 et Opus 5.5 (pas pour Haiku 5.5).
    'repli_serveur' => [
        'beta' => 'server-side-fallback-2026-07-01',
        'modeles' => ['claude-sonnet-5-5', 'claude-opus-5-5'],
    ],

    // Délais maximum d'attente de la réponse, en secondes. Au-delà, MG Planner
    // abandonne l'appel : les suggestions retombent sur les règles.
    'delais' => [
        'connexion' => 5,
        'suggestions' => 12,
        'synthese' => 45,
        'question' => 45,
        'test' => 15,
    ],

    // Durée de vie de la synthèse de campagne en cache (effacée aussi à chaque analyse).
    'synthese_ttl_heures' => 6,

    // Longueur maximum d'une question libre.
    'question_max_caracteres' => 500,
];
