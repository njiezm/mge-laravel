<?php

namespace App\Import;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Fichier modèle de l'import annuel : en-têtes seuls, ou avec quelques lignes
 * d'exemple fictives (page publique « Guide du fichier annuel »).
 */
final class ModeleClasseur
{
    /** Lignes d'exemple : données inventées, aucun vrai client. */
    public const EXEMPLES = [
        ['D1001', 'SARL Exemple Caraïbes', 'Groupe Exemple', 'BIC IS', 'Portefeuille A', 'COLLAB01', 'CHEF01', 'ASSOCIE01', 35, '15/01/2027', '15/05/2027', '', '', 1],
        ['D1002', 'EURL Démo Atlantique', '', 'BNC', 'Portefeuille A', 'COLLAB02', 'CHEF01', 'ASSOCIE01', 12.5, '20/01/2027', '30/04/2027', '01/02/2027', '12/02/2027', 2],
        ['D1003', 'SCI Modèle Soleil', '', 'SCI', 'Portefeuille B', 'COLLAB01', '', 'ASSOCIE01', 8, '', '15/05/2027', '', '', ''],
    ];

    public static function telecharger(bool $avecExemples = false): StreamedResponse
    {
        $classeur = new Spreadsheet;
        $feuille = $classeur->getActiveSheet()->setTitle('Dossiers');
        $feuille->fromArray(array_values(Entetes::MODELE), null, 'A1');
        if ($avecExemples) {
            $feuille->fromArray(self::EXEMPLES, null, 'A2', true);
        }
        $derniere = $feuille->getHighestColumn();
        $feuille->getStyle("A1:{$derniere}1")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $feuille->getStyle("A1:{$derniere}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('2A3358');
        foreach (range(1, count(Entetes::MODELE)) as $i) {
            $feuille->getColumnDimensionByColumn($i)->setWidth(18);
        }
        $feuille->freezePane('A2');

        $nom = $avecExemples ? 'mg-planner-exemple-fichier-annuel.xlsx' : 'mg-planner-modele-import.xlsx';

        return response()->streamDownload(function () use ($classeur) {
            (new Xlsx($classeur))->save('php://output');
        }, $nom, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
