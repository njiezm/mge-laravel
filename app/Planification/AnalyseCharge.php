<?php

namespace App\Planification;

use App\Enums\StatutDossier;
use App\Models\User;
use App\Models\Ventilation;
use App\Support\Reglages;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Charge prévue (ventilations) et capacité mensuelle par collaborateur.
 *
 * Capacité d'un mois = jours ouvrés du mois (hors fériés de la Martinique, bornés
 * par la saison) × heures par jour × temps de travail de la personne.
 */
class AnalyseCharge
{
    public function __construct(private readonly Reglages $reglages) {}

    public function capacite(User $user, Carbon $mois): float
    {
        $debut = $mois->copy()->startOfMonth()->max($this->reglages->saisonDebut());
        $fin = $mois->copy()->endOfMonth()->min($this->reglages->saisonFin());
        $jours = CalendrierOuvre::joursOuvres($debut, $fin);

        return round($jours * $this->reglages->heuresParJour() * max(0, $user->temps_travail) / 100, 1);
    }

    /**
     * Heures ventilées par utilisateur et par mois.
     *
     * @param  list<Carbon>|null  $mois
     * @param  bool  $actifsSeulement  ignore les dossiers dont la liasse est envoyée
     * @return array<int,array<string,float>> user_id => ['Y-m-01' => heures]
     */
    public function chargeParMois(?array $mois = null, bool $actifsSeulement = false, ?int $exclureDossierId = null): array
    {
        $mois ??= $this->reglages->moisVentilation();
        $cles = array_map(fn (Carbon $m) => $m->format('Y-m-01'), $mois);

        $requete = Ventilation::query()
            ->selectRaw('user_id, mois, SUM(heures) as total')
            ->whereIn('mois', $cles)
            ->groupBy('user_id', 'mois');
        if ($actifsSeulement) {
            $requete->whereHas('dossier', fn ($q) => $q->where('statut', '!=', StatutDossier::LiasseEnvoyee->value));
        }
        if ($exclureDossierId) {
            $requete->where('dossier_id', '!=', $exclureDossierId);
        }

        $charge = [];
        foreach ($requete->get() as $ligne) {
            $cle = Carbon::parse($ligne->mois)->format('Y-m-01');
            $charge[(int) $ligne->user_id][$cle] = round((float) $ligne->total, 2);
        }

        return $charge;
    }

    /**
     * Tableau de répartition : une ligne par utilisateur actif (hors admin).
     *
     * @return Collection<int,array{user:User,mois:array<string,array{charge:float,capacite:float,taux:float}>,total:float,capacite:float}>
     */
    public function repartition(?Collection $utilisateurs = null): Collection
    {
        $mois = $this->reglages->moisVentilation();
        $charge = $this->chargeParMois($mois);
        $utilisateurs ??= User::query()->actifs()->production()->orderBy('nom')->get();

        return $utilisateurs->map(function (User $u) use ($mois, $charge) {
            $lignes = [];
            $total = 0.0;
            $capaciteTotale = 0.0;
            foreach ($mois as $m) {
                $cle = $m->format('Y-m-01');
                $c = $charge[$u->id][$cle] ?? 0.0;
                $cap = $this->capacite($u, $m);
                $lignes[$cle] = ['charge' => $c, 'capacite' => $cap, 'taux' => $cap > 0 ? round($c / $cap, 3) : ($c > 0 ? 9.99 : 0.0)];
                $total += $c;
                $capaciteTotale += $cap;
            }

            return ['user' => $u, 'mois' => $lignes, 'total' => round($total, 2), 'capacite' => round($capaciteTotale, 1)];
        })->values();
    }

    /**
     * Surcharges : (utilisateur, mois) dont la charge dépasse la capacité.
     *
     * @return list<array{user:User,mois:Carbon,charge:float,capacite:float}>
     */
    public function surcharges(): array
    {
        $out = [];
        foreach ($this->repartition() as $ligne) {
            foreach ($ligne['mois'] as $cle => $v) {
                if ($v['charge'] > $v['capacite'] && $v['charge'] > 0) {
                    $out[] = ['user' => $ligne['user'], 'mois' => Carbon::parse($cle), 'charge' => $v['charge'], 'capacite' => $v['capacite']];
                }
            }
        }

        return $out;
    }
}
