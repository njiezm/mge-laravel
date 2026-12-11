<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use App\Services\Journal;
use App\Services\MotDePasse;
use App\Support\Reglages;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Mise en place du cabinet MG Expertise : réglages de saison et comptes.
 *
 * Lit le fichier PRIVÉ storage/app/private/mg-expertise.json (jamais versionné) ;
 * s'arrête proprement s'il est absent. Les mots de passe ne sont jamais repris :
 * chaque compte reçoit un mot de passe provisoire aléatoire, à changer à la première
 * connexion, listé dans storage/app/private/mg-expertise-mots-de-passe.txt (jamais versionné).
 * Les dossiers réels arrivent ensuite par l'import Excel (Administration > Import).
 *
 * Lancement : php artisan db:seed --class=MgExpertiseSeeder
 */
class MgExpertiseSeeder extends Seeder
{
    public function run(Reglages $reglages, Journal $journal): void
    {
        $disque = Storage::disk('local');
        $fichier = config('mgp.fichier_mg_expertise');

        if (! $disque->exists($fichier)) {
            $this->command?->warn("Fichier privé introuvable : storage/app/private/{$fichier}. Rien n'a été fait.");
            $this->command?->line('Format attendu : voir la section « Données réelles » du README.');

            return;
        }

        $donnees = json_decode($disque->get($fichier), true);
        if (! is_array($donnees) || ! isset($donnees['comptes']) || ! is_array($donnees['comptes'])) {
            $this->command?->error("Fichier {$fichier} illisible : il faut un objet JSON avec une liste « comptes ».");

            return;
        }

        $motsDePasse = [];
        DB::transaction(function () use ($donnees, $reglages, &$motsDePasse) {
            $reglages->enregistrer($this->reglages($donnees));

            foreach ($donnees['comptes'] as $i => $c) {
                $email = mb_strtolower(trim((string) ($c['email'] ?? '')));
                $code = mb_strtoupper(trim((string) ($c['code'] ?? '')));
                if ($email === '' || $code === '') {
                    $this->command?->warn('Compte n°'.($i + 1).' ignoré : e-mail ou code manquant.');

                    continue;
                }

                $user = User::query()->where('email', $email)->orWhere('code', $code)->first();
                $existant = (bool) $user;
                $user ??= new User;
                $user->fill([
                    'code' => $code,
                    'nom' => trim((string) ($c['nom'] ?? $code)),
                    'prenom' => isset($c['prenom']) ? trim((string) $c['prenom']) : null,
                    'email' => $email,
                    'role' => Role::depuisLibelle($c['role'] ?? null),
                    'actif' => (bool) ($c['actif'] ?? true),
                    'temps_travail' => (int) ($c['temps_travail'] ?? 100),
                ]);

                // Mot de passe provisoire seulement pour les nouveaux comptes :
                // relancer le seeder ne réinitialise pas les mots de passe déjà choisis.
                if (! $existant) {
                    $provisoire = MotDePasse::provisoire();
                    $user->password = $provisoire;
                    $user->doit_changer_mdp = true;
                    $motsDePasse[] = sprintf('%-12s %-40s %-18s %s', $code, $email, $user->role->libelle(), $provisoire);
                }
                $user->save();
            }
        });

        if ($motsDePasse) {
            $cible = config('mgp.fichier_mots_de_passe');
            $entete = '# MG Planner : mots de passe provisoires générés le '.now()->format('d/m/Y H:i')."\n"
                ."# À transmettre individuellement, puis à SUPPRIMER. Changement obligatoire à la première connexion.\n\n";
            $disque->put($cible, $entete.implode("\n", $motsDePasse)."\n");
            $this->command?->info(count($motsDePasse)." compte(s) créé(s). Mots de passe provisoires : storage/app/private/{$cible}");
        } else {
            $this->command?->info('Comptes déjà présents : aucun mot de passe modifié.');
        }

        $journal->ecrire('reprise_mg_expertise', null, null, count($donnees['comptes']).' compte(s) traités depuis le fichier privé');
        $this->command?->line('Étape suivante : importer les dossiers (Administration > Import).');
    }

    /** Réglages du cabinet, à partir du fichier, avec la saison 10/01 → 15/05 par défaut. */
    private function reglages(array $donnees): array
    {
        $r = $donnees['reglages'] ?? [];
        $annee = Reglages::anneeCampagneParDefaut();
        $valeurs = [
            'cabinet_nom' => (string) ($donnees['cabinet_nom'] ?? 'MG Expertise'),
            'saison_debut' => sprintf('%d-%s', $annee, $r['saison_debut_mm_jj'] ?? '01-10'),
            'saison_fin' => sprintf('%d-%s', $annee, $r['saison_fin_mm_jj'] ?? '05-15'),
        ];
        foreach (['part_chef', 'part_associe', 'heures_par_jour'] as $cle) {
            if (isset($r[$cle]) && is_numeric($r[$cle])) {
                $valeurs[$cle] = (float) $r[$cle];
            }
        }
        foreach (['types_dossier', 'portefeuilles'] as $cle) {
            if (! empty($r[$cle]) && is_array($r[$cle])) {
                $valeurs[$cle] = array_values(array_filter(array_map('strval', $r[$cle])));
            }
        }

        return $valeurs;
    }
}
