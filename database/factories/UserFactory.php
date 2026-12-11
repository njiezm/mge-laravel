<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Comptes fictifs pour les tests.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /** Mot de passe commun des comptes de test (conforme à la politique). */
    public const MOT_DE_PASSE = 'Test-Planner-2026!';

    protected static ?string $hash = null;

    public function definition(): array
    {
        return [
            'nom' => fake()->lastName(),
            'prenom' => fake()->firstName(),
            'code' => mb_strtoupper(Str::random(3)).fake()->unique()->numberBetween(100, 99999),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$hash ??= Hash::make(self::MOT_DE_PASSE),
            'role' => Role::Collaborateur,
            'actif' => true,
            'doit_changer_mdp' => false,
            'temps_travail' => 100,
            'visite_vue_at' => now(),
            'nouveautes_vues_version' => config('mgp.version'),
            'remember_token' => Str::random(10),
        ];
    }

    public function role(Role $role): static
    {
        return $this->state(fn () => ['role' => $role]);
    }

    public function premiereConnexion(): static
    {
        return $this->state(fn () => ['doit_changer_mdp' => true, 'visite_vue_at' => null, 'nouveautes_vues_version' => null]);
    }
}
