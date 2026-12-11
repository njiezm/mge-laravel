<?php

namespace App\Support;

use App\Models\Reglage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Accès typé aux réglages éditables par l'admin (table « reglages »).
 * Les valeurs par défaut ci-dessous s'appliquent tant qu'un réglage n'est pas enregistré.
 */
class Reglages
{
    private const CACHE = 'mgp.reglages';

    /** @var array<string,mixed>|null */
    private ?array $valeurs = null;

    /** @return array<string,mixed> */
    public static function defauts(): array
    {
        $annee = self::anneeCampagneParDefaut();

        return [
            'cabinet_nom' => 'Cabinet',
            'saison_debut' => sprintf('%d-01-10', $annee),
            'saison_fin' => sprintf('%d-05-15', $annee),
            'mois_ventilation' => null, // null = tous les mois couverts par la saison
            'part_chef' => 0.20,
            'part_associe' => 0.10,
            'heures_par_jour' => 7.0,
            'seuil_echeance_jours' => 7,
            'seuil_justification_ventilation' => 20.0,
            'seuil_risque_depassement' => 0.90,
            'types_dossier' => ['Liasse IS', 'Liasse BIC/IR', 'BNC', 'SCI', 'Association', 'Révision'],
            'portefeuilles' => ['Portefeuille A', 'Portefeuille B', 'Portefeuille C'],
            'sla_heures_defaut' => 48,
        ];
    }

    /** Campagne visée : l'année en cours jusqu'au 15 mai, l'année suivante ensuite. */
    public static function anneeCampagneParDefaut(?Carbon $date = null): int
    {
        $date ??= now();

        return $date->gt(Carbon::create($date->year, 5, 15)->endOfDay()) ? $date->year + 1 : $date->year;
    }

    public function get(string $cle, mixed $defaut = null): mixed
    {
        $valeurs = $this->tout();

        return array_key_exists($cle, $valeurs) && $valeurs[$cle] !== null ? $valeurs[$cle] : ($defaut ?? self::defauts()[$cle] ?? null);
    }

    /** @return array<string,mixed> */
    public function tout(): array
    {
        if ($this->valeurs !== null) {
            return $this->valeurs;
        }

        $enBase = [];
        try {
            if (Schema::hasTable('reglages')) {
                $enBase = Cache::remember(self::CACHE, 300, fn () => Reglage::query()->pluck('valeur', 'cle')->all());
            }
        } catch (\Throwable) {
            $enBase = [];
        }

        return $this->valeurs = array_merge(self::defauts(), array_filter($enBase, fn ($v) => $v !== null));
    }

    /** @param array<string,mixed> $valeurs */
    public function enregistrer(array $valeurs): void
    {
        foreach ($valeurs as $cle => $valeur) {
            Reglage::query()->updateOrCreate(['cle' => $cle], ['valeur' => $valeur]);
        }
        $this->oublier();
    }

    public function oublier(): void
    {
        Cache::forget(self::CACHE);
        $this->valeurs = null;
    }

    public function saisonDebut(): Carbon
    {
        return Carbon::parse($this->get('saison_debut'))->startOfDay();
    }

    public function saisonFin(): Carbon
    {
        return Carbon::parse($this->get('saison_fin'))->startOfDay();
    }

    public function partChef(): float
    {
        return (float) $this->get('part_chef');
    }

    public function partAssocie(): float
    {
        return (float) $this->get('part_associe');
    }

    public function heuresParJour(): float
    {
        return max(1.0, (float) $this->get('heures_par_jour'));
    }

    /**
     * Mois de ventilation (premiers jours de mois), bornés par la saison.
     *
     * @return list<Carbon>
     */
    public function moisVentilation(): array
    {
        $tous = [];
        $curseur = $this->saisonDebut()->copy()->startOfMonth();
        $fin = $this->saisonFin()->copy()->startOfMonth();
        while ($curseur->lte($fin) && count($tous) < 24) {
            $tous[] = $curseur->copy();
            $curseur->addMonthNoOverflow();
        }

        $choisis = $this->get('mois_ventilation');
        if (is_array($choisis) && $choisis !== []) {
            $filtres = array_values(array_filter($tous, fn (Carbon $m) => in_array($m->format('Y-m'), $choisis, true)));
            if ($filtres !== []) {
                return $filtres;
            }
        }

        return $tous;
    }

    /** @return list<string> */
    public function typesDossier(): array
    {
        return array_values((array) $this->get('types_dossier'));
    }

    /** @return list<string> */
    public function portefeuilles(): array
    {
        return array_values((array) $this->get('portefeuilles'));
    }
}
