<?php

namespace Tests\Feature;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicationInstallableTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_manifeste_est_complet_et_ses_fichiers_existent(): void
    {
        $manifeste = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('MG Planner', $manifeste['name']);
        $this->assertSame('standalone', $manifeste['display']);
        $this->assertSame('/tableau-de-bord', $manifeste['start_url']);

        $tailles = collect($manifeste['icons'])->groupBy('purpose')->map->pluck('sizes');
        $this->assertContains('192x192', $tailles['any']);
        $this->assertContains('512x512', $tailles['any']);
        $this->assertContains('512x512', $tailles['maskable']);

        foreach ($manifeste['icons'] as $icone) {
            $this->assertFileExists(public_path(ltrim($icone['src'], '/')));
            [$largeur, $hauteur] = getimagesize(public_path(ltrim($icone['src'], '/')));
            $this->assertSame($icone['sizes'], "{$largeur}x{$hauteur}");
        }
        foreach ($manifeste['shortcuts'] as $raccourci) {
            $this->assertNotSame(404, $this->get($raccourci['url'])->status(), $raccourci['url']);
        }
        $this->assertFileExists(public_path('sw.js'));
    }

    public function test_la_page_hors_ligne_est_publique_et_sans_donnees(): void
    {
        $this->get('/hors-ligne')->assertOk()
            ->assertSee('Vous êtes hors ligne')
            ->assertDontSee('/build/assets', false);
    }

    public function test_les_pages_annoncent_le_manifeste(): void
    {
        $this->get('/connexion')->assertOk()->assertSee('rel="manifest" href="/manifest.webmanifest"', false);

        $this->actingAs($this->utilisateur(Role::Collaborateur))->get('/tableau-de-bord')->assertOk()
            ->assertSee('rel="manifest" href="/manifest.webmanifest"', false)
            ->assertSee('data-action="installer"', false);
    }

    public function test_le_service_worker_ne_garde_jamais_les_pages(): void
    {
        $sw = file_get_contents(public_path('sw.js'));

        // Les pages passent toujours par le réseau ; seule la page « hors ligne » sert de repli.
        $this->assertStringContainsString("fetch(requete).catch(function () {\n            return caches.match(HORS_LIGNE);", $sw);
        $this->assertStringContainsString("requete.method !== 'GET'", $sw);
    }
}
