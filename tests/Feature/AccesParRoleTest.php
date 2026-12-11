<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Dossier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccesParRoleTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES_COMMUNES = [
        '/tableau-de-bord', '/planning', '/mon-planning', '/calendrier', '/kanban', '/dossiers', '/alertes', '/aide', '/nouveautes',
    ];

    private const PAGES_ENCADREMENT = ['/echeances', '/repartition'];

    private const PAGES_ADMIN = [
        '/admin/utilisateurs', '/admin/reglages', '/admin/statistiques', '/admin/imports', '/admin/exports', '/admin/journal',
    ];

    public function test_un_collaborateur_ne_voit_ni_echeances_ni_repartition_ni_admin(): void
    {
        $collab = $this->utilisateur(Role::Collaborateur);
        $this->dossierPour($collab);

        foreach (self::PAGES_COMMUNES as $page) {
            $this->actingAs($collab)->get($page)->assertOk();
        }
        foreach ([...self::PAGES_ENCADREMENT, ...self::PAGES_ADMIN] as $page) {
            $this->actingAs($collab)->get($page)->assertForbidden();
        }

        $menu = $this->actingAs($collab)->get('/tableau-de-bord');
        $menu->assertDontSee('href="'.url('/echeances').'"', false)
            ->assertDontSee('href="'.url('/repartition').'"', false)
            ->assertDontSee('href="'.url('/admin/utilisateurs').'"', false);
    }

    public function test_un_collaborateur_ne_voit_que_ses_dossiers(): void
    {
        $collab = $this->utilisateur(Role::Collaborateur);
        $sien = $this->dossierPour($collab, ['client' => 'Client du collaborateur']);
        $autre = Dossier::factory()->create(['client' => 'Client d un autre']);

        $this->actingAs($collab)->get("/dossiers/{$sien->id}")->assertOk();
        $this->actingAs($collab)->get("/dossiers/{$autre->id}")->assertForbidden();
        $this->actingAs($collab)->get('/dossiers')->assertSee('Client du collaborateur')->assertDontSee('Client d un autre');
    }

    public function test_chef_et_associe_accedent_a_l_encadrement_mais_pas_a_l_admin(): void
    {
        foreach ([Role::Chef, Role::Associe] as $role) {
            $user = $this->utilisateur($role);
            foreach ([...self::PAGES_COMMUNES, ...self::PAGES_ENCADREMENT] as $page) {
                $this->actingAs($user)->get($page)->assertOk();
            }
            foreach (self::PAGES_ADMIN as $page) {
                $this->actingAs($user)->get($page)->assertForbidden();
            }
        }
    }

    public function test_l_admin_accede_a_tout(): void
    {
        $admin = $this->utilisateur(Role::Admin);
        foreach ([...self::PAGES_COMMUNES, ...self::PAGES_ENCADREMENT, ...self::PAGES_ADMIN] as $page) {
            $this->actingAs($admin)->get($page)->assertOk();
        }
    }
}
