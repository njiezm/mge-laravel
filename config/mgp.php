<?php

return [
    // Domaine des adresses provisoires des comptes créés à l'import (à corriger ensuite par l'admin).
    'domaine_comptes_import' => env('MGP_DOMAINE_COMPTES_IMPORT', 'a-completer.invalid'),

    // Fichiers privés du seeder MG Expertise (jamais versionnés).
    'fichier_mg_expertise' => 'mg-expertise.json',
    'fichier_mots_de_passe' => 'mg-expertise-mots-de-passe.txt',
];
