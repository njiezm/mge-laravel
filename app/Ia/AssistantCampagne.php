<?php

namespace App\Ia;

use Illuminate\Support\Facades\Cache;

/**
 * Synthèse de campagne et question libre : Claude lit les indicateurs déjà calculés
 * par MG Planner (ContexteCampagne), les résume et propose des actions.
 * Il ne recalcule rien : les chiffres font foi dans MG Planner.
 */
class AssistantCampagne
{
    public const CACHE_SYNTHESE = 'ia.synthese';

    private const CADRE = <<<'TXT'
Tu es l'assistant de planification de MG Planner, l'outil du cabinet d'expertise comptable MG Expertise (Martinique) pour suivre la campagne fiscale.
MG Planner calcule lui-même tous les indicateurs fournis : jours ouvrés (fériés de la Martinique exclus), capacité de chacun, charge ventilée, échéances, retards, projection de fin de campagne. Ces chiffres font foi.
Ton rôle : les lire, les expliquer simplement et proposer des actions. Ne recalcule pas les indicateurs, n'invente aucun chiffre, aucun dossier et aucune personne absents des données.
Les dossiers et les personnes sont désignés par leur code : reprends ces codes tels quels, sans chercher à deviner des noms.
Écris en français, avec des phrases courtes et sans jargon technique.
TXT;

    public function __construct(
        private readonly ClientClaude $client,
        private readonly ContexteCampagne $contexte,
    ) {}

    /**
     * Dernière synthèse générée (en cache jusqu'à la prochaine analyse ou pendant 6 h).
     *
     * @return array{points:list<string>,actions:list<array{titre:string,detail:string}>,genere_le:string,modele:string}|null
     */
    public function synthese(): ?array
    {
        $s = Cache::get(self::CACHE_SYNTHESE);

        return is_array($s) ? $s : null;
    }

    /** @return array{points:list<string>,actions:list<array{titre:string,detail:string}>,genere_le:string,modele:string} */
    public function genererSynthese(): array
    {
        $message = "Indicateurs calculés par MG Planner (JSON) :\n\n"
            .$this->json($this->contexte->construire())
            ."\n\nRédige la synthèse de la campagne pour l'associé et le chef de mission :\n"
            ."- « points » : 3 à 6 constats clés, une phrase chacun, en citant les chiffres ;\n"
            .'- « actions » : exactement 3 actions prioritaires pour les prochains jours, de la plus urgente à la moins urgente, '
            .'chacune avec un titre court et une ou deux phrases qui citent les codes et les chiffres concernés.';

        $schema = [
            'type' => 'object',
            'properties' => [
                'points' => ['type' => 'array', 'items' => ['type' => 'string']],
                'actions' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => ['titre' => ['type' => 'string'], 'detail' => ['type' => 'string']],
                        'required' => ['titre', 'detail'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'required' => ['points', 'actions'],
            'additionalProperties' => false,
        ];

        $r = $this->client->envoyer('synthese', self::CADRE, $message, 8000, (int) config('ia.delais.synthese'), $schema, 'medium');

        $points = array_values(array_filter(array_map(fn ($p) => trim((string) $p), (array) ($r->donnees['points'] ?? []))));
        $actions = [];
        foreach ((array) ($r->donnees['actions'] ?? []) as $a) {
            if (is_array($a) && filled($a['titre'] ?? null)) {
                $actions[] = ['titre' => trim((string) $a['titre']), 'detail' => trim((string) ($a['detail'] ?? ''))];
            }
        }
        if ($points === [] && $actions === []) {
            throw ErreurIa::reponseIllisible();
        }

        $synthese = [
            'points' => array_slice($points, 0, 6),
            'actions' => array_slice($actions, 0, 3),
            'genere_le' => now()->toIso8601String(),
            'modele' => $r->modele,
        ];
        Cache::put(self::CACHE_SYNTHESE, $synthese, now()->addHours((int) config('ia.synthese_ttl_heures', 6)));

        return $synthese;
    }

    /** Question libre, limitée aux données de planification fournies. Réponse en Markdown simple. */
    public function repondre(string $question): string
    {
        $systeme = self::CADRE."\n"
            .'Tu réponds à une question de l\'équipe uniquement à partir des données fournies. '
            .'Si la réponse n\'y est pas, dis-le simplement et indique quel écran de MG Planner consulter (Échéances, Répartition, Alertes, Planning, fiche dossier). '
            .'Refuse poliment toute question sans rapport avec la planification du cabinet. '
            .'Réponse courte : 10 lignes au maximum, listes à puces si utile, pas de tableau.';

        $message = "Indicateurs calculés par MG Planner (JSON) :\n\n"
            .$this->json($this->contexte->construire())
            ."\n\nQuestion de l'équipe :\n<question>\n".trim($question)."\n</question>";

        return $this->client->envoyer('question', $systeme, $message, 6000, (int) config('ia.delais.question'), null, 'low')->texte;
    }

    public static function oublierSynthese(): void
    {
        Cache::forget(self::CACHE_SYNTHESE);
    }

    private function json(array $donnees): string
    {
        return (string) json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }
}
