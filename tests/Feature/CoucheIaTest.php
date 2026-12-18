<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\RoleDossier;
use App\Enums\StatutDossier;
use App\Ia\AssistantCampagne;
use App\Ia\ReglagesIa;
use App\Models\AuditLog;
use App\Models\Reglage;
use App\Models\User;
use App\Support\Reglages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CoucheIaTest extends TestCase
{
    use RefreshDatabase;

    private const CLE = 'sk-ant-api03-cle-de-test-1234567890-WXYZ';

    private const URL = 'api.anthropic.com/v1/messages';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        // Fournisseur par défaut (« auto »), quel que soit le .env local.
        config(['planification.suggestions' => 'auto']);
    }

    /** Corps JSON envoyé à l'API, accents compris (le JSON brut les échappe en \\u00e9). */
    private static function corps(Request $r): string
    {
        return (string) json_encode($r->data(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function activerIa(bool $nomsDossiers = false): void
    {
        $ia = app(ReglagesIa::class);
        $ia->enregistrerCle(self::CLE);
        $ia->enregistrer(['active' => true, 'modele' => 'claude-sonnet-5-5', 'noms_dossiers' => $nomsDossiers]);
    }

    /** Réponse de l'API Messages, avec un bloc de réflexion vide comme le renvoient les modèles récents. */
    private function reponseClaude(array|string $contenu, int $entree = 1200, int $sortie = 300)
    {
        return Http::response([
            'id' => 'msg_test',
            'type' => 'message',
            'role' => 'assistant',
            'model' => 'claude-sonnet-5-5',
            'content' => [
                ['type' => 'thinking', 'thinking' => '', 'signature' => 'x'],
                ['type' => 'text', 'text' => is_array($contenu) ? json_encode($contenu) : $contenu],
            ],
            'stop_reason' => 'end_turn',
            'usage' => ['input_tokens' => $entree, 'output_tokens' => $sortie],
        ]);
    }

    private function syntheseFactice(): array
    {
        return [
            'points' => ['Avancement pondéré à 42 %.', 'Trois dossiers en retard.'],
            'actions' => [
                ['titre' => 'Relancer les dossiers en retard', 'detail' => 'Commencer par le plus ancien.'],
                ['titre' => 'Soulager la surcharge d\'avril', 'detail' => 'Réaffecter un dossier.'],
                ['titre' => 'Préparer les échéances', 'detail' => 'Vérifier les pièces.'],
            ],
        ];
    }

    // ── Réglages : chiffrement, masquage, autorisations ──────────────────

    public function test_la_cle_est_chiffree_en_base_et_jamais_reaffichee(): void
    {
        $admin = $this->utilisateur(Role::Admin);

        $this->actingAs($admin)->put('/admin/reglages/ia', [
            'active' => '1', 'cle_api' => self::CLE, 'modele' => 'claude-haiku-5-5', 'noms_dossiers' => '0',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $brut = Reglage::query()->find(ReglagesIa::CLE)->getRawOriginal('valeur');
        $this->assertStringNotContainsString(self::CLE, (string) $brut);
        $this->assertSame(self::CLE, Crypt::decryptString(Reglage::query()->find(ReglagesIa::CLE)->valeur));

        $ia = app(ReglagesIa::class);
        $this->assertTrue($ia->utilisable());
        $this->assertSame('claude-haiku-5-5', $ia->modele());
        $this->assertFalse($ia->envoyerNomsDossiers());

        $page = $this->actingAs($admin)->get('/admin/reglages')->assertOk()
            ->assertSee('Intelligence artificielle (Claude)')
            ->assertSee('WXYZ')
            ->assertSee('Ce qui part vers l\'IA', false);
        $this->assertStringNotContainsString(self::CLE, $page->getContent());
        $this->assertStringNotContainsString('cle-de-test', $page->getContent());

        // Le journal trace l'activation et la clé, sans la clé.
        $this->assertTrue(AuditLog::query()->where('action', 'ia_activation')->exists());
        $this->assertTrue(AuditLog::query()->where('action', 'ia_cle')->exists());
        $this->assertStringNotContainsString('cle-de-test', AuditLog::query()->get()->toJson());
    }

    public function test_champ_vide_garde_la_cle_et_suppression(): void
    {
        $admin = $this->utilisateur(Role::Admin);
        $this->activerIa();

        $this->actingAs($admin)->put('/admin/reglages/ia', [
            'active' => '1', 'cle_api' => '', 'modele' => 'claude-opus-5-5', 'noms_dossiers' => '1',
        ])->assertSessionHasNoErrors();
        $ia = app(ReglagesIa::class);
        $this->assertSame(self::CLE, $ia->cle());
        $this->assertSame('claude-opus-5-5', $ia->modele());
        $this->assertTrue($ia->envoyerNomsDossiers());

        $this->actingAs($admin)->delete('/admin/reglages/ia/cle')->assertRedirect();
        $this->assertNull($ia->cle());
        $this->assertFalse($ia->active());
        $this->assertFalse($ia->utilisable());
    }

    public function test_activer_sans_cle_est_refuse(): void
    {
        $this->actingAs($this->utilisateur(Role::Admin))->put('/admin/reglages/ia', [
            'active' => '1', 'cle_api' => '', 'modele' => 'claude-sonnet-5-5',
        ])->assertSessionHasErrors('cle_api');
        $this->assertFalse(app(ReglagesIa::class)->active());
    }

    public function test_seul_l_admin_regle_l_ia(): void
    {
        foreach ([Role::Collaborateur, Role::Chef, Role::Associe] as $role) {
            $u = $this->utilisateur($role);
            $this->actingAs($u)->put('/admin/reglages/ia', ['active' => '1', 'cle_api' => self::CLE, 'modele' => 'claude-sonnet-5-5'])->assertForbidden();
            $this->actingAs($u)->post('/admin/reglages/ia/tester')->assertForbidden();
            $this->actingAs($u)->delete('/admin/reglages/ia/cle')->assertForbidden();
        }
        $this->assertFalse(app(ReglagesIa::class)->aUneCle());
    }

    public function test_tester_la_connexion(): void
    {
        $admin = $this->utilisateur(Role::Admin);
        $this->activerIa();

        Http::fake(['api.anthropic.com/v1/models/*' => Http::response(['id' => 'claude-sonnet-5-5', 'display_name' => 'Claude Sonnet 5.5'])]);
        $this->actingAs($admin)->post('/admin/reglages/ia/tester')->assertSessionHas('succes');
        Http::assertSent(fn (Request $r) => $r->hasHeader('x-api-key', self::CLE)
            && $r->hasHeader('anthropic-version', '2026-10-21')
            && str_ends_with($r->url(), '/v1/models/claude-sonnet-5-5'));
    }

    public function test_cle_refusee_message_clair(): void
    {
        $admin = $this->utilisateur(Role::Admin);
        $this->activerIa();

        Http::fake(['api.anthropic.com/*' => Http::response(['type' => 'error', 'error' => ['type' => 'authentication_error', 'message' => 'invalid x-api-key']], 401)]);
        $r = $this->actingAs($admin)->post('/admin/reglages/ia/tester');
        $r->assertSessionHas('erreur', fn ($m) => str_contains($m, 'Clé API refusée'));
        $this->assertStringNotContainsString('cle-de-test', AuditLog::query()->get()->toJson());
    }

    // ── Suggestions : repli sur les règles, personnes compatibles seulement ──

    /** Dossier tenu par $actuel, deux candidats compatibles (le 1er peu chargé) et un associé incompatible. */
    private function scenarioReaffectation(): array
    {
        $actuel = $this->utilisateur(Role::Collaborateur, ['nom' => 'Actuel']);
        $dossier = $this->dossierPour($actuel, ['client' => 'Société Secrète SARL', 'code' => '41207']);
        $peuCharge = $this->utilisateur(Role::Collaborateur, ['prenom' => 'Paul', 'nom' => 'Dupont', 'code' => 'AAA']);
        $charge = $this->utilisateur(Role::Chef, ['prenom' => 'Léa', 'nom' => 'Bernardin', 'code' => 'BBB']);
        $incompatible = $this->utilisateur(Role::Associe, ['nom' => 'Associé', 'code' => 'ZZZ']);
        // Charge de « BBB » sur la période : il passe derrière « AAA » selon les règles.
        $autre = $this->dossierPour($charge, [], RoleDossier::Collaborateur);
        $autre->ventilations()->create(['user_id' => $charge->id, 'mois' => app(Reglages::class)->moisVentilation()[0], 'heures' => 60]);

        return compact('dossier', 'peuCharge', 'charge', 'incompatible');
    }

    /** Demandé par l'admin : il n'est jamais candidat lui-même. */
    private function suggestions(User $demandeur, $dossier): array
    {
        return $this->actingAs($demandeur)->getJson("/dossiers/{$dossier->id}/suggestions?role=collaborateur")->assertOk()->json();
    }

    public function test_sans_ia_les_regles_seules_et_aucun_appel(): void
    {
        $s = $this->scenarioReaffectation();
        Http::fake();

        $r = $this->suggestions($this->utilisateur(Role::Admin), $s['dossier']);
        $this->assertSame('regles', $r['fournisseur']);
        $this->assertSame(['AAA', 'BBB'], array_map(fn ($x) => User::find($x['user_id'])->code, $r['suggestions']));
        Http::assertNothingSent();
    }

    public function test_claude_classe_et_explique_sans_ajouter_personne(): void
    {
        $s = $this->scenarioReaffectation();
        $this->activerIa();
        Http::fake([self::URL => $this->reponseClaude(['classement' => [
            ['ref' => 'ZZZ', 'explication' => 'Personne incompatible qui ne doit jamais apparaître.'],
            ['ref' => 'BBB', 'explication' => 'Chef de mission, connaît ce type de dossier.'],
            ['ref' => 'AAA', 'explication' => 'Le moins chargé sur la période.'],
        ]])]);

        $r = $this->suggestions($this->utilisateur(Role::Admin), $s['dossier']);
        $this->assertSame('claude', $r['fournisseur']);
        $codes = array_map(fn ($x) => User::find($x['user_id'])->code, $r['suggestions']);
        $this->assertSame(['BBB', 'AAA'], $codes);
        $this->assertNotContains('ZZZ', $codes);
        $this->assertSame('Chef de mission, connaît ce type de dossier.', $r['suggestions'][0]['explication']);

        // Pseudonymisation : codes seulement, ni nom de société ni nom de personne.
        Http::assertSent(function (Request $req) {
            $corps = self::corps($req);

            return str_contains($corps, '41207') && str_contains($corps, 'AAA')
                && ! str_contains($corps, 'Société Secrète') && ! str_contains($corps, 'Dupont')
                && ! str_contains($corps, 'Bernardin') && ! str_contains($corps, 'Léa') && ! str_contains($corps, 'ZZZ')
                && $req['model'] === 'claude-sonnet-5-5'
                && $req['output_config']['format']['type'] === 'json_schema'
                && ! array_key_exists('temperature', $req->data());
        });

        $log = AuditLog::query()->where('action', 'ia_appel')->latest('id')->first();
        $this->assertSame('suggestions', $log->meta['usage']);
        $this->assertSame('claude-sonnet-5-5', $log->meta['modele']);
        $this->assertSame(1200, $log->meta['jetons_entree']);
        $this->assertSame(300, $log->meta['jetons_sortie']);
    }

    public function test_repli_sur_les_regles_si_erreur_ou_delai(): void
    {
        $s = $this->scenarioReaffectation();
        $this->activerIa();
        $chef = $this->utilisateur(Role::Admin);

        foreach ([Http::response(['type' => 'error'], 500), Http::response(['type' => 'error'], 429), Http::failedConnection()] as $reponse) {
            Http::fake([self::URL => $reponse]);
            $r = $this->suggestions($chef, $s['dossier']);
            $this->assertSame('regles', $r['fournisseur']);
            $this->assertSame(['AAA', 'BBB'], array_map(fn ($x) => User::find($x['user_id'])->code, $r['suggestions']));
        }
        $this->assertSame(3, AuditLog::query()->where('action', 'ia_appel')->where('meta->resultat', '!=', 'ok')->count());
    }

    // ── Synthèse de campagne et question libre ───────────────────────────

    public function test_synthese_a_la_demande_en_cache_et_pseudonymisee(): void
    {
        $collab = $this->utilisateur(Role::Collaborateur, ['prenom' => 'Paul', 'nom' => 'Dupont', 'code' => 'AAA']);
        $this->dossierPour($collab, [
            'client' => 'Société Secrète SARL', 'code' => '41207',
            'statut' => StatutDossier::EnCours, 'echeance' => today()->subDays(5), 'date_fin' => today()->subDays(5),
        ]);
        $this->activerIa();
        $associe = $this->utilisateur(Role::Associe);

        // L'affichage du tableau de bord n'appelle jamais l'IA.
        Http::fake([self::URL => $this->reponseClaude($this->syntheseFactice())]);
        $this->actingAs($associe)->get('/tableau-de-bord')->assertOk()
            ->assertSee('Assistant IA')->assertSee('Générer la synthèse')->assertSee('Les chiffres font foi dans MG Planner');
        Http::assertNothingSent();

        $this->actingAs($associe)->post('/ia/synthese')->assertRedirect()->assertSessionHas('succes');
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $req) => str_contains(self::corps($req), '41207')
            && str_contains(self::corps($req), 'AAA')
            && ! str_contains(self::corps($req), 'Société Secrète')
            && ! str_contains(self::corps($req), 'Dupont'));

        $this->assertNotNull(Cache::get(AssistantCampagne::CACHE_SYNTHESE));
        $this->actingAs($associe)->get('/tableau-de-bord')
            ->assertSee('Avancement pondéré à 42 %.')
            ->assertSee('Relancer les dossiers en retard')
            ->assertSee('Générée le')
            ->assertSee('Régénérer la synthèse');
        Http::assertSentCount(1);

        // La prochaine analyse de planification efface la synthèse.
        $this->artisan('planification:analyser')->assertSuccessful();
        $this->assertNull(Cache::get(AssistantCampagne::CACHE_SYNTHESE));
    }

    public function test_option_noms_des_dossiers_envoie_le_nom_de_la_societe(): void
    {
        $collab = $this->utilisateur(Role::Collaborateur, ['prenom' => 'Paul', 'nom' => 'Dupont']);
        $this->dossierPour($collab, ['client' => 'Société Secrète SARL', 'code' => '41207', 'echeance' => today()->subDay(), 'statut' => StatutDossier::EnCours]);
        $this->activerIa(nomsDossiers: true);

        Http::fake([self::URL => $this->reponseClaude($this->syntheseFactice())]);
        $this->actingAs($this->utilisateur(Role::Chef))->post('/ia/synthese')->assertSessionHas('succes');
        Http::assertSent(fn (Request $req) => str_contains(self::corps($req), 'Société Secrète SARL')
            && ! str_contains(self::corps($req), 'Dupont'));
    }

    public function test_question_libre(): void
    {
        $this->activerIa();
        Http::fake([self::URL => $this->reponseClaude("- Traitez d'abord **41207**.\n- <script>alert(1)</script>Puis le reste.")]);
        $chef = $this->utilisateur(Role::Chef);

        $this->actingAs($chef)->post('/ia/question', ['question' => 'Quels dossiers traiter en priorité ?'])
            ->assertRedirect()->assertSessionHas('ia_reponse');
        $page = $this->actingAs($chef)->withSession([
            'ia_question' => 'Quels dossiers traiter en priorité ?',
            'ia_reponse' => "- Traitez d'abord **41207**.\n- <script>alert(1)</script>Puis le reste.",
        ])->get('/tableau-de-bord');
        $page->assertSee('<strong>41207</strong>', false)->assertDontSee('<script>alert(1)</script>', false);

        Http::assertSent(fn (Request $req) => str_contains(self::corps($req), 'Quels dossiers traiter en priorité ?')
            && ! isset($req['output_config']['format']));
    }

    public function test_erreurs_de_l_api_messages_clairs(): void
    {
        $this->activerIa();
        $associe = $this->utilisateur(Role::Associe);

        Http::fake([self::URL => Http::response(['type' => 'error'], 429)]);
        $this->actingAs($associe)->post('/ia/synthese')->assertSessionHas('erreur', fn ($m) => str_contains($m, 'Réessayez dans une minute'));

        Http::fake([self::URL => Http::failedConnection()]);
        $this->actingAs($associe)->post('/ia/question', ['question' => 'Où en est la campagne ?'])
            ->assertSessionHas('erreur', fn ($m) => str_contains($m, 'trop de temps'));
    }

    public function test_assistant_reserve_a_l_encadrement(): void
    {
        $this->activerIa();
        Http::fake();
        $collab = $this->utilisateur(Role::Collaborateur);

        $this->actingAs($collab)->get('/tableau-de-bord')->assertOk()->assertDontSee('Assistant IA');
        $this->actingAs($collab)->post('/ia/synthese')->assertForbidden();
        $this->actingAs($collab)->post('/ia/question', ['question' => 'Qui est surchargé ?'])->assertForbidden();
        Http::assertNothingSent();

        foreach ([Role::Chef, Role::Associe, Role::Admin] as $role) {
            $this->actingAs($this->utilisateur($role))->get('/tableau-de-bord')->assertSee('Assistant IA');
        }
    }

    public function test_ia_desactivee_aucun_bloc_ni_appel(): void
    {
        Http::fake();
        $this->actingAs($this->utilisateur(Role::Associe))->get('/tableau-de-bord')->assertDontSee('Assistant IA');
        $this->actingAs($this->utilisateur(Role::Admin))->get('/tableau-de-bord')->assertSee('Couche IA (Claude) non activée');
        $this->actingAs($this->utilisateur(Role::Associe))->post('/ia/synthese')->assertSessionHas('erreur');
        Http::assertNothingSent();
    }
}
