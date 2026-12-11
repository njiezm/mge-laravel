<?php

namespace App\Planification;

use Illuminate\Support\Carbon;

/**
 * Jours fériés légaux en Martinique, calculés pour n'importe quelle année.
 *
 * Fériés nationaux + spécificités locales :
 *  - 22 mai : abolition de l'esclavage (Martinique) ;
 *  - 21 juillet : fête Victor Schœlcher (Martinique et Guadeloupe).
 * Pâques est calculé par l'algorithme de Meeus/Jones/Butcher (calendrier grégorien),
 * sans dépendre de l'extension « calendar » de PHP.
 */
final class JoursFeriesMartinique
{
    /** @var array<int,array<string,string>> */
    private static array $cache = [];

    /**
     * @return array<string,string> date Y-m-d => libellé, triées
     */
    public static function pour(int $annee): array
    {
        if (isset(self::$cache[$annee])) {
            return self::$cache[$annee];
        }

        $paques = self::paques($annee);
        $j = fn (int $m, int $d) => sprintf('%04d-%02d-%02d', $annee, $m, $d);

        $feries = [
            $j(1, 1) => 'Jour de l\'an',
            $paques->copy()->addDay()->toDateString() => 'Lundi de Pâques',
            $j(5, 1) => 'Fête du travail',
            $j(5, 8) => 'Victoire 1945',
            $j(5, 22) => 'Abolition de l\'esclavage',
            $paques->copy()->addDays(39)->toDateString() => 'Ascension',
            $paques->copy()->addDays(50)->toDateString() => 'Lundi de Pentecôte',
            $j(7, 14) => 'Fête nationale',
            $j(7, 21) => 'Fête Victor Schœlcher',
            $j(8, 15) => 'Assomption',
            $j(11, 1) => 'Toussaint',
            $j(11, 11) => 'Armistice 1918',
            $j(12, 25) => 'Noël',
        ];
        ksort($feries);

        return self::$cache[$annee] = $feries;
    }

    /** Dimanche de Pâques (algorithme anonyme grégorien). */
    public static function paques(int $annee): Carbon
    {
        $a = $annee % 19;
        $b = intdiv($annee, 100);
        $c = $annee % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $mois = intdiv($h + $l - 7 * $m + 114, 31);
        $jour = (($h + $l - 7 * $m + 114) % 31) + 1;

        return Carbon::create($annee, $mois, $jour)->startOfDay();
    }

    public static function estFerie(Carbon $date): bool
    {
        return isset(self::pour($date->year)[$date->toDateString()]);
    }

    public static function libelle(Carbon $date): ?string
    {
        return self::pour($date->year)[$date->toDateString()] ?? null;
    }
}
