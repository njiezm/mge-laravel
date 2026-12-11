<?php

namespace App\Import;

use App\Enums\Role;
use App\Models\Dossier;
use App\Models\User;

/**
 * Validation ligne par ligne d'un fichier d'import de dossiers, sans écriture.
 */
class AnalyseurImport
{
    private const ROLES = ['collaborateur' => Role::Collaborateur, 'chef' => Role::Chef, 'associe' => Role::Associe];

    /**
     * @return array{
     *   feuille:string, colonnes:array<string,string>, colonnes_absentes:list<string>,
     *   lignes:list<array{numero:int,donnees:array<string,mixed>,erreurs:list<string>,avertissements:list<string>,nouveau:bool}>,
     *   manquants:array<string,string>, total:int, valides:int, erreurs:int
     * }
     */
    public function analyser(string $chemin): array
    {
        $fichier = LecteurFichier::lire($chemin);
        $colonnes = $fichier['colonnes'];
        $codesUtilisateurs = User::query()->pluck('role', 'code')->mapWithKeys(fn ($r, $c) => [mb_strtoupper($c) => $r])->all();
        $codesDossiers = array_flip(Dossier::query()->pluck('code')->all());

        $lignes = [];
        $vus = [];
        $manquants = [];
        foreach ($fichier['lignes'] as $numero => $brut) {
            $val = fn (string $cle) => isset($colonnes[$cle]) ? ($brut[$colonnes[$cle]] ?? null) : null;
            if (count(array_filter($brut, fn ($v) => ! Valeurs::estVide($v))) === 0) {
                continue; // ligne vide
            }

            $erreurs = [];
            $avert = [];
            $code = mb_strtoupper(Valeurs::texte($val('code')));
            if ($code === '') {
                $erreurs[] = 'Code dossier manquant.';
            } elseif (mb_strlen($code) > 60) {
                $erreurs[] = 'Code dossier trop long (60 caractères maximum).';
            } elseif (isset($vus[$code])) {
                $erreurs[] = "Code « {$code} » en double (déjà ligne {$vus[$code]}).";
            } else {
                $vus[$code] = $numero;
            }

            $client = Valeurs::texte($val('client'));
            if ($client === '') {
                $client = $code;
                $avert[] = 'Client absent : le code dossier est utilisé.';
            }

            $heures = Valeurs::nombre($val('heures_prevues'));
            if ($heures === false) {
                $erreurs[] = 'Heures prévues non numériques.';
                $heures = 0.0;
            } elseif ($heures === null) {
                $avert[] = 'Heures prévues absentes (0 h).';
                $heures = 0.0;
            } elseif ($heures < 0 || $heures > 2000) {
                $erreurs[] = 'Heures prévues hors limites (0 à 2 000).';
            }

            $dates = [];
            foreach (['date_reception', 'echeance', 'date_debut', 'date_fin'] as $cle) {
                $brutDate = $val($cle);
                $dates[$cle] = Valeurs::date($brutDate);
                if (! Valeurs::estVide($brutDate) && $dates[$cle] === null) {
                    $erreurs[] = sprintf('%s invalide (« %s »).', Entetes::MODELE[$cle], Valeurs::texte($brutDate));
                }
            }
            if ($dates['date_debut'] && $dates['date_fin'] && $dates['date_fin']->lt($dates['date_debut'])) {
                $erreurs[] = 'La date de fin précède la date de début.';
            }

            $intervenants = [];
            foreach (self::ROLES as $cle => $role) {
                $c = mb_strtoupper(Valeurs::texte($val($cle)));
                if ($c === '') {
                    continue;
                }
                if (mb_strlen($c) > 40) {
                    $erreurs[] = "Code {$cle} trop long.";

                    continue;
                }
                $intervenants[$cle] = $c;
                if (! isset($codesUtilisateurs[$c])) {
                    // Le rôle le plus élevé rencontré l'emporte (reprise de rolePriority).
                    if (! isset($manquants[$c]) || self::rang($role) > self::rang(Role::from($manquants[$c]))) {
                        $manquants[$c] = $role->value;
                    }
                }
            }
            if (! isset($intervenants['collaborateur'])) {
                $avert[] = 'Aucun collaborateur indiqué.';
            }

            $critere = Valeurs::nombre($val('critere'));

            $lignes[] = [
                'numero' => $numero,
                'donnees' => [
                    'code' => $code,
                    'client' => mb_substr($client, 0, 250),
                    'groupe_client' => Valeurs::texte($val('groupe_client')) ?: null,
                    'type' => Valeurs::texte($val('type')) ?: null,
                    'portefeuille' => Valeurs::texte($val('portefeuille')) ?: null,
                    'heures_prevues' => round((float) $heures, 2),
                    'date_reception' => $dates['date_reception']?->toDateString(),
                    'echeance' => $dates['echeance']?->toDateString(),
                    'date_debut' => $dates['date_debut']?->toDateString(),
                    'date_fin' => $dates['date_fin']?->toDateString(),
                    'critere' => is_float($critere) ? (int) $critere : null,
                    'intervenants' => $intervenants,
                ],
                'erreurs' => $erreurs,
                'avertissements' => $avert,
                'nouveau' => $code !== '' && ! isset($codesDossiers[$code]),
            ];
        }

        $nbErreurs = count(array_filter($lignes, fn ($l) => $l['erreurs'] !== []));
        $libelles = [];
        foreach ($colonnes as $cle => $i) {
            $libelles[$cle] = $fichier['entetes'][$i] ?? $cle;
        }
        ksort($manquants);

        return [
            'feuille' => $fichier['feuille'],
            'colonnes' => $libelles,
            'colonnes_absentes' => array_values(array_diff(array_keys(Entetes::MODELE), array_keys($colonnes))),
            'lignes' => $lignes,
            'manquants' => $manquants,
            'total' => count($lignes),
            'valides' => count($lignes) - $nbErreurs,
            'erreurs' => $nbErreurs,
        ];
    }

    private static function rang(Role $r): int
    {
        return match ($r) {
            Role::Associe => 3,
            Role::Chef => 2,
            default => 1,
        };
    }
}
