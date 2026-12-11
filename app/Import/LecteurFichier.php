<?php

namespace App\Import;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use RuntimeException;

/**
 * Lecture d'un fichier Excel (xlsx, xls) ou CSV avec PhpSpreadsheet.
 * Choisit la feuille et la ligne d'en-tête qui reconnaissent le plus de colonnes.
 */
final class LecteurFichier
{
    /**
     * @return array{entetes:list<string>,colonnes:array<string,int>,lignes:array<int,list<mixed>>,feuille:string}
     *                                                                                                             lignes indexées par numéro de ligne du fichier
     */
    public static function lire(string $chemin): array
    {
        if (! is_readable($chemin)) {
            throw new RuntimeException('Fichier introuvable.');
        }
        $extension = strtolower(pathinfo($chemin, PATHINFO_EXTENSION));

        if ($extension === 'csv' || $extension === 'txt') {
            $reader = new Csv;
            $contenu = (string) file_get_contents($chemin, false, null, 0, 4096);
            $reader->setDelimiter(substr_count($contenu, ';') >= substr_count($contenu, ',') ? ';' : ',');
            $reader->setInputEncoding(mb_check_encoding($contenu, 'UTF-8') ? 'UTF-8' : 'Windows-1252');
        } else {
            $reader = IOFactory::createReaderForFile($chemin);
            $reader->setReadDataOnly(true);
        }
        $classeur = $reader->load($chemin);

        $meilleur = null;
        foreach ($classeur->getWorksheetIterator() as $feuille) {
            $donnees = $feuille->toArray(null, true, false, false);
            foreach (array_slice($donnees, 0, 10, true) as $i => $ligne) {
                $colonnes = Entetes::correspondances($ligne);
                if (! isset($colonnes['code'])) {
                    continue;
                }
                if ($meilleur === null || count($colonnes) > count($meilleur['colonnes'])) {
                    $lignes = [];
                    foreach (array_slice($donnees, $i + 1, null, true) as $j => $l) {
                        $lignes[$j + 1] = $l; // numéro de ligne « humain »
                    }
                    $meilleur = [
                        'entetes' => array_map(fn ($e) => (string) $e, $ligne),
                        'colonnes' => $colonnes,
                        'lignes' => $lignes,
                        'feuille' => $feuille->getTitle(),
                    ];
                }
            }
        }
        $classeur->disconnectWorksheets();

        if ($meilleur === null) {
            throw new RuntimeException('Aucune colonne « Code dossier » (ou « N°Dossier ») trouvée dans le fichier.');
        }

        return $meilleur;
    }
}
