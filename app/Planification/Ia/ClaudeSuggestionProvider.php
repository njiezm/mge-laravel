<?php

namespace App\Planification\Ia;

use App\Enums\RoleDossier;
use App\Ia\ClientClaude;
use App\Ia\ErreurIa;
use App\Ia\Pseudonymiseur;
use App\Ia\ReglagesIa;
use App\Models\Dossier;
use App\Planification\Contrats\SuggestionProvider;
use App\Planification\Regles\RegleSuggestionProvider;
use App\Planification\Suggestion;
use Illuminate\Support\Collection;

/**
 * Suggestions de réaffectation classées et expliquées par Claude.
 *
 * Les règles décident de qui est éligible : MG Planner calcule d'abord les candidats
 * compatibles et leur charge (RegleSuggestionProvider). Claude ne fait que classer ces
 * candidats et expliquer chaque place ; une personne qu'il citerait sans qu'elle soit
 * dans la liste est ignorée.
 *
 * Repli automatique sur les règles seules si l'IA est désactivée, sans clé,
 * en erreur ou trop lente (config ia.delais.suggestions).
 */
class ClaudeSuggestionProvider implements SuggestionProvider
{
    /** Nombre de candidats calculés par les règles et soumis au classement. */
    private const CANDIDATS = 6;

    private string $source = 'regles';

    public function __construct(
        private readonly RegleSuggestionProvider $regles,
        private readonly ReglagesIa $reglages,
        private readonly ClientClaude $client,
        private readonly Pseudonymiseur $pseudo,
    ) {}

    /** « claude » si le dernier classement vient de l'IA, « regles » sinon. */
    public function nom(): string
    {
        return $this->source;
    }

    public function suggererReaffectation(Dossier $dossier, RoleDossier $role, int $limite = 3): Collection
    {
        $this->source = 'regles';
        $candidats = $this->regles->suggererReaffectation($dossier, $role, max($limite, self::CANDIDATS));

        // Rien à classer, ou IA non disponible : les règles seules.
        if ($candidats->count() < 2 || ! $this->reglages->utilisable()) {
            return $candidats->take($limite)->values();
        }

        try {
            $classement = $this->classer($dossier, $role, $candidats);
        } catch (ErreurIa) {
            // Déjà inscrit au journal par ClientClaude.
            return $candidats->take($limite)->values();
        }

        $parRef = [];
        foreach ($candidats as $s) {
            $parRef[$this->pseudo->personne($s->user)] = $s;
        }

        $resultat = collect();
        foreach ($classement as $ligne) {
            $ref = is_array($ligne) ? (string) ($ligne['ref'] ?? '') : '';
            // Uniquement les personnes retenues par les règles, une seule fois chacune.
            if (! isset($parRef[$ref]) || $resultat->has($ref)) {
                continue;
            }
            $s = $parRef[$ref];
            $explication = trim((string) ($ligne['explication'] ?? ''));
            $resultat->put($ref, new Suggestion($s->user, $s->chargeHeures, $s->capaciteHeures, $s->raison, $explication !== '' ? $explication : null));
        }
        if ($resultat->isEmpty()) {
            return $candidats->take($limite)->values();
        }
        // Candidats oubliés par l'IA : à la suite, dans l'ordre des règles.
        foreach ($parRef as $ref => $s) {
            if (! $resultat->has($ref)) {
                $resultat->put($ref, $s);
            }
        }

        $this->source = 'claude';

        return $resultat->values()->take($limite)->values();
    }

    /**
     * @param  Collection<int,Suggestion>  $candidats
     * @return list<array{ref:string,explication:string}>
     */
    private function classer(Dossier $dossier, RoleDossier $role, Collection $candidats): array
    {
        $refs = [];
        $liste = [];
        foreach ($candidats->values() as $i => $s) {
            $ref = $this->pseudo->personne($s->user);
            $refs[] = $ref;
            $liste[] = [
                'ref' => $ref,
                'role' => $s->user->role->libelle(),
                'role_exact' => $s->user->role->roleDossier() === $role,
                'temps_de_travail_pct' => (int) $s->user->temps_travail,
                'charge_h_sur_la_periode' => $s->chargeHeures,
                'capacite_h_sur_la_periode' => $s->capaciteHeures,
                'taux_charge_pct' => (int) round($s->tauxCharge() * 100),
                'rang_selon_les_regles' => $i + 1,
            ];
        }

        $donnees = [
            'dossier' => [
                'ref' => $this->pseudo->dossier($dossier),
                'type' => $dossier->type,
                'statut' => $dossier->statut->libelle(),
                'debut' => $dossier->date_debut?->toDateString(),
                'fin_prevue' => $dossier->date_fin?->toDateString(),
                'echeance' => $dossier->echeance?->toDateString(),
                'heures_prevues' => round((float) $dossier->heures_prevues, 1),
                'heures_realisees' => round((float) $dossier->heures_realisees, 1),
            ],
            'role_a_pourvoir' => $role->libelle(),
            'candidats' => $liste,
        ];

        $systeme = 'Tu aides le chef de mission d\'un cabinet d\'expertise comptable (MG Expertise, Martinique) à choisir qui reprend un dossier. '
            .'MG Planner a déjà retenu les seules personnes compatibles avec le rôle et calculé, sur les mois du dossier, '
            .'leur charge (heures ventilées) et leur capacité (jours ouvrés hors fériés de la Martinique × heures par jour × temps de travail). '
            .'Ces chiffres font foi : ne les modifie pas et n\'ajoute personne. '
            .'Classe tous les candidats fournis, du plus pertinent au moins pertinent (marge de capacité, rôle exact, échéance du dossier), '
            .'et explique chaque place en une ou deux phrases courtes en français, en citant les chiffres. Désigne les personnes par leur code.';

        $message = "Données calculées par MG Planner (JSON) :\n\n"
            .json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

        $schema = [
            'type' => 'object',
            'properties' => [
                'classement' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'ref' => ['type' => 'string', 'enum' => $refs],
                            'explication' => ['type' => 'string'],
                        ],
                        'required' => ['ref', 'explication'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'required' => ['classement'],
            'additionalProperties' => false,
        ];

        $r = $this->client->envoyer('suggestions', $systeme, $message, 4000, (int) config('ia.delais.suggestions'), $schema, 'low');

        return array_values((array) ($r->donnees['classement'] ?? []));
    }
}
