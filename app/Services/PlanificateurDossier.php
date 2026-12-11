<?php

namespace App\Services;

use App\Enums\RoleDossier;
use App\Models\Dossier;
use App\Models\Ventilation;
use App\Planification\CalendrierOuvre;
use App\Support\Reglages;
use Illuminate\Support\Carbon;

/**
 * Calcul des dates et de la répartition des heures d'un dossier
 * (reprise réécrite de computeImportPlanning / computeRoleShares de mge-laravel).
 */
class PlanificateurDossier
{
    /** @var array<int,Carbon> disponibilité de chaque intervenant (jour ouvré suivant sa dernière fin) */
    private array $disponibilites = [];

    public function __construct(private readonly Reglages $reglages) {}

    public function reinitialiser(): void
    {
        $this->disponibilites = [];
    }

    /**
     * Répartition des heures prévues entre rôles. Le chef et l'associé prennent
     * leur part (réglages, 20 % / 10 % par défaut), le collaborateur le reste.
     * Les rôles absents sont redistribués au prorata.
     *
     * @param  list<RoleDossier>  $rolesPresents
     * @return array<string,float> role => heures
     */
    public function partsParRole(float $heures, array $rolesPresents): array
    {
        $ratios = [
            RoleDossier::Chef->value => $this->reglages->partChef(),
            RoleDossier::Associe->value => $this->reglages->partAssocie(),
        ];
        $ratios[RoleDossier::Collaborateur->value] = max(0.0, 1 - array_sum($ratios));

        $presents = array_map(fn (RoleDossier $r) => $r->value, $rolesPresents);
        $retenus = array_intersect_key($ratios, array_flip($presents));
        $parts = array_fill_keys(array_keys($ratios), 0.0);
        if ($retenus === [] || $heures <= 0) {
            if ($heures > 0) {
                $parts[$presents[0] ?? RoleDossier::Collaborateur->value] = round($heures, 2);
            }

            return $parts;
        }

        $somme = array_sum($retenus) ?: 1.0;
        $alloue = 0.0;
        $dernier = null;
        foreach ($retenus as $role => $ratio) {
            $parts[$role] = round($heures * $ratio / $somme, 2);
            $alloue += $parts[$role];
            $dernier = $role;
        }
        $parts[$dernier] = round($parts[$dernier] + $heures - $alloue, 2);

        return $parts;
    }

    /**
     * Propose des dates de début et de fin : au plus tôt à la réception (et
     * jamais avant le début de saison), après la disponibilité du collaborateur,
     * durée = heures du collaborateur / heures par jour, en jours ouvrés.
     *
     * @return array{0:Carbon,1:Carbon}
     */
    public function proposerDates(?Carbon $reception, float $heuresCollaborateur, ?int $collaborateurId): array
    {
        $saisonDebut = $this->reglages->saisonDebut();
        $saisonFin = $this->reglages->saisonFin();
        $debut = ($reception && $reception->gt($saisonDebut)) ? $reception->copy() : $saisonDebut->copy();
        if ($collaborateurId && isset($this->disponibilites[$collaborateurId]) && $this->disponibilites[$collaborateurId]->gt($debut)) {
            $debut = $this->disponibilites[$collaborateurId]->copy();
        }
        $debut = CalendrierOuvre::prochainOuvre($debut);
        if ($debut->gt($saisonFin)) {
            $debut = CalendrierOuvre::prochainOuvre($saisonFin->copy()->subDays(7));
        }

        $jours = max(1, (int) ceil(max(1.0, $heuresCollaborateur) / $this->reglages->heuresParJour()));
        $fin = CalendrierOuvre::ajouterJoursOuvres($debut, $jours);
        if ($fin->gt($saisonFin)) {
            $fin = $saisonFin->copy();
        }
        if ($collaborateurId) {
            $this->disponibilites[$collaborateurId] = $fin->copy()->addDay();
        }

        return [$debut, $fin];
    }

    /**
     * (Re)calcule la ventilation mensuelle de chaque intervenant du dossier
     * à partir de ses heures prévues et des dates du dossier.
     */
    public function ventiler(Dossier $dossier): void
    {
        $dossier->loadMissing('affectations');
        $mois = $this->reglages->moisVentilation();
        $debut = $dossier->date_debut ?? $this->reglages->saisonDebut();
        $fin = $dossier->date_fin ?? $debut;

        Ventilation::query()->where('dossier_id', $dossier->id)->delete();
        $lignes = [];
        foreach ($dossier->affectations as $a) {
            foreach (CalendrierOuvre::ventiler($debut, $fin, (float) $a->heures_prevues, $mois) as $cle => $heures) {
                if ($heures > 0) {
                    $lignes[] = ['dossier_id' => $dossier->id, 'user_id' => $a->user_id, 'mois' => $cle, 'heures' => $heures, 'created_at' => now(), 'updated_at' => now()];
                }
            }
        }
        if ($lignes) {
            Ventilation::query()->insert($lignes);
        }
    }
}
