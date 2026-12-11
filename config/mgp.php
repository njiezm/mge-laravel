<?php

return [
    // Version affichée dans l'application et comparée à users.nouveautes_vues_version
    // pour le point « nouveau » du menu. À tenir alignée avec CHANGELOG.md.
    'version' => '1.0.0',

    // Domaine des adresses provisoires des comptes créés à l'import (à corriger ensuite par l'admin).
    'domaine_comptes_import' => env('MGP_DOMAINE_COMPTES_IMPORT', 'a-completer.invalid'),

    // Import : nombre de lignes traitées par transaction, et seuil au-delà duquel
    // l'écran prévient que le traitement peut prendre un moment.
    'import_taille_lot' => 200,
    'import_seuil_gros_fichier' => 1500,

    // Fichiers privés du seeder MG Expertise (jamais versionnés).
    'fichier_mg_expertise' => 'mg-expertise.json',
    'fichier_mots_de_passe' => 'mg-expertise-mots-de-passe.txt',
];
