<?php

namespace Tests\Unit;

use App\Enums\StatutDossier;
use PHPUnit\Framework\TestCase;

class StatutDossierTest extends TestCase
{
    public function test_transitions_autorisees(): void
    {
        $this->assertTrue(StatutDossier::NonTraite->peutPasserA(StatutDossier::EnCours));
        $this->assertTrue(StatutDossier::EnCours->peutPasserA(StatutDossier::RevueEnCours));
        $this->assertTrue(StatutDossier::RevueAssocie->peutPasserA(StatutDossier::LiasseEnvoyee));
        $this->assertTrue(StatutDossier::EnRetard->peutPasserA(StatutDossier::EnCours));
    }

    public function test_transitions_interdites(): void
    {
        $this->assertFalse(StatutDossier::NonTraite->peutPasserA(StatutDossier::LiasseEnvoyee));
        $this->assertFalse(StatutDossier::NonTraite->peutPasserA(StatutDossier::RevueAssocie));
        $this->assertFalse(StatutDossier::EnCours->peutPasserA(StatutDossier::LiasseEnvoyee));
        $this->assertFalse(StatutDossier::LiasseEnvoyee->peutPasserA(StatutDossier::NonTraite));
    }

    public function test_transitions_reservees_a_l_encadrement(): void
    {
        $this->assertTrue(StatutDossier::transitionReserveeEncadrement(StatutDossier::RevueEnCours, StatutDossier::RevueAssocie));
        $this->assertTrue(StatutDossier::transitionReserveeEncadrement(StatutDossier::RevueAssocie, StatutDossier::LiasseEnvoyee));
        $this->assertTrue(StatutDossier::transitionReserveeEncadrement(StatutDossier::LiasseEnvoyee, StatutDossier::RevueAssocie));
        $this->assertFalse(StatutDossier::transitionReserveeEncadrement(StatutDossier::NonTraite, StatutDossier::EnCours));
    }

    public function test_correspondance_des_anciens_statuts(): void
    {
        $this->assertSame(StatutDossier::EnCours, StatutDossier::depuisAncien('en_cours_traitement'));
        $this->assertSame(StatutDossier::EnCours, StatutDossier::depuisAncien('en cours'));
        $this->assertSame(StatutDossier::RevueEnCours, StatutDossier::depuisAncien('revu_en_cours'));
        $this->assertSame(StatutDossier::RevueAssocie, StatutDossier::depuisAncien('revu_associe'));
        $this->assertSame(StatutDossier::LiasseEnvoyee, StatutDossier::depuisAncien('validé'));
        $this->assertSame(StatutDossier::LiasseEnvoyee, StatutDossier::depuisAncien("valid\xE9"), 'validé en Latin-1 (actions.php)');
        $this->assertSame(StatutDossier::EnRetard, StatutDossier::depuisAncien('en retard'));
        $this->assertSame(StatutDossier::EnRetard, StatutDossier::depuisAncien('declarer_en_retard'));
        $this->assertSame(StatutDossier::NonTraite, StatutDossier::depuisAncien(''));
    }
}
