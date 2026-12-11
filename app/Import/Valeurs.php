<?php

namespace App\Import;

use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Conversion des valeurs de cellules (dates Excel, nombres à la française).
 */
final class Valeurs
{
    public static function texte(mixed $v): string
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $v) ?? '');
    }

    /** Retourne null si vide, false si non numérique, sinon le nombre. */
    public static function nombre(mixed $v): float|false|null
    {
        if ($v === null || (is_string($v) && trim($v) === '')) {
            return null;
        }
        if (is_int($v) || is_float($v)) {
            return (float) $v;
        }
        $s = str_replace([' ', "\u{00A0}", 'h', 'H'], '', (string) $v);
        $s = str_replace(',', '.', $s);

        return is_numeric($s) ? (float) $s : false;
    }

    /** Retourne null si vide ou invalide. */
    public static function date(mixed $v): ?Carbon
    {
        if ($v === null || $v === '') {
            return null;
        }
        if ($v instanceof \DateTimeInterface) {
            return Carbon::instance($v)->startOfDay();
        }
        if (is_numeric($v) && (float) $v > 20000 && (float) $v < 80000) {
            return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $v))->startOfDay();
        }
        $s = trim((string) $v);
        foreach (['d/m/Y', 'd/m/y', 'Y-m-d', 'd-m-Y', 'd.m.Y', 'Y/m/d'] as $format) {
            $d = \DateTime::createFromFormat('!'.$format, $s);
            if ($d && $d->format($format) === $s) {
                return Carbon::instance($d)->startOfDay();
            }
        }

        return null;
    }

    public static function estVide(mixed $v): bool
    {
        return $v === null || (is_string($v) && trim($v) === '');
    }
}
