<?php

namespace App\Reprise;

use RuntimeException;

/**
 * Lecture des données d'un dump MySQL (mysqldump ou export phpMyAdmin)
 * sans serveur MySQL : analyse des CREATE TABLE et des INSERT INTO.
 */
final class ParseurDumpMysql
{
    /** @var array<string,list<string>> colonnes par table */
    private array $colonnes = [];

    /** @var array<string,list<array<string,mixed>>> */
    private array $donnees = [];

    public function __construct(string $chemin)
    {
        if (! is_readable($chemin)) {
            throw new RuntimeException("Dump introuvable : {$chemin}");
        }
        $sql = (string) file_get_contents($chemin);
        if (! mb_check_encoding($sql, 'UTF-8')) {
            $sql = mb_convert_encoding($sql, 'UTF-8', 'Windows-1252');
        }
        $this->analyser($sql);
    }

    /** @return list<array<string,mixed>> */
    public function table(string $nom): array
    {
        return $this->donnees[$nom] ?? [];
    }

    /** @return list<string> */
    public function tables(): array
    {
        return array_keys($this->donnees);
    }

    private function analyser(string $sql): void
    {
        // Colonnes depuis CREATE TABLE.
        if (preg_match_all('/CREATE TABLE\s+(?:IF NOT EXISTS\s+)?`?(\w+)`?\s*\((.*?)\)\s*(?:ENGINE|;)/is', $sql, $m, PREG_SET_ORDER)) {
            foreach ($m as $create) {
                $cols = [];
                foreach (preg_split('/,\s*\n/', $create[2]) as $def) {
                    if (preg_match('/^\s*`(\w+)`/', $def, $c)) {
                        $cols[] = $c[1];
                    }
                }
                $this->colonnes[$create[1]] = $cols;
            }
        }

        // INSERT INTO `table` [(cols)] VALUES (...),(...);
        $longueur = strlen($sql);
        $pos = 0;
        while (preg_match('/INSERT\s+(?:IGNORE\s+)?INTO\s+`?(\w+)`?\s*(\(([^)]*)\))?\s*VALUES\s*/i', $sql, $m, PREG_OFFSET_CAPTURE, $pos)) {
            $table = $m[1][0];
            $cols = isset($m[3]) && $m[3][0] !== ''
                ? array_map(fn ($c) => trim($c, " `\t\n\r"), explode(',', $m[3][0]))
                : ($this->colonnes[$table] ?? []);
            $i = $m[0][1] + strlen($m[0][0]);
            [$tuples, $i] = $this->lireTuples($sql, $i, $longueur);
            foreach ($tuples as $t) {
                $this->donnees[$table][] = $cols && count($cols) === count($t) ? array_combine($cols, $t) : $t;
            }
            $pos = $i;
        }
    }

    /** @return array{0:list<list<mixed>>,1:int} */
    private function lireTuples(string $sql, int $i, int $n): array
    {
        $tuples = [];
        $tuple = null;
        $valeur = '';
        $enChaine = false;
        $chaineBrute = false;
        while ($i < $n) {
            $c = $sql[$i];
            if ($enChaine) {
                if ($c === '\\' && $i + 1 < $n) {
                    $suivant = $sql[$i + 1];
                    $valeur .= match ($suivant) {
                        'n' => "\n", 'r' => "\r", 't' => "\t", '0' => "\0", default => $suivant
                    };
                    $i += 2;

                    continue;
                }
                if ($c === "'") {
                    if ($i + 1 < $n && $sql[$i + 1] === "'") {
                        $valeur .= "'";
                        $i += 2;

                        continue;
                    }
                    $enChaine = false;
                    $i++;

                    continue;
                }
                $valeur .= $c;
                $i++;

                continue;
            }
            if ($c === "'") {
                $enChaine = true;
                $chaineBrute = true;
            } elseif ($c === '(' && $tuple === null) {
                $tuple = [];
                $valeur = '';
                $chaineBrute = false;
            } elseif (($c === ',' || $c === ')') && $tuple !== null) {
                $tuple[] = $this->convertir($valeur, $chaineBrute);
                $valeur = '';
                $chaineBrute = false;
                if ($c === ')') {
                    $tuples[] = $tuple;
                    $tuple = null;
                }
            } elseif ($c === ';' && $tuple === null) {
                return [$tuples, $i + 1];
            } elseif ($tuple !== null) {
                $valeur .= $c;
            }
            $i++;
        }

        return [$tuples, $i];
    }

    private function convertir(string $v, bool $chaine): mixed
    {
        if ($chaine) {
            return $v;
        }
        $v = trim($v);

        return match (true) {
            strcasecmp($v, 'NULL') === 0 => null,
            is_numeric($v) => $v + 0,
            default => $v,
        };
    }
}
