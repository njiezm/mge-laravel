<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\RoleDossier;
use App\Enums\StatutDossier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransitionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_collaborateur_fait_avancer_son_dossier(): void
    {
        $collab = $this->utilisateur(Role::Collaborateur);
        $dossier = $this->dossierPour($collab);

        $this->actingAs($collab)->patchJson("/dossiers/{$dossier->id}/statut", ['statut' => 'en_cours'])->assertOk();
        $this->assertSame(StatutDossier::EnCours, $dossier->fresh()->statut);
        $this->assertDatabaseHas('audit_logs', ['action' => 'statut', 'cible_id' => $dossier->id]);
    }

    public function test_une_transition_impossible_est_refusee(): void
    {
        $collab = $this->utilisateur(Role::Collaborateur);
        $dossier = $this->dossierPour($collab);

        $this->actingAs($collab)->patchJson("/dossiers/{$dossier->id}/statut", ['statut' => 'liasse_envoyee'])
            ->assertStatus(422)->assertJsonValidationErrors('statut');
        $this->assertSame(StatutDossier::NonTraite, $dossier->fresh()->statut);
    }

    public function test_la_revue_associe_est_reservee_a_l_encadrement(): void
    {
        $collab = $this->utilisateur(Role::Collaborateur);
        $dossier = $this->dossierPour($collab, ['statut' => StatutDossier::RevueEnCours]);

        $this->actingAs($collab)->patchJson("/dossiers/{$dossier->id}/statut", ['statut' => 'revue_associe'])->assertStatus(422);
        $this->assertSame(StatutDossier::RevueEnCours, $dossier->fresh()->statut);

        $chef = $this->utilisateur(Role::Chef);
        $this->actingAs($chef)->patchJson("/dossiers/{$dossier->id}/statut", ['statut' => 'revue_associe'])->assertOk();
        $this->assertSame(StatutDossier::RevueAssocie, $dossier->fresh()->statut);
    }

    public function test_un_collaborateur_ne_modifie_pas_le_dossier_d_un_autre(): void
    {
        $collab = $this->utilisateur(Role::Collaborateur);
        $autre = $this->dossierPour($this->utilisateur(Role::Collaborateur));

        $this->actingAs($collab)->patchJson("/dossiers/{$autre->id}/statut", ['statut' => 'en_cours'])->assertForbidden();
    }

    public function test_liasse_envoyee_ferme_les_alertes_automatiques(): void
    {
        $associe = $this->utilisateur(Role::Associe);
        $dossier = $this->dossierPour($associe, ['statut' => StatutDossier::RevueAssocie], RoleDossier::Associe);
        $dossier->alertes()->create([
            'type' => 'retard', 'niveau' => 'attention', 'titre' => 'Retard', 'message' => 'Test', 'cle' => "auto:retard:dossier:{$dossier->id}", 'ouverte' => true,
        ]);

        $this->actingAs($associe)->patchJson("/dossiers/{$dossier->id}/statut", ['statut' => 'liasse_envoyee'])->assertOk();
        $this->assertSame(0, $dossier->alertes()->where('ouverte', true)->count());
    }
}
