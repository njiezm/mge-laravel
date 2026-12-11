<?php

namespace Database\Seeders;

use App\Enums\EtapeWorkflow;
use App\Enums\Role;
use App\Enums\RoleDossier;
use App\Enums\StatutDossier;
use App\Models\Affectation;
use App\Models\Alerte;
use App\Models\AuditLog;
use App\Models\ChecklistItem;
use App\Models\Dossier;
use App\Models\TempsRealise;
use App\Models\User;
use App\Planification\CalendrierOuvre;
use App\Planification\MoteurPlanification;
use App\Services\MotDePasse;
use App\Services\PlanificateurDossier;
use App\Services\ServiceDossier;
use App\Support\Reglages;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Jeu de démonstration public : « Cabinet Démo », entièrement fictif.
 * Aucune donnée réelle (noms, clients, adresses sont inventés).
 *
 * La saison de démo est « glissante » : elle commence environ neuf semaines
 * avant le jour du seed et dure ~4 mois, pour que la démo montre toujours
 * une campagne en cours (dossiers terminés, en cours, en retard, à venir).
 */
class DemoSeeder extends Seeder
{
    /** Comptes de démonstration (mots de passe documentés dans le README, section « Démo »). */
    public const COMPTES = [
        'admin' => ['email' => 'admin@cabinet-demo.test', 'mdp' => 'Demo-Admin-2026!'],
        'associe' => ['email' => 'associe@cabinet-demo.test', 'mdp' => 'Demo-Associe-2026!'],
        'chef' => ['email' => 'chef@cabinet-demo.test', 'mdp' => 'Demo-Chef-2026!'],
        'collaborateur' => ['email' => 'collaborateur@cabinet-demo.test', 'mdp' => 'Demo-Collab-2026!'],
    ];

    private const EQUIPE = [
        // code, prénom, nom, rôle, temps de travail, compte démo
        ['HMA', 'Hélène', 'Marchetti', 'associe', 100, 'associe'],
        ['KBE', 'Karim', 'Belkacem', 'chef', 100, 'chef'],
        ['ALA', 'Anaïs', 'Lauréat', 'chef', 100, null],
        ['JRO', 'Julien', 'Rosemond', 'collaborateur', 100, 'collaborateur'],
        ['MTH', 'Maëlys', 'Théodose', 'collaborateur', 100, null],
        ['TNG', 'Thomas', 'Nguyen', 'collaborateur', 100, null],
        ['ICA', 'Inès', 'Carvalho', 'collaborateur', 100, null],
        ['BMO', 'Bastien', 'Morel', 'collaborateur', 60, null],
        ['SLI', 'Sarah', 'Lindqvist', 'collaborateur', 100, null],
        ['YFE', 'Yanis', 'Ferreira', 'collaborateur', 80, null],
    ];

    private const FORMES = ['SARL', 'SAS', 'EURL', 'SCI', 'SASU', 'Association', 'SELARL', 'EI'];

    private const NOMS = [
        'Les Alizés Gourmands', 'Atelier Colibri', 'Transports Caravelle', 'Ti Kaz Créole', 'Brise Marine',
        'Horizon Bleu Conseil', 'Les Jardins de Balata', 'Kanel & Vanille', 'Boulangerie du Morne', 'Flamboyant Immo',
        'Optique Soleil', 'Rhumerie des Trois Anses', 'Madras Création', 'Piton Services', 'Lagon Plongée',
        'Cap Est Logistique', 'Mangrove Études', 'Pharmacie des Cocotiers', 'Garage du Vert-Pré', 'Électricité Zandoli',
        'Studio Bèlè', 'Kréyol Digital', 'Primeurs Pomme-Cannelle', 'Habitat Lumière', 'Clinique Vétérinaire Anolis',
        'Agence Trace des Jésuites', 'Coiffure Fleur de Coton', 'Menuiserie Courbaril', 'Ateliers de la Pointe', 'Sucrerie Nouvelle',
        'Médiathèque Associative Kalbas', 'Cabinet Dentaire Héliconia', 'Taxi Vent Doux', 'Épicerie Fine Christophine', 'Solaire Antilles Énergie',
        'Pêcherie Grand Large', 'Bureau d\'Études Carbet', 'Crèche Les Ti-Moun', 'Restaurant Chez Man Lucie', 'Imprimerie Hibiscus',
    ];

    public function run(): void
    {
        mt_srand(20260110);
        $reglages = app(Reglages::class);
        $aujourdhui = today();

        // Saison glissante : ~9 semaines écoulées, ~4 mois au total.
        $debut = CalendrierOuvre::prochainOuvre($aujourdhui->copy()->subWeeks(9)->startOfWeek());
        $fin = $debut->copy()->addDays(125);
        $reglages->enregistrer([
            'cabinet_nom' => 'Cabinet Démo',
            'saison_debut' => $debut->toDateString(),
            'saison_fin' => $fin->toDateString(),
            'mois_ventilation' => null,
            'part_chef' => 0.20,
            'part_associe' => 0.10,
            'heures_par_jour' => 7.0,
            'types_dossier' => ['Liasse IS', 'Liasse BIC/IR', 'BNC', 'SCI', 'Association'],
            'portefeuilles' => ['Commerce & services', 'Professions libérales', 'Immobilier', 'Associations'],
        ]);

        DB::transaction(function () use ($reglages, $aujourdhui, $debut, $fin) {
            $equipe = $this->creerEquipe();
            $this->creerDossiers($equipe, $reglages, $aujourdhui, $debut, $fin);
        });

        app(MoteurPlanification::class)->analyser();
        $this->alertesManuelles();

        $this->command?->info('Cabinet Démo : '.User::query()->count().' comptes, '.Dossier::query()->count().' dossiers, '.Alerte::query()->ouvertes()->count().' alertes ouvertes.');
    }

    /** @return array<string,User> */
    private function creerEquipe(): array
    {
        $admin = User::query()->updateOrCreate(['email' => self::COMPTES['admin']['email']], [
            'code' => 'ADM', 'nom' => 'Démo', 'prenom' => 'Administrateur', 'role' => Role::Admin,
            'password' => self::COMPTES['admin']['mdp'], 'actif' => true, 'doit_changer_mdp' => false,
        ]);
        $equipe = ['ADM' => $admin];

        foreach (self::EQUIPE as [$code, $prenom, $nom, $role, $temps, $compte]) {
            $email = $compte ? self::COMPTES[$compte]['email'] : mb_strtolower(Str::ascii($prenom.'.'.$nom)).'@cabinet-demo.test';
            $equipe[$code] = User::query()->updateOrCreate(['email' => $email], [
                'code' => $code, 'nom' => $nom, 'prenom' => $prenom, 'role' => Role::from($role),
                'temps_travail' => $temps,
                'password' => $compte ? self::COMPTES[$compte]['mdp'] : MotDePasse::provisoire(),
                'actif' => true, 'doit_changer_mdp' => false,
                'derniere_connexion_at' => now()->subHours(mt_rand(1, 96)),
            ]);
        }
        // Un ancien collaborateur désactivé (montre la désactivation plutôt que la suppression).
        User::query()->updateOrCreate(['email' => 'lea.fontaine@cabinet-demo.test'], [
            'code' => 'LFO', 'nom' => 'Fontaine', 'prenom' => 'Léa', 'role' => Role::Collaborateur,
            'password' => MotDePasse::provisoire(), 'actif' => false, 'doit_changer_mdp' => true,
        ]);

        return $equipe;
    }

    /** @param array<string,User> $equipe */
    private function creerDossiers(array $equipe, Reglages $reglages, Carbon $aujourdhui, Carbon $debut, Carbon $fin): void
    {
        $planificateur = app(PlanificateurDossier::class);
        $service = app(ServiceDossier::class);
        $planificateur->reinitialiser();

        // Poids de répartition : Bastien (60 %) reçoit trop de dossiers → surcharge détectée.
        $collabs = ['JRO' => 18, 'MTH' => 17, 'TNG' => 17, 'ICA' => 17, 'BMO' => 18, 'SLI' => 17, 'YFE' => 16];
        $chefs = ['KBE', 'ALA'];
        $types = $reglages->typesDossier();
        $portefeuilles = $reglages->portefeuilles();
        $dureeSaison = $debut->diffInDays($fin);

        $lignes = [];
        $n = 0;
        foreach ($collabs as $code => $nb) {
            for ($i = 0; $i < $nb; $i++) {
                $n++;
                $lignes[] = [
                    'collab' => $code,
                    'reception' => $debut->copy()->addDays((int) round(($i / max(1, $nb)) * $dureeSaison * 0.62) + mt_rand(-3, 3)),
                ];
            }
        }
        usort($lignes, fn ($a, $b) => $a['reception'] <=> $b['reception']);

        $numero = 1000;
        foreach ($lignes as $k => $l) {
            $numero += mt_rand(3, 17);
            $type = $types[array_rand($types)];
            $forme = $type === 'SCI' ? 'SCI' : ($type === 'Association' ? 'Association' : self::FORMES[mt_rand(0, 5)]);
            $nom = self::NOMS[$k % count(self::NOMS)];
            $client = $forme.' '.$nom.($k >= count(self::NOMS) ? ' '.['Nord', 'Sud', 'Centre', 'Caraïbe'][intdiv($k, count(self::NOMS)) % 4] : '');
            $heures = (float) [8, 10, 12, 14, 16, 18, 21, 24, 28, 32, 35, 40, 48, 56][mt_rand(0, 13)];

            $intervenants = [
                RoleDossier::Collaborateur->value => $equipe[$l['collab']],
                RoleDossier::Chef->value => $equipe[$chefs[$k % 2]],
                RoleDossier::Associe->value => $equipe['HMA'],
            ];
            $parts = $planificateur->partsParRole($heures, [RoleDossier::Collaborateur, RoleDossier::Chef, RoleDossier::Associe]);
            [$dDebut, $dFin] = $planificateur->proposerDates($l['reception'], $parts['collaborateur'], $equipe[$l['collab']]->id);
            $echeance = CalendrierOuvre::ajouterJoursOuvres($dFin->copy()->addDay(), mt_rand(2, 12));
            if ($echeance->gt($fin)) {
                $echeance = $fin->copy();
            }

            [$statut, $avancementTemps] = $this->statutPour($dDebut, $dFin, $echeance, $aujourdhui);

            $dossier = Dossier::query()->create([
                'code' => 'D'.$numero,
                'client' => $client,
                'groupe_client' => mt_rand(1, 5) === 1 ? 'Groupe '.explode(' ', $nom)[1] : null,
                'type' => $type,
                'portefeuille' => match ($type) {
                    'SCI' => 'Immobilier',
                    'Association' => 'Associations',
                    'BNC' => 'Professions libérales',
                    default => $portefeuilles[0],
                },
                'date_reception' => $l['reception'],
                'date_debut' => $dDebut,
                'date_fin' => $dFin,
                'echeance' => $echeance,
                'heures_prevues' => $heures,
                'statut' => $statut,
                'etape_workflow' => $this->etapePour($statut),
                'sla_heures' => 48,
                'critere' => mt_rand(1, 3),
            ]);

            foreach ($intervenants as $role => $u) {
                Affectation::query()->create([
                    'dossier_id' => $dossier->id, 'user_id' => $u->id, 'role_dossier' => $role,
                    'heures_prevues' => $parts[$role],
                    'commentaire' => $role === 'collaborateur' && mt_rand(1, 6) === 1 ? ['Relancer le client pour les relevés bancaires.', 'Attente de l\'inventaire de stock.', 'Client injoignable cette semaine.', 'Pièces reçues, saisie en cours.'][mt_rand(0, 3)] : null,
                ]);
            }
            $planificateur->ventiler($dossier->fresh('affectations'));
            $service->creerChecklistParDefaut($dossier);
            $this->cocherChecklist($dossier, $statut, $equipe[$l['collab']]);
            $this->temps($dossier, $avancementTemps, $equipe[$l['collab']], $equipe[$chefs[$k % 2]], $aujourdhui);
            $this->audit($dossier, $statut, $equipe[$l['collab']], $equipe[$chefs[$k % 2]]);
        }

        // Cumul des temps réels.
        DB::statement('UPDATE dossiers SET heures_realisees = COALESCE((SELECT SUM(heures) FROM temps_realises t WHERE t.dossier_id = dossiers.id), 0)');
    }

    /** @return array{0:StatutDossier,1:float} statut et part du budget d'heures consommée */
    private function statutPour(Carbon $debut, Carbon $fin, Carbon $echeance, Carbon $aujourdhui): array
    {
        $tirage = mt_rand(1, 100);
        if ($fin->lt($aujourdhui)) {
            // Période de travail passée.
            return match (true) {
                $tirage <= 80 => [StatutDossier::LiasseEnvoyee, mt_rand(80, 125) / 100],
                $tirage <= 88 => [StatutDossier::RevueAssocie, mt_rand(85, 110) / 100],
                $tirage <= 94 => [StatutDossier::RevueEnCours, mt_rand(75, 120) / 100],
                default => [StatutDossier::EnRetard, mt_rand(60, 130) / 100],
            };
        }
        if ($debut->lte($aujourdhui)) {
            $part = max(0.1, min(1, $debut->diffInDays($aujourdhui) / max(1, $debut->diffInDays($fin) + 1)));

            return match (true) {
                $tirage <= 62 => [StatutDossier::EnCours, $part * mt_rand(70, 125) / 100],
                $tirage <= 86 => [StatutDossier::RevueEnCours, $part * mt_rand(90, 115) / 100 + 0.2],
                $tirage <= 92 => [StatutDossier::EnRetard, $part * mt_rand(90, 140) / 100],
                default => [StatutDossier::NonTraite, 0.0],
            };
        }

        return [StatutDossier::NonTraite, 0.0];
    }

    private function etapePour(StatutDossier $s): EtapeWorkflow
    {
        return match ($s) {
            StatutDossier::NonTraite => EtapeWorkflow::Reception,
            StatutDossier::EnCours, StatutDossier::EnRetard => EtapeWorkflow::Revision,
            StatutDossier::RevueEnCours => EtapeWorkflow::Revision,
            StatutDossier::RevueAssocie => EtapeWorkflow::ValidationAssocie,
            StatutDossier::LiasseEnvoyee => mt_rand(0, 1) ? EtapeWorkflow::Envoi : EtapeWorkflow::Depot,
        };
    }

    private function cocherChecklist(Dossier $dossier, StatutDossier $statut, User $collab): void
    {
        $part = match ($statut) {
            StatutDossier::NonTraite => mt_rand(0, 1) ? 0.0 : 0.25,
            StatutDossier::EnCours, StatutDossier::EnRetard => 0.5,
            StatutDossier::RevueEnCours => 0.75,
            default => 1.0,
        };
        $items = ChecklistItem::query()->where('dossier_id', $dossier->id)->orderBy('position')->get();
        $aCocher = (int) round($items->count() * $part);
        foreach ($items->take($aCocher) as $item) {
            $item->update(['fait' => true, 'fait_par' => $collab->id, 'fait_le' => now()->subDays(mt_rand(1, 30))]);
        }
        $dossier->update(['pieces_critiques_ok' => ! $items->skip($aCocher)->contains('obligatoire', true)]);
    }

    private function temps(Dossier $dossier, float $part, User $collab, User $chef, Carbon $aujourdhui): void
    {
        $total = round($dossier->heures_prevues * $part * 2) / 2;
        if ($total <= 0) {
            return;
        }
        $jourFin = $dossier->date_fin->lt($aujourdhui) ? $dossier->date_fin : $aujourdhui->copy()->subDay();
        $jours = max(1, $dossier->date_debut->diffInDays($jourFin));
        $morceaux = max(1, min(5, (int) ceil($total / 7)));
        $restant = $total;
        for ($i = 0; $i < $morceaux; $i++) {
            $h = $i === $morceaux - 1 ? $restant : round($total / $morceaux * 2) / 2;
            $restant -= $h;
            if ($h <= 0) {
                continue;
            }
            $date = $dossier->date_debut->copy()->addDays((int) floor($jours * ($i + 0.5) / $morceaux));
            TempsRealise::query()->create([
                'dossier_id' => $dossier->id,
                'user_id' => $i === $morceaux - 1 && $morceaux > 2 ? $chef->id : $collab->id,
                'date' => $date->min($aujourdhui)->toDateString(),
                'heures' => $h,
                'source' => $i % 2 ? 'import_csv' : 'saisie',
            ]);
        }
    }

    private function audit(Dossier $dossier, StatutDossier $statut, User $collab, User $chef): void
    {
        $chaine = [StatutDossier::NonTraite, StatutDossier::EnCours, StatutDossier::RevueEnCours, StatutDossier::RevueAssocie, StatutDossier::LiasseEnvoyee];
        $cible = $statut === StatutDossier::EnRetard ? 1 : array_search($statut, $chaine, true);
        $date = $dossier->date_debut->copy()->setTime(9, 0);
        for ($i = 1; $i <= $cible; $i++) {
            AuditLog::query()->create([
                'user_id' => $i >= 3 ? $chef->id : $collab->id,
                'action' => 'statut',
                'cible_type' => 'dossier',
                'cible_id' => $dossier->id,
                'message' => $chaine[$i - 1]->libelle().' → '.$chaine[$i]->libelle(),
                'meta' => ['de' => $chaine[$i - 1]->value, 'vers' => $chaine[$i]->value],
                'created_at' => $date->copy()->addDays($i * 2)->min(now()),
            ]);
        }
        if ($statut === StatutDossier::EnRetard) {
            AuditLog::query()->create([
                'user_id' => $collab->id, 'action' => 'statut', 'cible_type' => 'dossier', 'cible_id' => $dossier->id,
                'message' => 'En cours → En retard', 'meta' => ['de' => 'en_cours', 'vers' => 'en_retard'],
                'created_at' => now()->subDays(mt_rand(1, 5)),
            ]);
        }
    }

    private function alertesManuelles(): void
    {
        $dossiers = Dossier::query()->actifs()->inRandomOrder(42)->limit(3)->get();
        $messages = [
            ['Pièces bancaires manquantes', 'Le client n\'a pas transmis les relevés de décembre.', 'attention'],
            ['Point avec le client à prévoir', 'Écart important sur les stocks à expliquer avant la revue.', 'info'],
            ['Liasse à valider en priorité', 'Le client a une demande de financement en cours.', 'critique'],
        ];
        foreach ($dossiers as $i => $d) {
            [$titre, $message, $niveau] = $messages[$i];
            Alerte::query()->create([
                'dossier_id' => $d->id, 'type' => 'manuelle', 'niveau' => $niveau,
                'titre' => $titre, 'message' => $d->code.' : '.$message, 'ouverte' => true,
                'creee_par' => User::query()->where('code', 'KBE')->value('id'),
            ]);
        }
    }
}
