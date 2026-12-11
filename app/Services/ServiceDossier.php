<?php

namespace App\Services;

use App\Enums\EtapeWorkflow;
use App\Enums\RoleDossier;
use App\Enums\StatutDossier;
use App\Models\Affectation;
use App\Models\Alerte;
use App\Models\ChecklistItem;
use App\Models\Dossier;
use App\Models\User;
use App\Models\Ventilation;
use App\Models\VentilationHistorique;
use App\Support\Reglages;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Actions métier sur un dossier. Chaque action est journalisée.
 */
class ServiceDossier
{
    public const CHECKLIST_DEFAUT = [
        ['TVA', 'Pièces TVA reçues', true],
        ['IS', 'Balance IS vérifiée', true],
        ['Liasse', 'Liasse prête pour la révision', true],
        ['Annexes', 'Annexes légales complétées', true],
        ['Client', 'Lettre de mission signée', false],
    ];

    public function __construct(
        private readonly Journal $journal,
        private readonly PlanificateurDossier $planificateur,
        private readonly Reglages $reglages,
    ) {}

    public function changerStatut(Dossier $dossier, StatutDossier $cible, User $auteur): void
    {
        $actuel = $dossier->statut;
        if ($actuel === $cible) {
            return;
        }
        if (! $actuel->peutPasserA($cible)) {
            throw ValidationException::withMessages([
                'statut' => sprintf('Transition impossible : « %s » vers « %s ».', $actuel->libelle(), $cible->libelle()),
            ]);
        }
        if (StatutDossier::transitionReserveeEncadrement($actuel, $cible) && ! $auteur->estEncadrement()) {
            throw ValidationException::withMessages([
                'statut' => 'Cette étape doit être validée par un chef de mission ou un associé.',
            ]);
        }

        $maj = ['statut' => $cible];
        if ($cible === StatutDossier::LiasseEnvoyee && $dossier->etape_workflow->rang() < EtapeWorkflow::Envoi->rang()) {
            $maj['etape_workflow'] = EtapeWorkflow::Envoi;
        }
        $dossier->update($maj);

        // Un dossier terminé n'a plus d'alerte automatique ouverte.
        if ($cible === StatutDossier::LiasseEnvoyee) {
            Alerte::query()->ouvertes()->where('dossier_id', $dossier->id)->where('cle', 'like', 'auto:%')
                ->update(['ouverte' => false, 'levee_le' => now(), 'levee_par' => $auteur->id]);
        }

        $this->journal->ecrire('statut', 'dossier', $dossier->id,
            sprintf('%s → %s', $actuel->libelle(), $cible->libelle()), ['de' => $actuel->value, 'vers' => $cible->value]);
    }

    public function modifierDates(Dossier $dossier, Carbon $debut, Carbon $fin, ?Carbon $echeance, User $auteur): void
    {
        $avant = [
            'date_debut' => $dossier->date_debut?->toDateString(),
            'date_fin' => $dossier->date_fin?->toDateString(),
            'echeance' => $dossier->echeance?->toDateString(),
        ];
        DB::transaction(function () use ($dossier, $debut, $fin, $echeance) {
            $dossier->update(['date_debut' => $debut, 'date_fin' => $fin, 'echeance' => $echeance]);
            $this->planificateur->ventiler($dossier->fresh());
        });
        $this->journal->ecrire('dates', 'dossier', $dossier->id,
            sprintf('Du %s au %s', $debut->format('d/m/Y'), $fin->format('d/m/Y')), ['avant' => $avant]);
    }

    public function reaffecter(Dossier $dossier, RoleDossier $role, User $nouveau, User $auteur): void
    {
        $dossier->loadMissing('affectations.user');
        $existante = $dossier->affectationPour($role);
        $dejaPresent = $dossier->affectations->first(fn (Affectation $a) => $a->user_id === $nouveau->id);
        if ($dejaPresent && $dejaPresent->id !== $existante?->id) {
            throw ValidationException::withMessages(['user_id' => "{$nouveau->nom_complet} intervient déjà sur ce dossier."]);
        }
        if (! in_array($nouveau->role, $role->rolesCompatibles(), true)) {
            throw ValidationException::withMessages(['user_id' => "{$nouveau->nom_complet} n'a pas un rôle compatible avec « {$role->libelle()} »."]);
        }

        $ancien = $existante?->user;
        DB::transaction(function () use ($dossier, $role, $nouveau, $existante) {
            if ($existante) {
                Ventilation::query()->where('dossier_id', $dossier->id)->where('user_id', $existante->user_id)->update(['user_id' => $nouveau->id]);
                $existante->update(['user_id' => $nouveau->id]);
            } else {
                $roles = $dossier->affectations->pluck('role_dossier')->push($role)->unique()->values()->all();
                $parts = $this->planificateur->partsParRole((float) $dossier->heures_prevues, $roles);
                Affectation::query()->create([
                    'dossier_id' => $dossier->id, 'user_id' => $nouveau->id,
                    'role_dossier' => $role, 'heures_prevues' => $parts[$role->value] ?? 0,
                ]);
                foreach ($dossier->affectations as $a) {
                    $a->update(['heures_prevues' => $parts[$a->role_dossier->value] ?? $a->heures_prevues]);
                }
                $this->planificateur->ventiler($dossier->fresh('affectations'));
            }
        });

        $this->journal->ecrire('reaffectation', 'dossier', $dossier->id,
            sprintf('%s : %s → %s', $role->libelle(), $ancien?->nom_complet ?? '—', $nouveau->nom_complet),
            ['role' => $role->value, 'ancien' => $ancien?->id, 'nouveau' => $nouveau->id]);
    }

    /**
     * @param  array<int|string,array<string,float|string|null>>  $saisie  user_id => ['Y-m-01' => heures]
     */
    public function enregistrerVentilation(Dossier $dossier, array $saisie, ?string $justification, User $auteur): int
    {
        $dossier->loadMissing('affectations');
        $intervenants = $dossier->affectations->pluck('user_id')->all();
        $moisAutorises = array_map(fn (Carbon $m) => $m->format('Y-m-01'), $this->reglages->moisVentilation());
        $seuil = (float) $this->reglages->get('seuil_justification_ventilation');
        $justification = trim((string) $justification) ?: null;

        $existantes = Ventilation::query()->where('dossier_id', $dossier->id)->get()
            ->mapWithKeys(fn (Ventilation $v) => [$v->user_id.'|'.$v->mois->format('Y-m-01') => $v->heures]);

        $changements = [];
        foreach ($saisie as $userId => $mois) {
            $userId = (int) $userId;
            if (! in_array($userId, $intervenants, true) || ! is_array($mois)) {
                continue;
            }
            foreach ($mois as $cle => $valeur) {
                if (! in_array($cle, $moisAutorises, true)) {
                    continue;
                }
                $nouvelle = round(max(0, (float) str_replace(',', '.', (string) $valeur)), 2);
                $ancienne = (float) ($existantes[$userId.'|'.$cle] ?? 0);
                $delta = round($nouvelle - $ancienne, 2);
                if (abs($delta) < 0.01) {
                    continue;
                }
                if (abs($delta) >= $seuil && $justification === null) {
                    throw ValidationException::withMessages([
                        'justification' => sprintf('Justification obligatoire pour un écart de %s h ou plus.', rtrim(rtrim(number_format($seuil, 2, ',', ''), '0'), ',')),
                    ]);
                }
                $changements[] = compact('userId', 'cle', 'ancienne', 'nouvelle', 'delta');
            }
        }

        DB::transaction(function () use ($dossier, $changements, $justification, $auteur) {
            foreach ($changements as $c) {
                Ventilation::query()->updateOrCreate(
                    ['dossier_id' => $dossier->id, 'user_id' => $c['userId'], 'mois' => $c['cle']],
                    ['heures' => $c['nouvelle']],
                );
                VentilationHistorique::query()->create([
                    'dossier_id' => $dossier->id, 'user_id' => $c['userId'], 'mois' => $c['cle'],
                    'ancienne_valeur' => $c['ancienne'], 'nouvelle_valeur' => $c['nouvelle'], 'delta' => $c['delta'],
                    'justification' => $justification, 'modifie_par' => $auteur->id,
                ]);
            }
            // Les heures prévues de chaque intervenant suivent sa ventilation.
            $totaux = Ventilation::query()->where('dossier_id', $dossier->id)
                ->selectRaw('user_id, SUM(heures) as total')->groupBy('user_id')->pluck('total', 'user_id');
            foreach ($dossier->affectations as $a) {
                $a->update(['heures_prevues' => round((float) ($totaux[$a->user_id] ?? 0), 2)]);
            }
        });

        if ($changements) {
            $this->journal->ecrire('ventilation', 'dossier', $dossier->id,
                count($changements).' valeur(s) modifiée(s)'.($justification ? " — {$justification}" : ''));
        }

        return count($changements);
    }

    /** @param list<int> $faits identifiants des éléments cochés */
    public function mettreAJourChecklist(Dossier $dossier, array $faits, User $auteur): bool
    {
        $faits = array_map('intval', $faits);
        DB::transaction(function () use ($dossier, $faits, $auteur) {
            foreach ($dossier->checklist()->get() as $item) {
                $fait = in_array($item->id, $faits, true);
                if ($fait !== $item->fait) {
                    $item->update(['fait' => $fait, 'fait_par' => $fait ? $auteur->id : null, 'fait_le' => $fait ? now() : null]);
                }
            }
        });
        $ok = ! $dossier->checklist()->where('obligatoire', true)->where('fait', false)->exists();
        $dossier->update(['pieces_critiques_ok' => $ok]);
        $this->journal->ecrire('checklist', 'dossier', $dossier->id, $ok ? 'Pièces critiques complètes' : 'Pièces critiques incomplètes');

        return $ok;
    }

    public function changerEtape(Dossier $dossier, EtapeWorkflow $etape, User $auteur): void
    {
        $actuelle = $dossier->etape_workflow;
        if ($etape->rang() > $actuelle->rang() && ! $dossier->pieces_critiques_ok) {
            throw ValidationException::withMessages(['etape_workflow' => 'Pièces critiques manquantes : complétez la checklist avant de passer à l\'étape suivante.']);
        }
        $dossier->update(['etape_workflow' => $etape]);
        $this->journal->ecrire('workflow', 'dossier', $dossier->id, $actuelle->libelle().' → '.$etape->libelle());
    }

    public function leverAlerte(Alerte $alerte, User $auteur): void
    {
        $alerte->update(['ouverte' => false, 'levee_par' => $auteur->id, 'levee_le' => now()]);
        // Lever une alerte de retard sur un dossier « en retard » le remet en cours (comportement historique).
        if ($alerte->dossier && $alerte->dossier->statut === StatutDossier::EnRetard && $alerte->type?->value === 'retard') {
            $alerte->dossier->update(['statut' => StatutDossier::EnCours]);
        }
        $this->journal->ecrire('alerte_levee', $alerte->dossier_id ? 'dossier' : 'alerte', $alerte->dossier_id ?? $alerte->id, $alerte->titre);
    }

    public function creerChecklistParDefaut(Dossier $dossier): void
    {
        if ($dossier->checklist()->exists()) {
            return;
        }
        foreach (self::CHECKLIST_DEFAUT as $i => [$categorie, $libelle, $obligatoire]) {
            ChecklistItem::query()->create([
                'dossier_id' => $dossier->id, 'categorie' => $categorie, 'libelle' => $libelle,
                'obligatoire' => $obligatoire, 'position' => $i,
            ]);
        }
    }

    public function commenter(Affectation $affectation, ?string $commentaire): void
    {
        $affectation->update(['commentaire' => $commentaire]);
        $this->journal->ecrire('commentaire', 'dossier', $affectation->dossier_id, 'Commentaire mis à jour');
    }
}
