<?php

namespace App\Temps;

use App\Import\Entetes;
use App\Import\Valeurs;
use App\Models\Dossier;
use App\Models\TempsRealise;
use App\Models\User;
use App\Services\Journal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Enregistrement des temps réels et mise à jour du cumul sur les dossiers.
 */
class ServiceTemps
{
    public function __construct(private readonly TempsProvider $provider) {}

    public function provider(): TempsProvider
    {
        return $this->provider;
    }

    public function saisir(Dossier $dossier, ?User $user, Carbon $date, float $heures, ?string $commentaire, ?User $auteur, string $source = 'saisie'): TempsRealise
    {
        $temps = TempsRealise::query()->create([
            'dossier_id' => $dossier->id,
            'user_id' => $user?->id,
            'date' => $date->toDateString(),
            'heures' => round($heures, 2),
            'source' => $source,
            'commentaire' => $commentaire,
            'saisi_par' => $auteur?->id,
        ]);
        $this->recalculer([$dossier->id]);

        return $temps;
    }

    /**
     * Recalcule heures_realisees pour les dossiers donnés (tous si null).
     *
     * @param  list<int>|null  $dossierIds
     */
    public function recalculer(?array $dossierIds = null): void
    {
        $ids = $dossierIds ?? Dossier::query()->pluck('id')->all();
        foreach (array_chunk($ids, 500) as $lot) {
            $totaux = $this->provider->heuresRealisees($lot);
            DB::transaction(function () use ($lot, $totaux) {
                foreach ($lot as $id) {
                    Dossier::query()->whereKey($id)->update(['heures_realisees' => $totaux[$id] ?? 0]);
                }
            });
        }
    }

    /**
     * Import CSV des temps : colonnes code_dossier;code_collaborateur;date;heures[;commentaire]
     * (séparateur ; ou ,). Retourne [importées, erreurs[]].
     *
     * @return array{0:int,1:list<string>}
     */
    public function importerCsv(string $chemin, ?User $auteur): array
    {
        $handle = fopen($chemin, 'r');
        if (! $handle) {
            return [0, ['Fichier illisible.']];
        }
        $premiere = fgets($handle) ?: '';
        $premiere = preg_replace('/^\xEF\xBB\xBF/', '', $premiere);
        $sep = substr_count($premiere, ';') >= substr_count($premiere, ',') ? ';' : ',';
        $entetes = array_map(fn ($h) => Entetes::normaliser($h), str_getcsv(trim($premiere), $sep));
        $idx = [
            'dossier' => self::trouver($entetes, ['code_dossier', 'dossier', 'n_dossier', 'ndossier', 'code']),
            'user' => self::trouver($entetes, ['code_collaborateur', 'collaborateur', 'code_utilisateur', 'utilisateur', 'collab']),
            'date' => self::trouver($entetes, ['date', 'jour']),
            'heures' => self::trouver($entetes, ['heures', 'temps', 'duree']),
            'commentaire' => self::trouver($entetes, ['commentaire', 'libelle']),
        ];
        if ($idx['dossier'] === null || $idx['date'] === null || $idx['heures'] === null) {
            fclose($handle);

            return [0, ['En-têtes attendus : code_dossier ; code_collaborateur ; date ; heures ; commentaire.']];
        }

        $dossiers = Dossier::query()->pluck('id', 'code')->all();
        $users = User::query()->pluck('id', 'code')->all();
        $erreurs = [];
        $aInserer = [];
        $ligne = 1;
        while (($row = fgetcsv($handle, 0, $sep)) !== false) {
            $ligne++;
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $code = trim((string) ($row[$idx['dossier']] ?? ''));
            $dossierId = $dossiers[$code] ?? null;
            $heures = (float) str_replace([',', ' '], ['.', ''], (string) ($row[$idx['heures']] ?? ''));
            $date = Valeurs::date($row[$idx['date']] ?? null);
            $userCode = $idx['user'] !== null ? trim((string) ($row[$idx['user']] ?? '')) : '';

            if (! $dossierId) {
                $erreurs[] = "Ligne {$ligne} : dossier « {$code} » inconnu.";

                continue;
            }
            if ($heures <= 0 || $heures > 24) {
                $erreurs[] = "Ligne {$ligne} : nombre d'heures invalide.";

                continue;
            }
            if (! $date) {
                $erreurs[] = "Ligne {$ligne} : date invalide.";

                continue;
            }
            if ($userCode !== '' && ! isset($users[$userCode])) {
                $erreurs[] = "Ligne {$ligne} : collaborateur « {$userCode} » inconnu.";

                continue;
            }
            $aInserer[] = [
                'dossier_id' => $dossierId,
                'user_id' => $userCode !== '' ? $users[$userCode] : null,
                'date' => $date->toDateString(),
                'heures' => round($heures, 2),
                'source' => 'import_csv',
                'commentaire' => $idx['commentaire'] !== null ? mb_substr(trim((string) ($row[$idx['commentaire']] ?? '')), 0, 250) ?: null : null,
                'saisi_par' => $auteur?->id,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        fclose($handle);

        foreach (array_chunk($aInserer, 500) as $lot) {
            TempsRealise::query()->insert($lot);
        }
        $this->recalculer(array_values(array_unique(array_column($aInserer, 'dossier_id'))));
        app(Journal::class)->ecrire('temps_import_csv', null, null, count($aInserer).' ligne(s) de temps importée(s)', ['erreurs' => count($erreurs)]);

        return [count($aInserer), $erreurs];
    }

    private static function trouver(array $entetes, array $candidats): ?int
    {
        foreach ($candidats as $c) {
            $i = array_search($c, $entetes, true);
            if ($i !== false) {
                return $i;
            }
        }

        return null;
    }
}
