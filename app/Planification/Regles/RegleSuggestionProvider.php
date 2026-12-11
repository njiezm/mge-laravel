<?php

namespace App\Planification\Regles;

use App\Enums\RoleDossier;
use App\Models\Dossier;
use App\Models\User;
use App\Planification\AnalyseCharge;
use App\Planification\Contrats\SuggestionProvider;
use App\Planification\Suggestion;
use App\Support\Reglages;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Suggestion de réaffectation par règles : parmi les utilisateurs actifs ayant
 * un rôle compatible, le moins chargé (taux charge / capacité) sur les mois
 * couverts par le dossier passe en premier. L'intervenant actuel est exclu.
 */
class RegleSuggestionProvider implements SuggestionProvider
{
    public function __construct(
        private readonly AnalyseCharge $charge,
        private readonly Reglages $reglages,
    ) {}

    public function nom(): string
    {
        return 'regles';
    }

    public function suggererReaffectation(Dossier $dossier, RoleDossier $role, int $limite = 3): Collection
    {
        $dossier->loadMissing('affectations');
        $actuels = $dossier->affectations->pluck('user_id')->all();
        $roles = array_map(fn ($r) => $r->value, $role->rolesCompatibles());

        $candidats = User::query()->actifs()->whereIn('role', $roles)->whereNotIn('id', $actuels)->orderBy('nom')->get();
        if ($candidats->isEmpty()) {
            return collect();
        }

        $mois = $this->moisDuDossier($dossier);
        $charge = $this->charge->chargeParMois($mois, true);

        return $candidats->map(function (User $u) use ($mois, $charge, $role) {
            $c = 0.0;
            $cap = 0.0;
            foreach ($mois as $m) {
                $c += $charge[$u->id][$m->format('Y-m-01')] ?? 0.0;
                $cap += $this->charge->capacite($u, $m);
            }
            $taux = $cap > 0 ? $c / $cap : 1.0;
            $raison = sprintf('%s · charge %d %% sur la période du dossier', $u->role->libelle(), (int) round($taux * 100));
            if ($u->role->roleDossier() === $role) {
                $raison .= ' · rôle exact';
            }

            return new Suggestion($u, round($c, 1), round($cap, 1), $raison);
        })
            // Rôle exact d'abord à charge égale, puis le moins chargé.
            ->sortBy([
                fn (Suggestion $a, Suggestion $b) => $a->tauxCharge() <=> $b->tauxCharge(),
                fn (Suggestion $a, Suggestion $b) => ($b->user->role->roleDossier() === $role) <=> ($a->user->role->roleDossier() === $role),
            ])
            ->take($limite)
            ->values();
    }

    /** @return list<Carbon> */
    private function moisDuDossier(Dossier $dossier): array
    {
        $tous = $this->reglages->moisVentilation();
        if (! $dossier->date_debut || ! $dossier->date_fin) {
            return $tous;
        }
        $debut = $dossier->date_debut->copy()->startOfMonth();
        $fin = $dossier->date_fin->copy()->startOfMonth();
        $filtres = array_values(array_filter($tous, fn (Carbon $m) => $m->betweenIncluded($debut, $fin)));

        return $filtres ?: $tous;
    }
}
