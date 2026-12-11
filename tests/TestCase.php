<?php

namespace Tests;

use App\Enums\Role;
use App\Enums\RoleDossier;
use App\Models\Affectation;
use App\Models\Dossier;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function utilisateur(Role $role = Role::Collaborateur, array $attributs = []): User
    {
        return User::factory()->role($role)->create($attributs);
    }

    /** Dossier affecté à $user sous le rôle donné. */
    protected function dossierPour(User $user, array $attributs = [], RoleDossier $role = RoleDossier::Collaborateur): Dossier
    {
        $dossier = Dossier::factory()->create($attributs);
        Affectation::query()->create([
            'dossier_id' => $dossier->id, 'user_id' => $user->id,
            'role_dossier' => $role, 'heures_prevues' => $dossier->heures_prevues,
        ]);

        return $dossier;
    }
}
