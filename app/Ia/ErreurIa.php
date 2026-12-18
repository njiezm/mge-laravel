<?php

namespace App\Ia;

use RuntimeException;

/**
 * Échec d'un appel à Claude, avec un message en français prêt à afficher.
 * Le message ne contient jamais la clé API.
 */
class ErreurIa extends RuntimeException
{
    public function __construct(public readonly string $type, string $message)
    {
        parent::__construct($message);
    }

    public static function nonConfiguree(): self
    {
        return new self('non_configuree', 'L\'IA n\'est pas activée, ou aucune clé API n\'est enregistrée (Administration › Réglages).');
    }

    public static function depuisStatut(int $statut): self
    {
        return match (true) {
            $statut === 401 => new self('cle_invalide', 'Clé API refusée par Anthropic : vérifiez-la dans Administration › Réglages (elle a peut-être été révoquée).'),
            $statut === 402 => new self('facturation', 'Anthropic refuse l\'appel pour un problème de facturation : vérifiez le crédit ou le moyen de paiement du compte Anthropic.'),
            $statut === 403 => new self('acces', 'Cette clé API n\'a pas accès à ce modèle ou à cette fonction. Essayez un autre modèle dans les réglages.'),
            $statut === 404 => new self('modele', 'Modèle introuvable pour ce compte Anthropic. Choisissez un autre modèle dans les réglages.'),
            $statut === 413 => new self('trop_gros', 'Trop de données à envoyer en une fois. Posez une question plus ciblée.'),
            $statut === 429 => new self('limite', 'Trop de demandes envoyées à l\'IA en peu de temps, ou plafond de dépense atteint. Réessayez dans une minute.'),
            $statut === 529 || $statut === 503 => new self('surcharge', 'Le service d\'IA est surchargé pour le moment. Réessayez dans quelques minutes.'),
            $statut >= 500 => new self('indisponible', 'Le service d\'IA ne répond pas correctement pour le moment. Réessayez plus tard.'),
            default => new self('requete', "L'appel à l'IA a été refusé (erreur {$statut}). Prévenez l'administrateur."),
        };
    }

    public static function delai(): self
    {
        return new self('delai', 'L\'IA a mis trop de temps à répondre ou n\'est pas joignable. Réessayez plus tard.');
    }

    public static function refus(): self
    {
        return new self('refus', 'L\'IA a refusé de répondre à cette demande. Reformulez-la.');
    }

    public static function reponseIllisible(): self
    {
        return new self('reponse', 'La réponse de l\'IA est incomplète ou illisible. Réessayez.');
    }
}
