<?php

namespace App\Enums;

/**
 * Statut unique d'un dossier : libellé, couleur, ordre et transitions autorisées.
 *
 * Remplace les deux jeux de statuts de l'ancienne application
 * (update_statut.php et actions.php) : voir depuisAncien().
 */
enum StatutDossier: string
{
    case NonTraite = 'non_traite';
    case EnCours = 'en_cours';
    case RevueEnCours = 'revue_en_cours';
    case RevueAssocie = 'revue_associe';
    case LiasseEnvoyee = 'liasse_envoyee';
    case EnRetard = 'en_retard';

    public function libelle(): string
    {
        return match ($this) {
            self::NonTraite => 'Non traité',
            self::EnCours => 'En cours',
            self::RevueEnCours => 'Revue en cours',
            self::RevueAssocie => 'Revue associé',
            self::LiasseEnvoyee => 'Liasse envoyée',
            self::EnRetard => 'En retard',
        };
    }

    /** Clé de couleur utilisée par les badges (.badge-statut--{couleur}). */
    public function couleur(): string
    {
        return match ($this) {
            self::NonTraite => 'gris',
            self::EnCours => 'indigo',
            self::RevueEnCours => 'bleu',
            self::RevueAssocie => 'violet',
            self::LiasseEnvoyee => 'vert',
            self::EnRetard => 'rouge',
        };
    }

    /** Couleur hexadécimale (graphiques, Gantt, calendrier). */
    public function hex(): string
    {
        return match ($this) {
            self::NonTraite => '#8a90a8',
            self::EnCours => '#5868ba',
            self::RevueEnCours => '#2f80c0',
            self::RevueAssocie => '#7a4fb8',
            self::LiasseEnvoyee => '#2e8b57',
            self::EnRetard => '#c8372d',
        };
    }

    public function icone(): string
    {
        return match ($this) {
            self::NonTraite => 'bi-circle',
            self::EnCours => 'bi-play-circle',
            self::RevueEnCours => 'bi-search',
            self::RevueAssocie => 'bi-person-check',
            self::LiasseEnvoyee => 'bi-send-check',
            self::EnRetard => 'bi-exclamation-octagon',
        };
    }

    public function ordre(): int
    {
        return match ($this) {
            self::NonTraite => 1,
            self::EnCours => 2,
            self::RevueEnCours => 3,
            self::RevueAssocie => 4,
            self::LiasseEnvoyee => 5,
            self::EnRetard => 6,
        };
    }

    /**
     * Part d'avancement estimée du dossier (0 à 1) selon son statut.
     * « En retard » est traité comme un dossier en cours.
     */
    public function avancement(): float
    {
        return match ($this) {
            self::NonTraite => 0.0,
            self::EnCours, self::EnRetard => 0.35,
            self::RevueEnCours => 0.65,
            self::RevueAssocie => 0.85,
            self::LiasseEnvoyee => 1.0,
        };
    }

    public function estTermine(): bool
    {
        return $this === self::LiasseEnvoyee;
    }

    /** Statut « peu avancé » au sens de la détection de risques. */
    public function estPeuAvance(): bool
    {
        return in_array($this, [self::NonTraite, self::EnCours, self::EnRetard], true);
    }

    /**
     * Transitions autorisées depuis ce statut.
     * Règle : on avance d'une étape à la fois, on peut revenir en arrière
     * d'une étape, et un dossier non terminé peut être déclaré en retard.
     *
     * @return list<self>
     */
    public function transitionsAutorisees(): array
    {
        return match ($this) {
            self::NonTraite => [self::EnCours, self::EnRetard],
            self::EnCours => [self::NonTraite, self::RevueEnCours, self::EnRetard],
            self::RevueEnCours => [self::EnCours, self::RevueAssocie, self::EnRetard],
            self::RevueAssocie => [self::RevueEnCours, self::LiasseEnvoyee, self::EnRetard],
            self::LiasseEnvoyee => [self::RevueAssocie],
            self::EnRetard => [self::EnCours, self::RevueEnCours, self::RevueAssocie],
        };
    }

    public function peutPasserA(self $cible): bool
    {
        return in_array($cible, $this->transitionsAutorisees(), true);
    }

    /**
     * Transitions réservées à l'encadrement (chef, associé, admin) :
     * valider la revue associé, envoyer la liasse, rouvrir une liasse envoyée.
     */
    public static function transitionReserveeEncadrement(self $de, self $vers): bool
    {
        return $vers === self::RevueAssocie && $de === self::RevueEnCours
            || $vers === self::LiasseEnvoyee
            || $de === self::LiasseEnvoyee;
    }

    /**
     * Correspondance avec les statuts de l'ancienne application :
     *  - update_statut.php : non_traite, en_cours_traitement, revu_en_cours,
     *    revu_associe, liasse_envoyee, declarer_en_retard ;
     *  - actions.php (anciens statuts incohérents) : « en cours », « validé »,
     *    « en retard » (avec ou sans accent, toutes casses).
     */
    public static function depuisAncien(?string $ancien): self
    {
        $v = trim((string) $ancien);
        // L'ancienne app écrivait « validé » en Latin-1 (actions.php) : on convertit avant de comparer.
        if (! mb_check_encoding($v, 'UTF-8')) {
            $v = mb_convert_encoding($v, 'UTF-8', 'Windows-1252');
        }
        $v = mb_strtolower($v);
        $v = strtr($v, ['é' => 'e', 'è' => 'e', 'ê' => 'e', ' ' => '_', '-' => '_']);

        return match ($v) {
            'non_traite', '', 'a_faire', 'nouveau' => self::NonTraite,
            'en_cours_traitement', 'en_cours', 'encours' => self::EnCours,
            'revu_en_cours', 'revue_en_cours' => self::RevueEnCours,
            'revu_associe', 'revue_associe' => self::RevueAssocie,
            'liasse_envoyee', 'valide', 'validee', 'termine' => self::LiasseEnvoyee,
            'declarer_en_retard', 'en_retard', 'retard' => self::EnRetard,
            default => self::tryFrom($v) ?? self::NonTraite,
        };
    }

    /** @return list<self> Statuts triés par ordre d'affichage. */
    public static function ordonnes(): array
    {
        $cases = self::cases();
        usort($cases, fn (self $a, self $b) => $a->ordre() <=> $b->ordre());

        return $cases;
    }

    /** @return array<string,string> */
    public static function options(): array
    {
        $out = [];
        foreach (self::ordonnes() as $c) {
            $out[$c->value] = $c->libelle();
        }

        return $out;
    }
}
