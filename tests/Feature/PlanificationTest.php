<?php

namespace Tests\Feature;

use App\Enums\NiveauAlerte;
use App\Enums\Role;
use App\Enums\StatutDossier;
use App\Enums\TypeAlerte;
use App\Models\Alerte;
use App\Models\Dossier;
use App\Planification\DetecteurRisques;
use App\Planification\MoteurPlanification;
use App\Planification\ProjectionCampagne;
use App\Support\Reglages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PlanificationTest extends TestCase
{
    use RefreshDatabase;

    private function types(array $risques): array
    {
        return array_map(fn ($r) => $r->type, $risques);
    }

    public function test_detection_du_retard(): void
    {
        $aujourdhui = Carbon::create(2026, 3, 16);
        $dossier = Dossier::factory()->make(['echeance' => Carbon::create(2026, 3, 13), 'statut' => StatutDossier::EnCours]);

        $risques = app(DetecteurRisques::class)->analyser($dossier, $aujourdhui);
        $this->assertContains(TypeAlerte::Retard, $this->types($risques));
        $this->assertSame(NiveauAlerte::Attention, $risques[0]->niveau);

        // Plus de 7 jours : critique.
        $dossier->echeance = Carbon::create(2026, 3, 1);
        $risques = app(DetecteurRisques::class)->analyser($dossier, $aujourdhui);
        $this->assertSame(NiveauAlerte::Critique, $risques[0]->niveau);
    }

    public function test_pas_de_retard_pour_une_liasse_envoyee(): void
    {
        $dossier = Dossier::factory()->make(['echeance' => Carbon::create(2026, 3, 1), 'statut' => StatutDossier::LiasseEnvoyee]);
        $this->assertSame([], app(DetecteurRisques::class)->analyser($dossier, Carbon::create(2026, 3, 16)));
    }

    public function test_depassement_et_echeance_proche(): void
    {
        $aujourdhui = Carbon::create(2026, 3, 16);
        $dossier = Dossier::factory()->make([
            'echeance' => Carbon::create(2026, 3, 18), 'statut' => StatutDossier::NonTraite,
            'heures_prevues' => 10, 'heures_realisees' => 13,
        ]);
        $types = $this->types(app(DetecteurRisques::class)->analyser($dossier, $aujourdhui));
        $this->assertContains(TypeAlerte::Depassement, $types);
        $this->assertContains(TypeAlerte::EcheanceProche, $types);
    }

    public function test_le_moteur_cree_une_alerte_sans_doublon(): void
    {
        $collab = $this->utilisateur(Role::Collaborateur);
        $dossier = $this->dossierPour($collab, ['echeance' => today()->subDays(3), 'date_fin' => today()->subDays(3), 'statut' => StatutDossier::EnCours]);

        app(MoteurPlanification::class)->analyser();
        app(MoteurPlanification::class)->analyser();

        $this->assertSame(1, Alerte::query()->where('dossier_id', $dossier->id)->where('type', TypeAlerte::Retard->value)->where('ouverte', true)->count());
    }

    public function test_projection_de_fin_de_campagne(): void
    {
        app(Reglages::class)->enregistrer(['saison_debut' => '2026-01-12', 'saison_fin' => '2026-05-15']);

        // Moitié du travail faite après environ un tiers de la saison : fin estimée avant la fin de saison.
        $dossiers = collect([
            Dossier::factory()->make(['heures_prevues' => 10, 'statut' => StatutDossier::LiasseEnvoyee]),
            Dossier::factory()->make(['heures_prevues' => 10, 'statut' => StatutDossier::NonTraite]),
        ]);
        $p = app(ProjectionCampagne::class)->calculer($dossiers, Carbon::create(2026, 2, 23));
        $this->assertEqualsWithDelta(0.5, $p->avancement, 0.0001);
        $this->assertNotNull($p->dateFinEstimee);
        $this->assertFalse($p->estEnRetard());
        $this->assertLessThan(0, $p->ecartJours);

        // Très peu d'avancement tard dans la saison : retard estimé.
        $lents = collect([
            Dossier::factory()->make(['heures_prevues' => 10, 'statut' => StatutDossier::EnCours]),
            Dossier::factory()->make(['heures_prevues' => 90, 'statut' => StatutDossier::NonTraite]),
        ]);
        $p = app(ProjectionCampagne::class)->calculer($lents, Carbon::create(2026, 4, 20));
        $this->assertTrue($p->estEnRetard());
        $this->assertGreaterThan(0, $p->ecartJours);
    }
}
