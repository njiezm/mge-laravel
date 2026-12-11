<?php

namespace Tests\Feature;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AideNouveautesTest extends TestCase
{
    use RefreshDatabase;

    public function test_aide_et_nouveautes_accessibles_a_tous_les_roles(): void
    {
        foreach (Role::cases() as $role) {
            $user = $this->utilisateur($role);
            $this->actingAs($user)->get('/aide')->assertOk()
                ->assertSee('Prendre en main MG Planner')
                ->assertSee('Questions fréquentes')
                ->assertSee('Revoir la visite');
            $this->actingAs($user)->get('/nouveautes')->assertOk()
                ->assertSee('Ce qui change par rapport à l\'ancienne version', false)
                ->assertSee(config('mgp.version'));
        }
    }

    public function test_les_invites_n_y_ont_pas_acces(): void
    {
        $this->get('/aide')->assertRedirect('/connexion');
        $this->get('/nouveautes')->assertRedirect('/connexion');
        $this->get('/aide/guide.pdf')->assertRedirect('/connexion');
    }

    public function test_l_aide_adapte_les_gestes_au_role(): void
    {
        $this->actingAs($this->utilisateur(Role::Collaborateur))->get('/aide')
            ->assertSee('Changer un statut')->assertDontSee('Importer un fichier Excel');
        $this->actingAs($this->utilisateur(Role::Chef))->get('/aide')
            ->assertSee('Réaffecter un dossier')->assertDontSee('Importer un fichier Excel');
        $this->actingAs($this->utilisateur(Role::Admin))->get('/aide')
            ->assertSee('Importer un fichier Excel')->assertSee('Lancer un export');
    }

    public function test_guide_pdf_telechargeable(): void
    {
        $r = $this->actingAs($this->utilisateur(Role::Collaborateur))->get('/aide/guide.pdf');
        $r->assertOk();
        $this->assertStringStartsWith('%PDF', $r->getContent());
        $this->assertStringContainsString('guide', $r->headers->get('Content-Disposition'));
    }

    public function test_la_visite_s_affiche_a_la_premiere_arrivee_puis_est_memorisee(): void
    {
        $user = $this->utilisateur(Role::Collaborateur, ['visite_vue_at' => null]);

        $this->actingAs($user)->get('/tableau-de-bord')->assertSee('id="visite-mgp"', false)->assertSee('Votre dossier en cours');
        // Pas ailleurs que sur le tableau de bord.
        $this->actingAs($user)->get('/dossiers')->assertDontSee('id="visite-mgp"', false);

        $this->actingAs($user)->postJson('/aide/visite-vue')->assertOk();
        $this->assertNotNull($user->fresh()->visite_vue_at);
        $this->actingAs($user->fresh())->get('/tableau-de-bord')->assertDontSee('id="visite-mgp"', false);

        // « Revoir la visite » la relance sans toucher à la mémorisation.
        $this->actingAs($user->fresh())->get('/tableau-de-bord?visite=1')->assertSee('id="visite-mgp"', false);
        $this->assertNotNull($user->fresh()->visite_vue_at);
    }

    public function test_la_visite_depend_du_role(): void
    {
        $chef = $this->utilisateur(Role::Chef, ['visite_vue_at' => null]);
        $this->actingAs($chef)->get('/tableau-de-bord')->assertSee('Le planning global')->assertDontSee('Votre dossier en cours');

        $admin = $this->utilisateur(Role::Admin, ['visite_vue_at' => null]);
        $this->actingAs($admin)->get('/tableau-de-bord')->assertSee('Import des dossiers');
    }

    public function test_le_point_nouveau_disparait_apres_lecture_des_nouveautes(): void
    {
        $user = $this->utilisateur(Role::Collaborateur, ['nouveautes_vues_version' => null]);
        $this->assertTrue($user->aDesNouveautes());
        $this->actingAs($user)->get('/tableau-de-bord')->assertSee('data-point-nouveau', false);

        $this->actingAs($user)->get('/nouveautes')->assertOk();
        $user->refresh();
        $this->assertSame(config('mgp.version'), $user->nouveautes_vues_version);
        $this->assertFalse($user->aDesNouveautes());
        $this->actingAs($user)->get('/tableau-de-bord')->assertDontSee('data-point-nouveau', false);
    }

    public function test_le_point_nouveau_revient_a_la_version_suivante(): void
    {
        $user = $this->utilisateur(Role::Collaborateur, ['nouveautes_vues_version' => '1.0.0']);
        config(['mgp.version' => '1.1.0']);
        $this->assertTrue($user->aDesNouveautes());
        $this->actingAs($user)->get('/tableau-de-bord')->assertSee('data-point-nouveau', false);
    }
}
