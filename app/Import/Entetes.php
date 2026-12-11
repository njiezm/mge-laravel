<?php

namespace App\Import;

use Illuminate\Support\Str;

/**
 * Reconnaissance des en-têtes du fichier d'import des dossiers.
 * Accepte le modèle MG Planner et le format historique du cabinet
 * (« N°Dossier », « Nom Société », « Collab 2025 », « CDM 2025 », « Associé »,
 * « Temps prévi collab hors conso 2025 », « Date réception », « Critère »).
 * Les années en fin d'en-tête sont ignorées.
 */
final class Entetes
{
    /** En-têtes du modèle téléchargeable, dans l'ordre. */
    public const MODELE = [
        'code' => 'Code dossier',
        'client' => 'Client',
        'groupe_client' => 'Groupe',
        'type' => 'Type',
        'portefeuille' => 'Portefeuille',
        'collaborateur' => 'Collaborateur',
        'chef' => 'Chef de mission',
        'associe' => 'Associé',
        'heures_prevues' => 'Heures prévues',
        'date_reception' => 'Date réception',
        'echeance' => 'Échéance',
        'date_debut' => 'Date début',
        'date_fin' => 'Date fin',
        'critere' => 'Critère',
    ];

    public const OBLIGATOIRES = ['code'];

    private const SYNONYMES = [
        'code' => ['code_dossier', 'n_dossier', 'ndossier', 'no_dossier', 'num_dossier', 'numero_dossier', 'dossier', 'code'],
        'client' => ['client', 'nom_societe', 'societe', 'raison_sociale', 'nom_client'],
        'groupe_client' => ['groupe', 'groupe_client'],
        'type' => ['type', 'type_dossier', 'type_de_dossier'],
        'portefeuille' => ['portefeuille', 'portefeuille_client'],
        'collaborateur' => ['collaborateur', 'collab', 'code_collaborateur'],
        'chef' => ['chef_de_mission', 'chef', 'cdm', 'code_chef'],
        'associe' => ['associe', 'code_associe'],
        'heures_prevues' => ['heures_prevues', 'heures', 'temps_previ_collab_hors_conso', 'temps_prevu', 'temps_previ', 'budget_heures'],
        'date_reception' => ['date_reception', 'reception', 'date_de_reception'],
        'echeance' => ['echeance', 'deadline', 'date_limite', 'date_echeance'],
        'date_debut' => ['date_debut', 'debut'],
        'date_fin' => ['date_fin', 'fin'],
        'critere' => ['critere', 'criteres', 'priorite'],
    ];

    public static function normaliser(mixed $entete): string
    {
        $s = Str::ascii(mb_strtolower(trim((string) $entete)));
        $s = preg_replace('/[^a-z0-9]+/', '_', $s);
        $s = trim((string) $s, '_');
        $s = preg_replace('/(_)?(19|20)\d{2}$/', '', $s); // « Collab 2025 » → « collab »

        return trim((string) $s, '_');
    }

    /**
     * @param  list<mixed>  $entetes  en-têtes bruts
     * @return array<string,int> clé canonique => index de colonne
     */
    public static function correspondances(array $entetes): array
    {
        $normalises = array_map([self::class, 'normaliser'], $entetes);
        $map = [];
        foreach (self::SYNONYMES as $cle => $synonymes) {
            foreach ($synonymes as $syn) {
                $i = array_search($syn, $normalises, true);
                if ($i !== false && ! in_array($i, $map, true)) {
                    $map[$cle] = $i;
                    break;
                }
            }
        }

        return $map;
    }
}
