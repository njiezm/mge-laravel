<?php

namespace App\Planification;

use App\Enums\NiveauAlerte;
use App\Enums\RoleDossier;
use App\Enums\TypeAlerte;
use App\Ia\AssistantCampagne;
use App\Models\Alerte;
use App\Models\Dossier;
use Illuminate\Support\Carbon;

/**
 * Orchestration de la planification par règles : transforme les risques
 * détectés et les surcharges en alertes internes (sans doublon), et ferme
 * les alertes automatiques devenues sans objet.
 */
class MoteurPlanification
{
    public function __construct(
        private readonly DetecteurRisques $detecteur,
        private readonly AnalyseCharge $charge,
    ) {}

    /** @return array{creees:int,fermees:int} */
    public function analyser(?Carbon $aujourdhui = null): array
    {
        $creees = 0;
        $clesActives = [];

        $dossiers = Dossier::query()->actifs()->with('affectations')->get();
        foreach ($dossiers as $dossier) {
            $responsable = $dossier->affectationPour(RoleDossier::Collaborateur)?->user_id
                ?? $dossier->affectations->first()?->user_id;
            foreach ($this->detecteur->analyser($dossier, $aujourdhui) as $risque) {
                $cle = "auto:{$risque->type->value}:dossier:{$dossier->id}";
                $clesActives[] = $cle;
                $creees += $this->ouvrir($cle, $risque, $dossier->id, $responsable);
            }
        }

        foreach ($this->charge->surcharges() as $s) {
            $cle = sprintf('auto:surcharge:user:%d:%s', $s['user']->id, $s['mois']->format('Y-m'));
            $clesActives[] = $cle;
            $depassement = $s['charge'] - $s['capacite'];
            $risque = new Risque(
                TypeAlerte::Surcharge,
                $depassement > $s['capacite'] * 0.2 ? NiveauAlerte::Critique : NiveauAlerte::Attention,
                'Surcharge de '.$s['user']->nom_complet,
                sprintf('%s : %s h prévues pour une capacité de %s h en %s.',
                    $s['user']->nom_complet, number_format($s['charge'], 1, ',', ' '), number_format($s['capacite'], 1, ',', ' '),
                    $s['mois']->locale('fr')->translatedFormat('F Y')),
            );
            $creees += $this->ouvrir($cle, $risque, null, $s['user']->id);
        }

        // Fermeture des alertes automatiques qui ne se vérifient plus.
        $fermees = Alerte::query()->ouvertes()
            ->where('cle', 'like', 'auto:%')
            ->whereNotIn('cle', $clesActives ?: ['-'])
            ->update(['ouverte' => false, 'levee_le' => now()]);

        // La synthèse IA de la campagne repose sur ces alertes : elle est à régénérer.
        AssistantCampagne::oublierSynthese();

        return ['creees' => $creees, 'fermees' => $fermees];
    }

    private function ouvrir(string $cle, Risque $risque, ?int $dossierId, ?int $userId): int
    {
        $existante = Alerte::query()->ouvertes()->where('cle', $cle)->first();
        if ($existante) {
            // Mise à jour du message et du niveau si la situation a évolué.
            $existante->update(['niveau' => $risque->niveau, 'message' => $risque->message]);

            return 0;
        }
        // Une alerte levée manuellement aujourd'hui n'est pas recréée avant demain.
        $leveeRecente = Alerte::query()->where('cle', $cle)->where('ouverte', false)
            ->whereNotNull('levee_par')->where('levee_le', '>=', today())->exists();
        if ($leveeRecente) {
            return 0;
        }

        Alerte::query()->create([
            'dossier_id' => $dossierId,
            'user_id' => $userId,
            'type' => $risque->type,
            'niveau' => $risque->niveau,
            'titre' => $risque->titre,
            'message' => $risque->message,
            'cle' => $cle,
            'ouverte' => true,
        ]);

        return 1;
    }
}
