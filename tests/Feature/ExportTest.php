<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Exports\ServiceExport;
use App\Mail\ExportPlanifieMail;
use App\Models\ExportPlanifie;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_tous_les_exports_se_telechargent(): void
    {
        $admin = $this->utilisateur(Role::Admin);
        $collab = $this->utilisateur(Role::Collaborateur);
        $this->dossierPour($collab, ['client' => 'Société Test Export']);

        foreach (array_keys(ServiceExport::JEUX) as $jeu) {
            foreach (array_keys(ServiceExport::FORMATS) as $format) {
                $r = $this->actingAs($admin)->get("/admin/exports/telecharger?jeu={$jeu}&format={$format}");
                $r->assertOk();
                $this->assertStringContainsString("mg-planner-{$jeu}-", $r->headers->get('Content-Disposition'));
                $this->assertNotEmpty($r->getContent(), "{$jeu}.{$format}");
            }
        }
    }

    public function test_csv_lisible_par_excel(): void
    {
        $admin = $this->utilisateur(Role::Admin);
        $collab = $this->utilisateur(Role::Collaborateur);
        $this->dossierPour($collab, ['client' => 'Société Test Export']);

        $contenu = $this->actingAs($admin)->get('/admin/exports/telecharger?jeu=dossiers&format=csv')->getContent();
        $this->assertStringStartsWith("\u{FEFF}", $contenu, 'BOM UTF-8 pour Excel');
        $this->assertStringContainsString(';', $contenu);
        $this->assertStringContainsString('Société Test Export', $contenu);
    }

    public function test_pdf_et_xlsx_valides(): void
    {
        $admin = $this->utilisateur(Role::Admin);
        $this->assertStringStartsWith('%PDF', $this->actingAs($admin)->get('/admin/exports/telecharger?jeu=alertes&format=pdf')->getContent());
        $this->assertStringStartsWith('PK', $this->actingAs($admin)->get('/admin/exports/telecharger?jeu=charge&format=xlsx')->getContent());
    }

    public function test_un_chef_ne_peut_pas_exporter(): void
    {
        $this->actingAs($this->utilisateur(Role::Chef))->get('/admin/exports/telecharger?jeu=dossiers&format=csv')->assertForbidden();
    }

    public function test_export_planifie_envoye_par_mail(): void
    {
        Mail::fake();
        $admin = $this->utilisateur(Role::Admin);
        $this->actingAs($admin)->post('/admin/exports-planifies', [
            'nom' => 'Hebdo', 'jeu' => 'dossiers', 'format' => 'csv', 'frequence' => 'hebdomadaire', 'jour' => 1, 'heure' => '07:00',
            'destinataires' => 'direction@exemple.test',
        ])->assertSessionHasNoErrors();

        $this->artisan('exports:planifies', ['--id' => ExportPlanifie::query()->value('id')])->assertSuccessful();
        Mail::assertSent(ExportPlanifieMail::class);
    }
}
