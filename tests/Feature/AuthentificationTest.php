<?php

namespace Tests\Feature;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthentificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_invite_est_renvoye_vers_la_connexion(): void
    {
        $this->get('/tableau-de-bord')->assertRedirect('/connexion');
        $this->get('/connexion')->assertOk()->assertSee('Connexion');
    }

    public function test_connexion_par_email_ou_par_code(): void
    {
        $user = $this->utilisateur(Role::Collaborateur, ['email' => 'jean@exemple.test', 'code' => 'JDU']);

        $this->post('/connexion', ['identifiant' => 'JEAN@exemple.test', 'password' => UserFactory::MOT_DE_PASSE])
            ->assertRedirect('/tableau-de-bord');
        $this->assertAuthenticatedAs($user);

        $this->post('/deconnexion');
        $this->post('/connexion', ['identifiant' => 'jdu', 'password' => UserFactory::MOT_DE_PASSE])
            ->assertRedirect('/tableau-de-bord');
        $this->assertAuthenticatedAs($user);
    }

    public function test_mauvais_mot_de_passe_refuse(): void
    {
        $this->utilisateur(Role::Collaborateur, ['email' => 'jean@exemple.test']);

        $this->from('/connexion')->post('/connexion', ['identifiant' => 'jean@exemple.test', 'password' => 'faux'])
            ->assertRedirect('/connexion')->assertSessionHasErrors('identifiant');
        $this->assertGuest();
    }

    public function test_les_essais_de_connexion_sont_limites(): void
    {
        $this->utilisateur(Role::Collaborateur, ['email' => 'jean@exemple.test']);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/connexion', ['identifiant' => 'jean@exemple.test', 'password' => 'faux']);
        }
        $this->post('/connexion', ['identifiant' => 'jean@exemple.test', 'password' => 'faux'])->assertStatus(429);
    }

    public function test_compte_desactive_refuse(): void
    {
        $this->utilisateur(Role::Collaborateur, ['email' => 'jean@exemple.test', 'actif' => false]);

        $this->post('/connexion', ['identifiant' => 'jean@exemple.test', 'password' => UserFactory::MOT_DE_PASSE]);
        $this->assertGuest();
    }

    public function test_premiere_connexion_impose_le_changement_de_mot_de_passe(): void
    {
        $user = $this->utilisateur(Role::Collaborateur, ['doit_changer_mdp' => true]);

        $this->actingAs($user)->get('/tableau-de-bord')->assertRedirect('/premiere-connexion');
        $this->actingAs($user)->get('/dossiers')->assertRedirect('/premiere-connexion');
        $this->actingAs($user)->get('/premiere-connexion')->assertOk();
    }

    public function test_premiere_connexion_applique_la_politique_de_complexite(): void
    {
        $user = $this->utilisateur(Role::Collaborateur, ['doit_changer_mdp' => true]);

        $this->actingAs($user)->from('/premiere-connexion')->put('/premiere-connexion', [
            'mot_de_passe_actuel' => UserFactory::MOT_DE_PASSE,
            'password' => 'simple',
            'password_confirmation' => 'simple',
        ])->assertSessionHasErrors('password');
        $this->assertTrue($user->fresh()->doit_changer_mdp);

        $nouveau = 'Nouveau-Mdp-Solide-42!';
        $this->actingAs($user)->put('/premiere-connexion', [
            'mot_de_passe_actuel' => UserFactory::MOT_DE_PASSE,
            'password' => $nouveau,
            'password_confirmation' => $nouveau,
        ])->assertRedirect('/tableau-de-bord');
        $this->assertFalse($user->fresh()->doit_changer_mdp);
        $this->actingAs($user->fresh())->get('/tableau-de-bord')->assertOk();
    }

    public function test_mot_de_passe_oublie_repond_sans_reveler_le_compte(): void
    {
        $this->utilisateur(Role::Collaborateur, ['email' => 'jean@exemple.test']);

        $this->get('/mot-de-passe-oublie')->assertOk();
        $this->post('/mot-de-passe-oublie', ['email' => 'jean@exemple.test'])->assertSessionHasNoErrors();
        $this->post('/mot-de-passe-oublie', ['email' => 'inconnu@exemple.test'])->assertSessionHasNoErrors();
    }
}
