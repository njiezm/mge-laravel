<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Dossier;
use App\Models\Import;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportTest extends TestCase
{
    use RefreshDatabase;

    private function fichier(array $lignes): UploadedFile
    {
        $entetes = 'Code dossier;Client;Groupe;Type;Portefeuille;Collaborateur;Chef de mission;Associé;Heures prévues;Date réception;Échéance;Date début;Date fin;Critère';
        $contenu = "\u{FEFF}".$entetes."\n".implode("\n", $lignes)."\n";

        return UploadedFile::fake()->createWithContent('dossiers.csv', $contenu);
    }

    public function test_import_avec_lignes_invalides(): void
    {
        Storage::fake('local');
        $admin = $this->utilisateur(Role::Admin);
        $this->utilisateur(Role::Collaborateur, ['code' => 'COL1']);
        $this->utilisateur(Role::Chef, ['code' => 'CHE1']);

        $fichier = $this->fichier([
            'D001;Société Alpha;;Liasse IS;Portefeuille A;COL1;CHE1;;24;06/01/2026;30/04/2026;;;1',
            'D002;Société Beta;;BNC;Portefeuille B;COL1;;;abc;07/01/2026;30/04/2026;;;2',          // heures non numériques
            ';Sans code;;;;COL1;;;10;;;;;',                                                          // code manquant
            'D001;Doublon;;;;COL1;;;10;;;;;',                                                        // code en double
            'D005;Société Epsilon;;SCI;;COL1;;;8;32/13/2026;;;;',                                    // date invalide
            'D006;Société Zêta;;SCI;;NOUVEAU;;;12;08/01/2026;15/05/2026;;;',                          // collaborateur inconnu
        ]);

        $this->actingAs($admin)->post('/admin/imports', ['fichier' => $fichier])->assertRedirect();
        $import = Import::query()->latest('id')->firstOrFail();

        $this->assertSame('apercu', $import->statut);
        $this->assertSame(6, $import->total_lignes);
        $this->assertSame(2, $import->lignes_valides);
        $this->assertSame(4, $import->lignes_erreurs);
        $this->assertArrayHasKey('NOUVEAU', $import->rapport['manquants']);

        // Aperçu lisible, aucun dossier encore créé.
        $this->actingAs($admin)->get("/admin/imports/{$import->id}")->assertOk()->assertSee('Heures prévues non numériques');
        $this->assertSame(0, Dossier::query()->count());

        // Sans choix pour les comptes manquants : refus explicite.
        $this->actingAs($admin)->post("/admin/imports/{$import->id}/confirmer")->assertSessionHasErrors('creer_manquants');

        // Création des manquants sur confirmation.
        $this->actingAs($admin)->post("/admin/imports/{$import->id}/confirmer", ['creer_manquants' => 1])->assertRedirect();
        $import->refresh();
        $this->assertSame('termine', $import->statut);
        $this->assertSame(2, $import->rapport['execution']['crees']);
        $this->assertSame(['D001', 'D006'], Dossier::query()->orderBy('code')->pluck('code')->all());

        $nouveau = User::query()->where('code', 'NOUVEAU')->firstOrFail();
        $this->assertTrue($nouveau->doit_changer_mdp);
        $this->assertStringEndsWith('@'.config('mgp.domaine_comptes_import'), $nouveau->email);

        $d1 = Dossier::query()->where('code', 'D001')->firstOrFail();
        $this->assertSame(2, $d1->affectations()->count());
        $this->assertNotNull($d1->date_debut);
        $this->assertGreaterThan(0, $d1->ventilations()->sum('heures'));
        $this->assertGreaterThan(0, $d1->checklist()->count());
    }

    public function test_import_par_lots(): void
    {
        Storage::fake('local');
        config(['mgp.import_taille_lot' => 2]);
        $admin = $this->utilisateur(Role::Admin);
        $this->utilisateur(Role::Collaborateur, ['code' => 'COL1']);

        $lignes = [];
        for ($i = 1; $i <= 5; $i++) {
            $lignes[] = sprintf('L%03d;Client %d;;BNC;;COL1;;;5;0%d/01/2026;30/04/2026;;;', $i, $i, $i);
        }
        $this->actingAs($admin)->post('/admin/imports', ['fichier' => $this->fichier($lignes)]);
        $import = Import::query()->latest('id')->firstOrFail();
        $this->actingAs($admin)->post("/admin/imports/{$import->id}/confirmer");

        $import->refresh();
        $this->assertSame('termine', $import->statut);
        $this->assertSame(3, $import->rapport['execution']['lots']);
        $this->assertSame(5, Dossier::query()->count());
    }

    /** Import téléversé, analysé, puis laissé « en attente » comme par une version précédente sans worker. */
    private function importEnAttente(User $admin, int $n = 3): Import
    {
        $this->utilisateur(Role::Collaborateur, ['code' => 'COL1']);
        $lignes = [];
        for ($i = 1; $i <= $n; $i++) {
            $lignes[] = sprintf('L%03d;Client %d;;BNC;;COL1;;;5;0%d/01/2026;30/04/2026;;;', $i, $i, $i);
        }
        $this->actingAs($admin)->post('/admin/imports', ['fichier' => $this->fichier($lignes)]);
        $import = Import::query()->latest('id')->firstOrFail();
        $import->update(['statut' => 'en_attente', 'options' => ['creer_manquants' => false]]);

        return $import;
    }

    public function test_l_import_se_fait_tout_de_suite_meme_avec_une_file_d_attente_configuree(): void
    {
        Storage::fake('local');
        Queue::fake();
        config(['queue.default' => 'database']); // .env repris d'une autre appli, sans worker
        $admin = $this->utilisateur(Role::Admin);
        $this->utilisateur(Role::Collaborateur, ['code' => 'COL1']);
        $this->actingAs($admin)->post('/admin/imports', ['fichier' => $this->fichier(['L001;Client 1;;BNC;;COL1;;;5;01/01/2026;30/04/2026;;;'])]);
        $import = Import::query()->latest('id')->firstOrFail();

        $this->actingAs($admin)->post("/admin/imports/{$import->id}/confirmer")->assertSessionHas('succes');

        $this->assertSame('termine', $import->refresh()->statut);
        $this->assertSame(1, Dossier::query()->count());
        Queue::assertNothingPushed();
    }

    public function test_un_import_bloque_se_voit_et_se_lance_depuis_l_ecran(): void
    {
        Storage::fake('local');
        $admin = $this->utilisateur(Role::Admin);
        $import = $this->importEnAttente($admin);

        $this->actingAs($admin)->getJson("/admin/imports/{$import->id}/progression")
            ->assertOk()->assertJson(['statut' => 'en_attente', 'en_cours' => true, 'bloque' => false, 'total' => 3]);
        $page = $this->actingAs($admin)->get("/admin/imports/{$import->id}")->assertSee('Import en attente de traitement');
        $this->assertMatchesRegularExpression('/data-suivi="bloque"\s+hidden/', $page->getContent());
        // Pas encore bloqué : « Lancer maintenant » est refusé.
        $this->actingAs($admin)->post("/admin/imports/{$import->id}/relancer")->assertSessionHasErrors('import');

        $this->travel(2)->minutes();
        $this->actingAs($admin)->getJson("/admin/imports/{$import->id}/progression")->assertJson(['bloque' => true]);
        $this->actingAs($admin)->get("/admin/imports/{$import->id}")->assertSee('L\'import n\'avance pas.', false);

        $this->actingAs($admin)->post("/admin/imports/{$import->id}/relancer")->assertSessionHas('succes');
        $this->assertSame('termine', $import->refresh()->statut);
        $this->assertSame(3, Dossier::query()->count());
        $this->actingAs($admin)->getJson("/admin/imports/{$import->id}/progression")->assertJson(['en_cours' => false]);
    }

    public function test_la_commande_lance_les_imports_en_attente(): void
    {
        Storage::fake('local');
        $import = $this->importEnAttente($this->utilisateur(Role::Admin), 2);

        $this->artisan('mgp:lancer-imports')->expectsOutputToContain('terminé : 2 créé(s)')->assertSuccessful();

        $this->assertSame('termine', $import->refresh()->statut);
        $this->artisan('mgp:lancer-imports')->expectsOutput('Aucun import en attente.')->assertSuccessful();
    }

    public function test_sans_queue_connection_l_import_se_fait_dans_la_requete(): void
    {
        $config = require base_path('config/queue.php');
        $this->assertSame(env('QUEUE_CONNECTION', 'sync'), $config['default']);
        $this->assertStringContainsString("env('QUEUE_CONNECTION', 'sync')", file_get_contents(base_path('config/queue.php')));
    }

    public function test_seul_l_admin_importe(): void
    {
        $chef = $this->utilisateur(Role::Chef);
        $this->actingAs($chef)->get('/admin/imports')->assertForbidden();
        $this->actingAs($chef)->get('/admin/imports/modele')->assertForbidden();
    }

    public function test_modele_vide_telechargeable(): void
    {
        $admin = $this->utilisateur(Role::Admin);
        $reponse = $this->actingAs($admin)->get('/admin/imports/modele');
        $reponse->assertOk();
        $this->assertStringContainsString('spreadsheetml', $reponse->headers->get('Content-Type'));
    }
}
