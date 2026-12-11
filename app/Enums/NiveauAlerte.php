<?php

namespace App\Enums;

enum NiveauAlerte: string
{
    case Info = 'info';
    case Attention = 'attention';
    case Critique = 'critique';

    public function libelle(): string
    {
        return match ($this) {
            self::Info => 'Information',
            self::Attention => 'Attention',
            self::Critique => 'Critique',
        };
    }

    public function couleur(): string
    {
        return match ($this) {
            self::Info => 'bleu',
            self::Attention => 'orange',
            self::Critique => 'rouge',
        };
    }

    public function icone(): string
    {
        return match ($this) {
            self::Info => 'bi-info-circle',
            self::Attention => 'bi-exclamation-triangle',
            self::Critique => 'bi-exclamation-octagon',
        };
    }

    public function poids(): int
    {
        return match ($this) {
            self::Info => 1,
            self::Attention => 2,
            self::Critique => 3,
        };
    }
}
