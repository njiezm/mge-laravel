<?php

namespace Tests\Feature;

use App\Import\AnalyseurImport;
use App\Import\ModeleClasseur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuideFichierTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_guide_est_public_et_lie_depuis_la_connexion(): void
    {
        $this->get('/guide-fichier-annuel')
            ->assertOk()
            ->assertSee('Préparer le fichier Excel annuel des dossiers')
            ->assertSee('Code dossier')
            ->assertSee('N°Dossier');

        $this->get('/connexion')->assertSee(route('guide-fichier'), false);
    }

    public function test_modele_et_exemple_se_telechargent_sans_connexion(): void
    {
        $this->get('/guide-fichier-annuel/modele.xlsx')->assertOk()->assertDownload('mg-planner-modele-import.xlsx');
        $this->get('/guide-fichier-annuel/exemple.xlsx')->assertOk()->assertDownload('mg-planner-exemple-fichier-annuel.xlsx');
    }

    public function test_l_exemple_publie_passe_l_analyse_sans_erreur(): void
    {
        $chemin = tempnam(sys_get_temp_dir(), 'mgp').'.xlsx';
        ob_start();
        ModeleClasseur::telecharger(avecExemples: true)->sendContent();
        file_put_contents($chemin, ob_get_clean());

        $analyse = app(AnalyseurImport::class)->analyser($chemin);
        @unlink($chemin);

        $this->assertSame(count(ModeleClasseur::EXEMPLES), $analyse['total']);
        $this->assertSame(0, $analyse['erreurs']);
    }
}
