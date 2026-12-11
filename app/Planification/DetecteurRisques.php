<?php

namespace App\Planification;

use App\Enums\NiveauAlerte;
use App\Enums\StatutDossier;
use App\Enums\TypeAlerte;
use App\Models\Dossier;
use App\Support\Reglages;
use Illuminate\Support\Carbon;

/**
 * Détection par règles des retards et des risques de dépassement d'un dossier.
 *
 * Règles :
 *  1. Retard : échéance (ou date de fin) dépassée et liasse non envoyée.
 *  2. Dépassement : heures réalisées > heures prévues.
 *  3. Risque de dépassement : réalisé ≥ seuil (90 % par défaut) du prévu
 *     alors que le statut indique un avancement nettement inférieur.
 *  4. Échéance proche : échéance dans N jours (7 par défaut) et statut peu avancé ;
 *     critique à 2 jours ou moins.
 */
class DetecteurRisques
{
    public function __construct(private readonly Reglages $reglages) {}

    /** @return list<Risque> */
    public function analyser(Dossier $dossier, ?Carbon $aujourdhui = null): array
    {
        $aujourdhui = ($aujourdhui ?? today())->copy()->startOfDay();
        $statut = $dossier->statut;
        if ($statut === StatutDossier::LiasseEnvoyee) {
            return [];
        }

        $risques = [];
        $limite = $dossier->echeance ?? $dossier->date_fin;

        // 1. Retard
        if ($limite !== null && $limite->lt($aujourdhui)) {
            $jours = (int) $limite->diffInDays($aujourdhui);
            $risques[] = new Risque(
                TypeAlerte::Retard,
                $jours > 7 ? NiveauAlerte::Critique : NiveauAlerte::Attention,
                'Dossier en retard',
                sprintf('%s : échéance du %s dépassée de %d jour%s (statut « %s »).',
                    $dossier->code, $limite->format('d/m/Y'), $jours, $jours > 1 ? 's' : '', $statut->libelle()),
            );
        } elseif ($statut === StatutDossier::EnRetard) {
            $risques[] = new Risque(TypeAlerte::Retard, NiveauAlerte::Attention, 'Dossier déclaré en retard',
                sprintf('%s a été déclaré en retard.', $dossier->code));
        }

        // 2 et 3. Heures
        $prevues = (float) $dossier->heures_prevues;
        $realisees = (float) $dossier->heures_realisees;
        if ($prevues > 0) {
            $ratio = $realisees / $prevues;
            if ($ratio > 1.0) {
                $risques[] = new Risque(
                    TypeAlerte::Depassement,
                    $ratio >= 1.2 ? NiveauAlerte::Critique : NiveauAlerte::Attention,
                    'Heures prévues dépassées',
                    sprintf('%s : %s h réalisées pour %s h prévues (%d %%).',
                        $dossier->code, self::h($realisees), self::h($prevues), (int) round($ratio * 100)),
                );
            } elseif ($ratio >= (float) $this->reglages->get('seuil_risque_depassement') && $statut->avancement() < 0.85) {
                $risques[] = new Risque(
                    TypeAlerte::RisqueDepassement,
                    NiveauAlerte::Attention,
                    'Risque de dépassement',
                    sprintf('%s : %d %% des heures consommées pour un avancement estimé à %d %%.',
                        $dossier->code, (int) round($ratio * 100), (int) round($statut->avancement() * 100)),
                );
            }
        }

        // 4. Échéance proche avec statut peu avancé
        if ($dossier->echeance !== null && $dossier->echeance->gte($aujourdhui) && $statut->estPeuAvance()) {
            $jours = (int) $aujourdhui->diffInDays($dossier->echeance);
            if ($jours <= (int) $this->reglages->get('seuil_echeance_jours')) {
                $risques[] = new Risque(
                    TypeAlerte::EcheanceProche,
                    $jours <= 2 ? NiveauAlerte::Critique : NiveauAlerte::Attention,
                    'Échéance proche',
                    sprintf('%s : échéance %s et statut « %s ».',
                        $dossier->code, $jours === 0 ? 'aujourd\'hui' : "dans {$jours} jour".($jours > 1 ? 's' : ''), $statut->libelle()),
                );
            }
        }

        return $risques;
    }

    private static function h(float $v): string
    {
        return rtrim(rtrim(number_format($v, 1, ',', ' '), '0'), ',');
    }
}
