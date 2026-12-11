<?php

namespace App\Services;

/**
 * Génération de mots de passe provisoires conformes à la politique
 * (12 caractères minimum, majuscule, minuscule, chiffre, symbole).
 */
class MotDePasse
{
    public static function provisoire(int $longueur = 14): string
    {
        $jeux = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnopqrstuvwxyz', '23456789', '!@#$%*?-+='];
        $car = [];
        foreach ($jeux as $jeu) {
            $car[] = $jeu[random_int(0, strlen($jeu) - 1)];
        }
        $tous = implode('', $jeux);
        while (count($car) < $longueur) {
            $car[] = $tous[random_int(0, strlen($tous) - 1)];
        }
        // Mélange cryptographiquement sûr (Fisher-Yates).
        for ($i = count($car) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$car[$i], $car[$j]] = [$car[$j], $car[$i]];
        }

        return implode('', $car);
    }
}
