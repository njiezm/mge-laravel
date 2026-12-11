<?php

namespace Tests\Unit;

use App\Planification\CalendrierOuvre;
use App\Planification\JoursFeriesMartinique;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class JoursFeriesTest extends TestCase
{
    public function test_le_22_mai_est_ferie_en_martinique(): void
    {
        foreach ([2025, 2026, 2027] as $annee) {
            $this->assertTrue(JoursFeriesMartinique::estFerie(Carbon::create($annee, 5, 22)), "22 mai {$annee}");
        }
        $this->assertStringContainsString('esclavage', mb_strtolower(JoursFeriesMartinique::libelle(Carbon::create(2026, 5, 22))));
    }

    public function test_le_21_juillet_est_ferie(): void
    {
        $this->assertTrue(JoursFeriesMartinique::estFerie(Carbon::create(2026, 7, 21)));
    }

    public function test_paques_et_lundi_de_paques_calcules(): void
    {
        $this->assertSame('2025-04-20', JoursFeriesMartinique::paques(2025)->toDateString());
        $this->assertSame('2026-04-05', JoursFeriesMartinique::paques(2026)->toDateString());
        $this->assertSame('2027-03-28', JoursFeriesMartinique::paques(2027)->toDateString());

        $this->assertTrue(JoursFeriesMartinique::estFerie(Carbon::create(2025, 4, 21)), 'lundi de Pâques 2025');
        $this->assertTrue(JoursFeriesMartinique::estFerie(Carbon::create(2026, 4, 6)), 'lundi de Pâques 2026');
        $this->assertFalse(JoursFeriesMartinique::estFerie(Carbon::create(2026, 4, 1)), 'pas de Pâques « approximatif » au 1er avril');
    }

    public function test_ascension_et_pentecote(): void
    {
        $this->assertTrue(JoursFeriesMartinique::estFerie(Carbon::create(2026, 5, 14)), 'Ascension 2026');
        $this->assertTrue(JoursFeriesMartinique::estFerie(Carbon::create(2026, 5, 25)), 'lundi de Pentecôte 2026');
    }

    public function test_les_feries_sont_exclus_des_jours_ouvres(): void
    {
        // Semaine du 18 au 22 mai 2026 : 22 mai férié (vendredi) → 4 jours ouvrés.
        $this->assertSame(4, CalendrierOuvre::joursOuvres(Carbon::create(2026, 5, 18), Carbon::create(2026, 5, 22)));
        $this->assertFalse(CalendrierOuvre::estOuvre(Carbon::create(2026, 5, 22)));
        $this->assertFalse(CalendrierOuvre::estOuvre(Carbon::create(2026, 5, 23)), 'samedi');
        $this->assertTrue(CalendrierOuvre::estOuvre(Carbon::create(2026, 5, 21)));
    }
}
