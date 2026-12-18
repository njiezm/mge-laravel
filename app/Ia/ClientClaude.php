<?php

namespace App\Ia;

use App\Services\Journal;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Appel de l'API Messages d'Anthropic avec le client HTTP de Laravel.
 *
 * - La clé vient des réglages (chiffrée en base) et ne part que dans l'en-tête « x-api-key » :
 *   jamais dans un message d'erreur, le journal ou les logs.
 * - Chaque appel est inscrit au journal d'audit : usage, modèle, jetons consommés, durée, résultat.
 * - Toute erreur devient une ErreurIa avec un message en français.
 */
class ClientClaude
{
    public function __construct(
        private readonly ReglagesIa $reglages,
        private readonly Journal $journal,
    ) {}

    /**
     * @param  string  $usage  « suggestions », « synthese », « question » (pour le journal)
     * @param  array<string,mixed>|null  $schema  schéma JSON de la réponse attendue (sortie structurée)
     */
    public function envoyer(
        string $usage,
        string $systeme,
        string $message,
        int $maxJetons,
        int $delai,
        ?array $schema = null,
        string $effort = 'low',
    ): ReponseIa {
        if (! $this->reglages->utilisable()) {
            throw ErreurIa::nonConfiguree();
        }
        $modele = $this->reglages->modele();

        $sortie = ['effort' => $effort];
        if ($schema !== null) {
            $sortie['format'] = ['type' => 'json_schema', 'schema' => $schema];
        }
        $corps = [
            'model' => $modele,
            'max_tokens' => $maxJetons,
            'system' => $systeme,
            'messages' => [['role' => 'user', 'content' => $message]],
            'output_config' => $sortie,
        ];

        $requete = $this->requete($delai);
        // Si le modèle choisi refuse de répondre, l'API relance la demande sur un autre modèle.
        if (in_array($modele, (array) config('ia.repli_serveur.modeles'), true)) {
            $requete = $requete->withHeaders(['anthropic-beta' => (string) config('ia.repli_serveur.beta')]);
            $corps['fallbacks'] = 'default';
        }

        $debut = hrtime(true);
        try {
            $reponse = $requete->post((string) config('ia.url'), $corps);
        } catch (ConnectionException) {
            $this->tracer($usage, $modele, $debut, 'delai');
            throw ErreurIa::delai();
        }

        if ($reponse->failed()) {
            $erreur = ErreurIa::depuisStatut($reponse->status());
            $this->tracer($usage, $modele, $debut, $erreur->type, statut: $reponse->status());
            throw $erreur;
        }

        $json = (array) $reponse->json();
        $entree = (int) data_get($json, 'usage.input_tokens', 0);
        $sortieJetons = (int) data_get($json, 'usage.output_tokens', 0);
        $modeleReel = (string) data_get($json, 'model', $modele);

        if (data_get($json, 'stop_reason') === 'refusal') {
            $this->tracer($usage, $modeleReel, $debut, 'refus', $entree, $sortieJetons);
            throw ErreurIa::refus();
        }

        // Seuls les blocs « text » portent la réponse (les blocs de réflexion sont ignorés).
        $texte = '';
        foreach ((array) data_get($json, 'content', []) as $bloc) {
            if (($bloc['type'] ?? null) === 'text') {
                $texte .= (string) ($bloc['text'] ?? '');
            }
        }
        $texte = trim($texte);

        $donnees = null;
        if ($schema !== null) {
            $donnees = json_decode($texte, true);
            if (! is_array($donnees)) {
                $this->tracer($usage, $modeleReel, $debut, 'reponse', $entree, $sortieJetons);
                throw ErreurIa::reponseIllisible();
            }
        } elseif ($texte === '') {
            $this->tracer($usage, $modeleReel, $debut, 'reponse', $entree, $sortieJetons);
            throw ErreurIa::reponseIllisible();
        }

        $this->tracer($usage, $modeleReel, $debut, 'ok', $entree, $sortieJetons);

        return new ReponseIa($texte, $donnees, $modeleReel, $entree, $sortieJetons);
    }

    /**
     * « Tester la connexion » : vérifie que la clé est acceptée et que le modèle choisi
     * est accessible (API Models, sans consommer de jetons).
     */
    public function tester(): string
    {
        if (! $this->reglages->aUneCle()) {
            throw new ErreurIa('non_configuree', 'Aucune clé API enregistrée.');
        }
        $modele = $this->reglages->modele();
        $debut = hrtime(true);
        try {
            $reponse = $this->requete((int) config('ia.delais.test'))
                ->get(rtrim((string) config('ia.url_modeles'), '/').'/'.$modele);
        } catch (ConnectionException) {
            $this->tracer('test', $modele, $debut, 'delai', action: 'ia_test');
            throw ErreurIa::delai();
        }
        if ($reponse->failed()) {
            $erreur = ErreurIa::depuisStatut($reponse->status());
            $this->tracer('test', $modele, $debut, $erreur->type, statut: $reponse->status(), action: 'ia_test');
            throw $erreur;
        }
        $this->tracer('test', $modele, $debut, 'ok', action: 'ia_test');

        return (string) ($reponse->json('display_name') ?: $modele);
    }

    private function requete(int $delai): PendingRequest
    {
        return Http::withHeaders([
            'x-api-key' => (string) $this->reglages->cle(),
            'anthropic-version' => (string) config('ia.version_api'),
        ])
            ->acceptJson()
            ->asJson()
            ->connectTimeout((int) config('ia.delais.connexion'))
            ->timeout($delai);
    }

    private function tracer(
        string $usage,
        string $modele,
        int $debut,
        string $resultat,
        int $entree = 0,
        int $sortie = 0,
        ?int $statut = null,
        string $action = 'ia_appel',
    ): void {
        $meta = [
            'usage' => $usage,
            'modele' => $modele,
            'jetons_entree' => $entree,
            'jetons_sortie' => $sortie,
            'duree_ms' => (int) round((hrtime(true) - $debut) / 1e6),
            'resultat' => $resultat,
        ];
        if ($statut !== null) {
            $meta['statut_http'] = $statut;
        }
        $message = $action === 'ia_test'
            ? ($resultat === 'ok' ? "Test de connexion réussi ({$modele})" : "Test de connexion en échec ({$resultat})")
            : sprintf('IA %s · %s · %d + %d jetons%s', $usage, $modele, $entree, $sortie, $resultat === 'ok' ? '' : " · échec ({$resultat})");

        $this->journal->ecrire($action, null, null, $message, $meta);
    }
}
