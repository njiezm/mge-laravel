<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Enums\RoleDossier;
use App\Enums\StatutDossier;
use App\Models\Affectation;
use App\Models\Dossier;
use App\Models\User;
use App\Models\Ventilation;
use App\Reprise\ParseurDumpMysql;
use App\Services\MotDePasse;
use App\Services\ServiceDossier;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Reprise des données de l'ancienne application (PHP/MySQL) depuis un dump SQL.
 *
 * Tables lues : utilisateurs, dossiers, affectation, ventilation.
 * Les mots de passe ne sont JAMAIS repris : chaque compte reçoit un mot de passe
 * provisoire (écrit dans storage/app/private/) et doit le changer à la connexion.
 */
class RepriseAncienneApp extends Command
{
    protected $signature = 'mgp:reprise-ancienne-app
        {dump : Chemin du dump MySQL (.sql) de l\'ancienne application}
        {--annee= : Année des mois janvier à mai de la ventilation (par défaut : année de début des dossiers)}
        {--simulation : Analyse le dump sans rien écrire}';

    protected $description = 'Importe utilisateurs, dossiers, affectations et ventilations depuis un dump MySQL de l\'ancienne app';

    private const MOIS = ['janvier' => 1, 'fevrier' => 2, 'mars' => 3, 'avril' => 4, 'mai' => 5];

    public function handle(ServiceDossier $service): int
    {
        $dump = new ParseurDumpMysql($this->argument('dump'));
        $utilisateurs = $dump->table('utilisateurs');
        $dossiers = $dump->table('dossiers');
        $affectations = $dump->table('affectation');
        $ventilations = $dump->table('ventilation');

        $this->table(['Table', 'Lignes'], [
            ['utilisateurs', count($utilisateurs)], ['dossiers', count($dossiers)],
            ['affectation', count($affectations)], ['ventilation', count($ventilations)],
        ]);

        $statuts = [];
        foreach ($dossiers as $d) {
            $ancien = (string) ($d['statut'] ?? '');
            $statuts[$ancien] = StatutDossier::depuisAncien($ancien)->libelle();
        }
        $this->info('Correspondance des statuts trouvés :');
        $this->table(['Ancien statut', 'Nouveau statut'], collect($statuts)->map(fn ($n, $a) => [$a === '' ? '(vide)' : $a, $n])->values()->all());

        if ($this->option('simulation')) {
            $this->warn('Simulation : aucune écriture.');

            return self::SUCCESS;
        }

        $motsDePasse = [];
        $mapUsers = [];
        $mapDossiers = [];

        DB::transaction(function () use ($utilisateurs, $dossiers, $affectations, $ventilations, $service, &$motsDePasse, &$mapUsers, &$mapDossiers) {
            foreach ($utilisateurs as $u) {
                $code = mb_strtoupper(trim((string) ($u['code_utilisateur'] ?? '')));
                $email = mb_strtolower(trim((string) ($u['email'] ?? '')));
                if ($code === '' && $email === '') {
                    continue;
                }
                $user = User::query()->where('code', $code)->orWhere('email', $email)->first();
                if (! $user) {
                    $mdp = MotDePasse::provisoire();
                    $user = User::query()->create([
                        'code' => $code ?: mb_strtoupper(strtok($email, '@')),
                        'nom' => trim((string) ($u['nom'] ?? $code)) ?: $code,
                        'prenom' => trim((string) ($u['prenom'] ?? '')) ?: null,
                        'email' => $email ?: mb_strtolower($code).'@'.config('mgp.domaine_comptes_import'),
                        'password' => $mdp,
                        'role' => Role::depuisLibelle((string) ($u['role'] ?? '')),
                        'actif' => (bool) ($u['actif'] ?? true),
                        'doit_changer_mdp' => true,
                    ]);
                    $motsDePasse[] = "{$user->code}\t{$user->email}\t{$mdp}";
                }
                $mapUsers[(int) $u['id']] = $user;
            }

            foreach ($dossiers as $d) {
                $code = trim((string) ($d['code_dossier'] ?? ''));
                if ($code === '') {
                    continue;
                }
                // nom_client valait « CODE - Société » dans l'ancienne app.
                $client = trim((string) ($d['nom_client'] ?? ''));
                $client = trim(preg_replace('/^'.preg_quote($code, '/').'\s*-\s*/u', '', $client)) ?: $code;
                $dossier = Dossier::query()->updateOrCreate(['code' => $code], [
                    'client' => $client,
                    'date_debut' => $d['date_debut'] ?? null,
                    'date_fin' => $d['date_fin'] ?? null,
                    'echeance' => $d['deadline'] ?? ($d['date_fin'] ?? null),
                    'heures_prevues' => (float) ($d['heure_prevues'] ?? 0),
                    'critere' => isset($d['critere']) ? (int) $d['critere'] : null,
                    'statut' => StatutDossier::depuisAncien($d['statut'] ?? null),
                ]);
                $service->creerChecklistParDefaut($dossier);
                $mapDossiers[(int) $d['id']] = $dossier;
            }

            foreach ($affectations as $a) {
                $user = $mapUsers[(int) ($a['utilisateur_id'] ?? 0)] ?? null;
                $dossier = $mapDossiers[(int) ($a['dossier_id'] ?? 0)] ?? null;
                if (! $user || ! $dossier) {
                    continue;
                }
                $commentaire = (string) ($a['commentaires'] ?? '');
                // « Import annuel - role: chef_de_mission - heures: 12.00 »
                $role = $user->role->roleDossier() ?? RoleDossier::Collaborateur;
                if (preg_match('/role:\s*(\w+)/', $commentaire, $m)) {
                    $role = Role::depuisLibelle($m[1])->roleDossier() ?? $role;
                }
                $heures = preg_match('/heures:\s*([\d.]+)/', $commentaire, $h) ? (float) $h[1] : 0.0;
                Affectation::query()->updateOrCreate(
                    ['dossier_id' => $dossier->id, 'user_id' => $user->id],
                    ['role_dossier' => $role, 'heures_prevues' => $heures, 'commentaire' => str_starts_with($commentaire, 'Import annuel') ? null : ($commentaire ?: null)],
                );
            }

            $anneeOption = $this->option('annee') ? (int) $this->option('annee') : null;
            foreach ($ventilations as $v) {
                $dossier = $mapDossiers[(int) ($v['dossier_id'] ?? 0)] ?? null;
                $user = $mapUsers[(int) ($v['collaborateur_id'] ?? 0)] ?? null;
                if (! $dossier || ! $user) {
                    continue;
                }
                $annee = $anneeOption ?? ($dossier->date_debut?->year ?? now()->year);
                $total = 0.0;
                foreach (self::MOIS as $colonne => $mois) {
                    $heures = (float) ($v[$colonne] ?? 0);
                    if ($heures <= 0) {
                        continue;
                    }
                    Ventilation::query()->updateOrCreate(
                        ['dossier_id' => $dossier->id, 'user_id' => $user->id, 'mois' => Carbon::create($annee, $mois, 1)->toDateString()],
                        ['heures' => $heures],
                    );
                    $total += $heures;
                }
                if ($total > 0) {
                    Affectation::query()->where('dossier_id', $dossier->id)->where('user_id', $user->id)
                        ->where('heures_prevues', 0)->update(['heures_prevues' => $total]);
                }
            }
        });

        if ($motsDePasse) {
            $fichier = 'reprise-mots-de-passe-'.now()->format('Ymd-His').'.txt';
            Storage::disk('local')->put($fichier, "code\temail\tmot_de_passe_provisoire\n".implode("\n", $motsDePasse)."\n");
            $this->warn(count($motsDePasse).' compte(s) créé(s). Mots de passe provisoires : '.Storage::disk('local')->path($fichier));
        }
        $this->info(sprintf('Reprise terminée : %d utilisateur(s), %d dossier(s).', count($mapUsers), count($mapDossiers)));

        return self::SUCCESS;
    }
}
