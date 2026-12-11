<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\MgExpertiseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MgExpertiseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_s_arrete_proprement_sans_fichier_prive(): void
    {
        Storage::fake('local');
        $this->seed(MgExpertiseSeeder::class);
        $this->assertSame(0, User::query()->count());
    }

    public function test_cree_les_comptes_avec_mots_de_passe_provisoires(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put(config('mgp.fichier_mg_expertise'), json_encode([
            'cabinet_nom' => 'Cabinet Test',
            'reglages' => ['saison_debut_mm_jj' => '01-10', 'saison_fin_mm_jj' => '05-15'],
            'comptes' => [
                ['code' => 'ass01', 'nom' => 'Associée', 'prenom' => 'Test', 'email' => 'Associe@Exemple.test', 'role' => 'associe'],
                ['code' => 'COL01', 'nom' => 'Collab', 'email' => 'collab@exemple.test', 'role' => 'Collaborateur'],
                ['code' => 'CDM01', 'nom' => 'Chef', 'email' => 'chef@exemple.test', 'role' => 'Chef de mission', 'mot_de_passe' => 'NE-PAS-REPRENDRE'],
            ],
        ]));

        $this->seed(MgExpertiseSeeder::class);

        $this->assertSame(3, User::query()->count());
        $chef = User::query()->where('code', 'CDM01')->firstOrFail();
        $this->assertSame(Role::Chef, $chef->role);
        $this->assertTrue($chef->doit_changer_mdp);
        $this->assertFalse(Hash::check('NE-PAS-REPRENDRE', $chef->password), 'le mot de passe du fichier est ignoré');
        $this->assertSame('associe@exemple.test', User::query()->where('code', 'ASS01')->value('email'));

        $liste = Storage::disk('local')->get(config('mgp.fichier_mots_de_passe'));
        $this->assertStringContainsString('CDM01', $liste);
        $this->assertStringNotContainsString('NE-PAS-REPRENDRE', $liste);

        // Relancer ne réinitialise pas les mots de passe existants.
        $hash = $chef->password;
        $this->seed(MgExpertiseSeeder::class);
        $this->assertSame($hash, $chef->fresh()->password);
    }
}
