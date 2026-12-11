<?php

if (! function_exists('heures')) {
    /** Formate un nombre d'heures à la française : 12,5 h. */
    function heures(float|int|null $valeur, bool $unite = true): string
    {
        $v = (float) ($valeur ?? 0);
        $s = number_format($v, abs($v - round($v)) < 0.05 ? 0 : 1, ',', "\u{202F}");

        return $unite ? $s."\u{00A0}h" : $s;
    }
}

if (! function_exists('date_fr')) {
    /** Date courte française (11/12/2026), ou tiret si vide. */
    function date_fr(?\DateTimeInterface $date, string $format = 'd/m/Y'): string
    {
        return $date ? $date->format($format) : '—';
    }
}
