<?php

namespace App\Enums;

/**
 * Origine d'une alerte interne.
 */
enum TypeAlerte: string
{
    case Retard = 'retard';
    case RisqueDepassement = 'risque_depassement';
    case Depassement = 'depassement';
    case EcheanceProche = 'echeance_proche';
    case Surcharge = 'surcharge';
    case Manuelle = 'manuelle';

    public function libelle(): string
    {
        return match ($this) {
            self::Retard => 'Retard',
            self::RisqueDepassement => 'Risque de dépassement',
            self::Depassement => 'Dépassement d\'heures',
            self::EcheanceProche => 'Échéance proche',
            self::Surcharge => 'Surcharge',
            self::Manuelle => 'Alerte manuelle',
        };
    }
}
