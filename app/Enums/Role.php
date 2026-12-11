<?php

namespace App\Enums;

/**
 * Rôle applicatif d'un utilisateur du cabinet.
 */
enum Role: string
{
    case Collaborateur = 'collaborateur';
    case Chef = 'chef';
    case Associe = 'associe';
    case Admin = 'admin';

    public function libelle(): string
    {
        return match ($this) {
            self::Collaborateur => 'Collaborateur',
            self::Chef => 'Chef de mission',
            self::Associe => 'Associé',
            self::Admin => 'Administrateur',
        };
    }

    /** Chef, associé et admin voient l'ensemble du cabinet (échéances, répartition). */
    public function estEncadrement(): bool
    {
        return in_array($this, [self::Chef, self::Associe, self::Admin], true);
    }

    /** Rôle sur un dossier correspondant au rôle applicatif (null pour l'admin). */
    public function roleDossier(): ?RoleDossier
    {
        return match ($this) {
            self::Collaborateur => RoleDossier::Collaborateur,
            self::Chef => RoleDossier::Chef,
            self::Associe => RoleDossier::Associe,
            self::Admin => null,
        };
    }

    /**
     * Normalise un libellé libre (import, ancienne base) vers un rôle.
     */
    public static function depuisLibelle(?string $valeur): self
    {
        $v = mb_strtolower(trim((string) $valeur));
        $v = strtr($v, ['é' => 'e', 'è' => 'e']);

        return match (true) {
            $v === 'admin' || $v === 'administrateur' => self::Admin,
            str_contains($v, 'associ') => self::Associe,
            str_contains($v, 'chef') || $v === 'cdm' => self::Chef,
            default => self::Collaborateur,
        };
    }

    /** @return array<string,string> */
    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $c) {
            $out[$c->value] = $c->libelle();
        }

        return $out;
    }
}
