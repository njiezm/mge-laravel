<?php

namespace App\Import;

use App\Enums\Role;
use App\Enums\RoleDossier;
use App\Models\Affectation;
use App\Models\Dossier;
use App\Models\Import;
use App\Models\User;
use App\Services\Journal;
use App\Services\MotDePasse;
use App\Services\PlanificateurDossier;
use App\Services\ServiceDossier;
use App\Support\Reglages;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Exécution d'un import validé : création des collaborateurs manquants (si confirmé),
 * création ou mise à jour des dossiers par code, affectations, dates et ventilation.
 * Les lignes en erreur sont ignorées et listées dans le rapport.
 */
class ExecuteurImport
{
    public function __construct(
        private readonly AnalyseurImport $analyseur,
        private readonly PlanificateurDossier $planificateur,
        private readonly ServiceDossier $dossiers,
        private readonly Reglages $reglages,
        private readonly Journal $journal,
    ) {}

    public function executer(Import $import): array
    {
        $import->update(['statut' => 'en_cours']);
        $analyse = $this->analyseur->analyser(Storage::disk('local')->path($import->fichier));
        $creerManquants = (bool) ($import->options['creer_manquants'] ?? false);

        $resultat = ['crees' => 0, 'mis_a_jour' => 0, 'ignores' => 0, 'comptes_crees' => [], 'avertissements' => []];

        // Traitement synchrone dans la requête : on lève la limite de durée de PHP
        // et on découpe en lots, chacun dans sa propre transaction.
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }
        $tailleLot = max(1, (int) config('mgp.import_taille_lot', 200));

        DB::transaction(function () use ($analyse, $creerManquants, &$resultat) {
            if ($creerManquants) {
                foreach ($analyse['manquants'] as $code => $role) {
                    User::query()->create([
                        'code' => $code,
                        'nom' => $code,
                        'prenom' => null,
                        'email' => mb_strtolower($code).'@'.config('mgp.domaine_comptes_import'),
                        'password' => MotDePasse::provisoire(),
                        'role' => $role,
                        'actif' => true,
                        'doit_changer_mdp' => true,
                    ]);
                    $resultat['comptes_crees'][] = ['code' => $code, 'role' => Role::from($role)->libelle()];
                }
            }
        });

        $users = User::query()->get()->keyBy(fn (User $u) => mb_strtoupper($u->code));
        $valides = array_values(array_filter($analyse['lignes'], fn ($l) => $l['erreurs'] === []));
        // Ordre de planification : date de réception puis code.
        usort($valides, fn ($a, $b) => [$a['donnees']['date_reception'] ?? '9999', $a['donnees']['code']] <=> [$b['donnees']['date_reception'] ?? '9999', $b['donnees']['code']]);
        $resultat['ignores'] = count($analyse['lignes']) - count($valides);
        $resultat['lots'] = (int) ceil(count($valides) / $tailleLot);

        $this->planificateur->reinitialiser();
        foreach (array_chunk($valides, $tailleLot) as $numeroLot => $lot) {
            // Closure classique (pas fn) : $resultat doit être passé par référence.
            DB::transaction(function () use ($lot, $users, &$resultat) {
                $this->traiterLot($lot, $users, $resultat);
            });
            // Progression visible sur l'écran de l'import (utile en mode file d'attente).
            $import->update(['rapport' => array_merge($import->rapport ?? [], ['progression' => [
                'lot' => $numeroLot + 1, 'lots' => $resultat['lots'], 'lignes' => $resultat['crees'] + $resultat['mis_a_jour'],
            ]])]);
        }

        $rapport = array_merge($import->rapport ?? [], ['execution' => $resultat]);
        unset($rapport['progression']);
        $import->update([
            'statut' => 'termine',
            'total_lignes' => $analyse['total'],
            'lignes_valides' => $analyse['valides'],
            'lignes_erreurs' => $analyse['erreurs'],
            'rapport' => $rapport,
            'termine_at' => now(),
        ]);
        $this->journal->ecrire('import_dossiers', 'import', $import->id,
            sprintf('%d créé(s), %d mis à jour, %d ignoré(s)', $resultat['crees'], $resultat['mis_a_jour'], $resultat['ignores']),
            ['comptes_crees' => count($resultat['comptes_crees']), 'lots' => $resultat['lots']]);

        return $resultat;
    }

    /**
     * Traite un lot de lignes valides (appelé dans une transaction).
     *
     * @param  list<array>  $lot
     * @param  Collection<string, User>  $users
     */
    private function traiterLot(array $lot, $users, array &$resultat): void
    {
        foreach ($lot as $ligne) {
            $d = $ligne['donnees'];
            $roles = [];
            foreach ($d['intervenants'] as $cle => $code) {
                $u = $users[$code] ?? null;
                if (! $u) {
                    $resultat['avertissements'][] = "Ligne {$ligne['numero']} : « {$code} » inconnu, intervenant non affecté.";

                    continue;
                }
                $roles[$cle] = $u;
            }

            $dossier = Dossier::query()->firstOrNew(['code' => $d['code']]);
            $nouveau = ! $dossier->exists;
            $dossier->fill([
                'client' => $d['client'],
                'groupe_client' => $d['groupe_client'],
                'type' => $d['type'] ?? $dossier->type,
                'portefeuille' => $d['portefeuille'] ?? $dossier->portefeuille,
                'heures_prevues' => $d['heures_prevues'],
                'date_reception' => $d['date_reception'],
                'critere' => $d['critere'],
            ]);
            if ($nouveau) {
                $dossier->sla_heures = (int) $this->reglages->get('sla_heures_defaut');
            }

            $parts = $this->planificateur->partsParRole($d['heures_prevues'], array_map(fn ($k) => RoleDossier::from($k), array_keys($roles)));
            if ($d['date_debut'] && $d['date_fin']) {
                $dossier->date_debut = $d['date_debut'];
                $dossier->date_fin = $d['date_fin'];
            } elseif ($nouveau || ! $dossier->date_debut) {
                [$debut, $fin] = $this->planificateur->proposerDates(
                    $d['date_reception'] ? Carbon::parse($d['date_reception']) : null,
                    $parts[RoleDossier::Collaborateur->value] ?: $d['heures_prevues'],
                    ($roles['collaborateur'] ?? null)?->id,
                );
                $dossier->date_debut = $debut;
                $dossier->date_fin = $fin;
            }
            $dossier->echeance = $d['echeance'] ?? $dossier->echeance ?? $dossier->date_fin;
            $dossier->save();

            // Affectations : une par rôle présent dans le fichier.
            foreach ($roles as $cle => $u) {
                $role = RoleDossier::from($cle);
                Affectation::query()->where('dossier_id', $dossier->id)->where('role_dossier', $role->value)->where('user_id', '!=', $u->id)->delete();
                $existante = Affectation::query()->where('dossier_id', $dossier->id)->where('user_id', $u->id)->first();
                if ($existante && $existante->role_dossier !== $role) {
                    continue; // même personne déjà présente sous un autre rôle
                }
                Affectation::query()->updateOrCreate(
                    ['dossier_id' => $dossier->id, 'user_id' => $u->id],
                    ['role_dossier' => $role, 'heures_prevues' => $parts[$cle] ?? 0, 'commentaire' => $existante?->commentaire],
                );
            }
            $this->planificateur->ventiler($dossier->fresh('affectations'));
            if ($nouveau) {
                $this->dossiers->creerChecklistParDefaut($dossier);
            }
            $resultat[$nouveau ? 'crees' : 'mis_a_jour']++;
        }
    }
}
