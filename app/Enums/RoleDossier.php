<?php

namespace App\Enums;

/**
 * Rôle d'un utilisateur sur un dossier donné (affectation).
 */
enum RoleDossier: string
{
    case Collaborateur = 'collaborateur';
    case Chef = 'chef';
    case Associe = 'associe';

    public function libelle(): string
    {
        return match ($this) {
            self::Collaborateur => 'Collaborateur',
            self::Chef => 'Chef de mission',
            self::Associe => 'Associé',
        };
    }

    public function libelleCourt(): string
    {
        return match ($this) {
            self::Collaborateur => 'Collab.',
            self::Chef => 'CDM',
            self::Associe => 'Associé',
        };
    }

    /** Rôles applicatifs autorisés à tenir ce rôle sur un dossier. */
    public function rolesCompatibles(): array
    {
        return match ($this) {
            self::Collaborateur => [Role::Collaborateur, Role::Chef],
            self::Chef => [Role::Chef, Role::Associe],
            self::Associe => [Role::Associe],
        };
    }

    public function ordre(): int
    {
        return match ($this) {
            self::Collaborateur => 1,
            self::Chef => 2,
            self::Associe => 3,
        };
    }
}
