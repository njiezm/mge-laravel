<?php

namespace App\Planification;

use Illuminate\Support\Carbon;

/**
 * Calculs en jours ouvrés (lundi-vendredi hors fériés de la Martinique).
 */
final class CalendrierOuvre
{
    public static function estOuvre(Carbon $date): bool
    {
        return ! $date->isWeekend() && ! JoursFeriesMartinique::estFerie($date);
    }

    /** Nombre de jours ouvrés entre deux dates incluses. */
    public static function joursOuvres(Carbon $debut, Carbon $fin): int
    {
        if ($fin->lt($debut)) {
            return 0;
        }
        $n = 0;
        $d = $debut->copy()->startOfDay();
        $f = $fin->copy()->startOfDay();
        while ($d->lte($f)) {
            if (self::estOuvre($d)) {
                $n++;
            }
            $d->addDay();
        }

        return $n;
    }

    public static function joursOuvresDuMois(Carbon $mois): int
    {
        return self::joursOuvres($mois->copy()->startOfMonth(), $mois->copy()->endOfMonth());
    }

    /** Premier jour ouvré à partir de $date (inclus). */
    public static function prochainOuvre(Carbon $date): Carbon
    {
        $d = $date->copy()->startOfDay();
        while (! self::estOuvre($d)) {
            $d->addDay();
        }

        return $d;
    }

    /**
     * Ajoute un nombre de jours ouvrés : retourne le jour ouvré atteint
     * ($jours = 1 renvoie le premier jour ouvré à partir de $date).
     */
    public static function ajouterJoursOuvres(Carbon $date, int $jours): Carbon
    {
        $d = self::prochainOuvre($date);
        $restant = max(1, $jours) - 1;
        while ($restant > 0) {
            $d->addDay();
            if (self::estOuvre($d)) {
                $restant--;
            }
        }

        return $d;
    }

    /**
     * Répartit des heures sur les mois proportionnellement aux jours ouvrés
     * de la période [$debut, $fin], limitée aux mois fournis.
     *
     * @param  list<Carbon>  $mois  premiers jours des mois autorisés
     * @return array<string,float> 'Y-m-01' => heures
     */
    public static function ventiler(Carbon $debut, Carbon $fin, float $heures, array $mois): array
    {
        $resultat = [];
        foreach ($mois as $m) {
            $resultat[$m->format('Y-m-01')] = 0.0;
        }
        if ($heures <= 0 || $resultat === []) {
            return $resultat;
        }

        $parMois = [];
        $total = 0;
        $d = $debut->copy()->startOfDay();
        while ($d->lte($fin)) {
            $cle = $d->format('Y-m-01');
            if (array_key_exists($cle, $resultat) && self::estOuvre($d)) {
                $parMois[$cle] = ($parMois[$cle] ?? 0) + 1;
                $total++;
            }
            $d->addDay();
        }

        if ($total === 0) {
            // Période hors saison : tout sur le mois autorisé le plus proche.
            $cible = array_key_first($resultat);
            foreach (array_keys($resultat) as $cle) {
                if ($cle <= $debut->format('Y-m-01')) {
                    $cible = $cle;
                }
            }
            $resultat[$cible] = round($heures, 2);

            return $resultat;
        }

        $alloue = 0.0;
        $dernier = null;
        foreach ($parMois as $cle => $jours) {
            $resultat[$cle] = round($heures * $jours / $total, 2);
            $alloue += $resultat[$cle];
            $dernier = $cle;
        }
        // L'arrondi résiduel va au dernier mois pour garder le total exact.
        $resultat[$dernier] = round($resultat[$dernier] + ($heures - $alloue), 2);

        return $resultat;
    }
}
