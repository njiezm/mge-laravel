<?php

namespace App\Enums;

/**
 * Étapes du workflow fiscal d'un dossier (reprises de mge-laravel).
 */
enum EtapeWorkflow: string
{
    case Reception = 'reception';
    case Revision = 'revision';
    case ValidationAssocie = 'validation_associe';
    case Envoi = 'envoi';
    case Depot = 'depot';

    public function libelle(): string
    {
        return match ($this) {
            self::Reception => 'Réception des pièces',
            self::Revision => 'Révision',
            self::ValidationAssocie => 'Validation associé',
            self::Envoi => 'Envoi',
            self::Depot => 'Dépôt',
        };
    }

    public function rang(): int
    {
        return array_search($this, self::cases(), true);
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
