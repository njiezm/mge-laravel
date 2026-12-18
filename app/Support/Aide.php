<?php

namespace App\Support;

use App\Enums\Role;

/**
 * Contenu de l'aide : guides par rôle, gestes clés, FAQ et étapes de la visite guidée.
 * Une seule source pour la page /aide, le guide PDF et la visite à la première connexion.
 */
class Aide
{
    /**
     * Guide de prise en main par rôle.
     *
     * @return array<string, array{titre: string, icone: string, intro: string, points: list<string>}>
     */
    public static function guides(): array
    {
        return [
            Role::Collaborateur->value => [
                'titre' => 'Collaborateur',
                'icone' => 'bi-person',
                'intro' => 'Vous traitez vos dossiers et tenez leur statut à jour. MG Planner vous dit par quoi commencer.',
                'points' => [
                    'Le tableau de bord affiche votre dossier en cours et le suivant, choisis selon l\'échéance.',
                    '« Mes dossiers » liste uniquement les dossiers où vous êtes affecté. Filtrez par statut, triez par échéance.',
                    'Changez le statut depuis la fiche dossier ou en glissant la carte dans le kanban.',
                    'Saisissez vos heures dans la fiche dossier, bloc « Temps réels ».',
                    'Cochez la checklist des pièces au fur et à mesure : l\'étape suivante du workflow en dépend.',
                    'Une alerte vous concerne ? Ouvrez-la, traitez le point puis levez-la.',
                ],
            ],
            Role::Chef->value => [
                'titre' => 'Chef de mission',
                'icone' => 'bi-person-badge',
                'intro' => 'Vous suivez l\'avancement de l\'équipe et la charge de chacun, et vous révisez les dossiers.',
                'points' => [
                    'Le planning global (Gantt) montre tous les dossiers ; filtrez par collaborateur, portefeuille ou statut.',
                    '« Échéances » regroupe les dossiers à rendre bientôt, avec ceux déjà en retard en tête.',
                    '« Répartition » compare la charge prévue de chaque collaborateur à sa capacité, mois par mois.',
                    'Depuis la fiche dossier, réaffectez un intervenant : MG Planner propose les personnes les moins chargées.',
                    'Ajustez la ventilation mensuelle des heures ; un écart important demande une justification.',
                    'Vous pouvez passer un dossier en « Revue associé » une fois votre revue terminée.',
                    'Si l\'IA est activée, l\'« Assistant IA » du tableau de bord résume la campagne et répond à vos questions de planification ; les chiffres de MG Planner font foi.',
                ],
            ],
            Role::Associe->value => [
                'titre' => 'Associé',
                'icone' => 'bi-briefcase',
                'intro' => 'Vous validez les dossiers et gardez une vue d\'ensemble de la campagne.',
                'points' => [
                    'La projection de fin de campagne, sur le tableau de bord, estime la date de fin au rythme actuel.',
                    'Le kanban, colonne « Revue associé », liste les dossiers qui attendent votre validation.',
                    'Passez un dossier en « Liasse envoyée » une fois la liasse partie : les alertes automatiques se ferment.',
                    '« Répartition » signale les mois où un collaborateur dépasse sa capacité.',
                    'Les alertes critiques (retard de plus de 7 jours, dépassement de 20 % des heures) apparaissent en premier.',
                    'Si l\'IA est activée, « Générer la synthèse » sur le tableau de bord donne l\'état de la campagne en quelques points et 3 actions prioritaires.',
                ],
            ],
            Role::Admin->value => [
                'titre' => 'Administrateur',
                'icone' => 'bi-shield-lock',
                'intro' => 'Vous gérez les comptes, la saison, l\'import des dossiers et les exports.',
                'points' => [
                    '« Comptes » : créez un compte, il reçoit un mot de passe provisoire à changer à la première connexion.',
                    '« Réglages de saison » : dates de début et de fin, part du chef et de l\'associé, types de dossier, portefeuilles.',
                    '« Import » : déposez le fichier Excel, vérifiez l\'aperçu et les erreurs, puis confirmez.',
                    '« Exports » : téléchargez en CSV, Excel ou PDF, ou programmez un envoi par e-mail.',
                    '« Journal d\'audit » : qui a changé quoi, et quand.',
                    '« Statistiques » : avancement, charge et retards de la campagne en graphiques.',
                    '« Réglages », bloc « Intelligence artificielle » : activez Claude avec la clé API Anthropic du cabinet, choisissez le modèle et ce qui part vers l\'IA.',
                ],
            ],
        ];
    }

    /**
     * Gestes clés, pas à pas.
     *
     * @return list<array{id: string, titre: string, icone: string, roles: list<string>, etapes: list<string>}>
     */
    public static function gestes(): array
    {
        $tous = array_map(fn (Role $r) => $r->value, Role::cases());
        $encadrement = [Role::Chef->value, Role::Associe->value, Role::Admin->value];

        return [
            [
                'id' => 'dossier-en-cours', 'titre' => 'Trouver mon dossier en cours', 'icone' => 'bi-lightning-charge', 'roles' => $tous,
                'etapes' => [
                    'Ouvrez le tableau de bord : le bloc « Mon dossier en cours » affiche le dossier à traiter maintenant.',
                    'Le bloc « Prochain dossier » indique le suivant, choisi selon l\'échéance la plus proche.',
                    'Sinon, tapez le code ou le nom du client dans la barre de recherche en haut de l\'écran.',
                ],
            ],
            [
                'id' => 'statut', 'titre' => 'Changer un statut', 'icone' => 'bi-arrow-left-right', 'roles' => $tous,
                'etapes' => [
                    'Ouvrez la fiche du dossier, puis cliquez sur « Changer le statut ».',
                    'Seuls les statuts possibles depuis le statut actuel sont proposés (par exemple, pas de « Liasse envoyée » directement depuis « Non traité »).',
                    'Le passage en « Revue associé » et en « Liasse envoyée » est réservé au chef, à l\'associé et à l\'admin.',
                    'Chaque changement est inscrit dans l\'historique du dossier.',
                ],
            ],
            [
                'id' => 'ventilation', 'titre' => 'Saisir la ventilation des heures', 'icone' => 'bi-table', 'roles' => $encadrement,
                'etapes' => [
                    'Dans la fiche dossier, bloc « Ventilation des heures », modifiez les heures par intervenant et par mois.',
                    'Les totaux se recalculent pendant la saisie.',
                    'Si l\'écart avec la ventilation précédente dépasse le seuil défini dans les réglages, indiquez une justification.',
                    'L\'onglet « Ventilation » de l\'historique garde l\'ancienne et la nouvelle valeur.',
                ],
            ],
            [
                'id' => 'alerte', 'titre' => 'Lever une alerte', 'icone' => 'bi-bell', 'roles' => $tous,
                'etapes' => [
                    'Ouvrez « Alertes » dans le menu, ou le bloc « Alertes » de la fiche dossier.',
                    'Traitez le point signalé (retard, dépassement d\'heures, échéance proche…).',
                    'Cliquez sur « Lever ». Une alerte de retard levée remet le dossier « En cours ».',
                    'Les alertes automatiques se ferment seules quand la situation redevient normale.',
                ],
            ],
            [
                'id' => 'gantt', 'titre' => 'Lire le Gantt', 'icone' => 'bi-bar-chart-steps', 'roles' => $tous,
                'etapes' => [
                    'Chaque barre est un dossier, de sa date de début à sa date de fin prévue.',
                    'La couleur suit le statut ; une barre rouge signale un retard.',
                    'La partie foncée de la barre montre l\'avancement estimé.',
                    'Les week-ends et les jours fériés de la Martinique sont grisés.',
                    'Passez la souris sur une barre (ou touchez-la) pour voir le détail ; changez l\'échelle avec Jour, Semaine ou Mois.',
                ],
            ],
            [
                'id' => 'kanban', 'titre' => 'Utiliser le kanban', 'icone' => 'bi-kanban', 'roles' => $tous,
                'etapes' => [
                    'Une colonne par statut, une carte par dossier.',
                    'Glissez une carte vers une autre colonne pour changer son statut.',
                    'Pendant le glisser, une colonne interdite (transition impossible ou réservée à l\'encadrement) s\'estompe.',
                    'Au clavier : bouton « Déplacer vers » sur chaque carte.',
                ],
            ],
            [
                'id' => 'reaffecter', 'titre' => 'Réaffecter un dossier', 'icone' => 'bi-person-gear', 'roles' => $encadrement,
                'etapes' => [
                    'Dans la fiche dossier, cliquez sur « Réaffecter ».',
                    'Choisissez le rôle à remplacer (collaborateur, chef ou associé).',
                    'MG Planner propose les personnes compatibles les moins chargées sur les mois du dossier ; cliquez sur une proposition ou choisissez quelqu\'un d\'autre.',
                    'Si l\'IA est activée, les propositions sont classées et expliquées en une phrase chacune. Seules les personnes retenues par les règles sont proposées.',
                    'La ventilation des heures est reportée sur la nouvelle personne.',
                ],
            ],
            [
                'id' => 'assistant-ia', 'titre' => 'Utiliser l\'assistant IA', 'icone' => 'bi-robot', 'roles' => $encadrement,
                'etapes' => [
                    'Sur le tableau de bord, bloc « Assistant IA » (visible si l\'administrateur a activé l\'IA).',
                    'Cliquez sur « Générer la synthèse » : l\'IA lit la projection, les retards, les surcharges et les alertes ouvertes calculés par MG Planner, puis donne quelques constats et 3 actions prioritaires.',
                    'La synthèse reste affichée (avec son heure de génération) jusqu\'à la prochaine analyse de planification, 6 heures au plus. « Régénérer la synthèse » la refait à la demande.',
                    '« Demander à l\'IA » : posez une question sur la planification (ex. « Qui a de la marge en avril ? »). L\'IA répond uniquement à partir des données de MG Planner.',
                    'Les chiffres font foi dans MG Planner : vérifiez une proposition dans Échéances, Répartition ou la fiche dossier avant d\'agir.',
                ],
            ],
            [
                'id' => 'regler-ia', 'titre' => 'Activer l\'IA (Claude)', 'icone' => 'bi-key', 'roles' => [Role::Admin->value],
                'etapes' => [
                    'Créez une clé API dans la console Anthropic du cabinet (console.anthropic.com, rubrique API Keys) et prévoyez un plafond de dépense.',
                    'Menu « Réglages », bloc « Intelligence artificielle (Claude) » : collez la clé, choisissez le modèle (Claude Sonnet 5.5 par défaut), cochez « Activer l\'IA » et enregistrez.',
                    'Cliquez sur « Tester la connexion » : MG Planner vérifie la clé et l\'accès au modèle, sans consommer de jetons.',
                    'La clé est chiffrée et n\'est plus jamais affichée (seulement ses 4 derniers caractères). Pour la changer, collez la nouvelle ; « Supprimer la clé » désactive l\'IA.',
                    'Par défaut, seuls les codes des dossiers et des collaborateurs partent vers l\'IA. Cochez « Envoyer les noms des dossiers à l\'IA » seulement si le cabinet l\'accepte.',
                    'Chaque appel est inscrit au journal d\'audit (modèle, jetons consommés) ; le total du mois s\'affiche dans le bloc des réglages.',
                ],
            ],
            [
                'id' => 'import', 'titre' => 'Importer un fichier Excel', 'icone' => 'bi-upload', 'roles' => [Role::Admin->value],
                'etapes' => [
                    'Menu « Import » : téléchargez au besoin le modèle vide pour repartir des bonnes colonnes.',
                    'Déposez votre fichier (.xlsx, .xls ou .csv). L\'ancien format Excel du cabinet est reconnu.',
                    'Vérifiez l\'aperçu : lignes valides, lignes en erreur avec la raison, collaborateurs inconnus.',
                    'Si des personnes sont inconnues, choisissez de créer leurs comptes ou de les ignorer, puis cliquez sur « Importer ». Le rapport final reste consultable.',
                    'Les gros fichiers sont traités par lots : l\'écran peut mettre une à deux minutes à répondre, ne le fermez pas.',
                ],
            ],
            [
                'id' => 'export', 'titre' => 'Lancer un export', 'icone' => 'bi-download', 'roles' => [Role::Admin->value],
                'etapes' => [
                    'Menu « Exports » : choisissez les données (dossiers, planning, charge, alertes, comptes) et le format (CSV, Excel, PDF).',
                    'Cliquez sur « Télécharger ».',
                    'Pour un envoi régulier, créez un export planifié : fréquence, heure et destinataires. Le bouton « Envoyer maintenant » (icône avion) permet de tester.',
                ],
            ],
        ];
    }

    /**
     * Questions fréquentes.
     *
     * @return list<array{q: string, r: string}>
     */
    public static function faq(): array
    {
        return [
            ['q' => 'J\'ai oublié mon mot de passe.', 'r' => 'Sur l\'écran de connexion, cliquez sur « Mot de passe oublié ». Vous recevez un lien par e-mail, valable 60 minutes.'],
            ['q' => 'Mon compte est bloqué après plusieurs essais.', 'r' => 'Après 5 essais en une minute, la connexion est suspendue un court instant. Patientez une minute puis réessayez.'],
            ['q' => 'Pourquoi je ne vois pas tous les dossiers ?', 'r' => 'Un collaborateur voit les dossiers où il est affecté. Le chef, l\'associé et l\'admin voient tout le cabinet.'],
            ['q' => 'Je ne peux pas passer un dossier en « Liasse envoyée ».', 'r' => 'Ce statut est réservé au chef de mission, à l\'associé et à l\'admin. Passez le dossier en revue et prévenez votre chef.'],
            ['q' => 'D\'où vient une alerte que je n\'ai pas créée ?', 'r' => 'MG Planner analyse les dossiers deux fois par jour (retard, dépassement d\'heures, échéance proche, surcharge) et crée les alertes utiles. Elles se ferment seules quand le problème disparaît.'],
            ['q' => 'Les jours fériés de la Martinique sont-ils pris en compte ?', 'r' => 'Oui : 22 mai, 21 juillet, lundi de Pâques, Ascension, Pentecôte et les fériés nationaux sont exclus des jours ouvrés, de la ventilation et du calcul de charge.'],
            ['q' => 'Comment sont récupérés mes temps passés ?', 'r' => 'Par saisie dans la fiche dossier, ou par import CSV fait par l\'admin. La connexion directe à Suite Expert n\'est pas encore active.'],
            ['q' => 'Que veut dire « planification intelligente » ?', 'r' => 'MG Planner applique des règles claires : jours ouvrés, capacité de chacun, échéances, rythme réel de la campagne. Il signale les risques et propose des réaffectations, sans rien décider à votre place.'],
            ['q' => 'Que fait l\'IA dans MG Planner ?', 'r' => 'C\'est une couche optionnelle (Claude, d\'Anthropic), activée par l\'administrateur. MG Planner reste la boîte à calcul : il compte les jours ouvrés, la charge, les échéances et projette la fin de campagne. L\'IA lit ces résultats, les résume, les explique et propose des priorités. Elle ne change aucun chiffre et ne propose jamais une personne que les règles jugent incompatible. Si elle est coupée ou indisponible, tout fonctionne comme avant.'],
            ['q' => 'Quelles données partent vers l\'IA ?', 'r' => 'Seulement les données de planification déjà calculées : statuts, dates, heures, charge, capacité, projection, alertes. Les dossiers sont désignés par leur code (le nom de la société seulement si l\'administrateur l\'a autorisé) et les personnes par leur code collaborateur, jamais par leur nom. Aucune pièce, aucun commentaire, aucun compte.'],
            ['q' => 'Puis-je installer MG Planner sur mon téléphone ou mon ordinateur ?', 'r' => 'Oui. Sur Android, Chrome ou Edge : menu de votre profil puis « Installer l\'application » (ou « Installer » dans le menu du navigateur). Sur iPhone et iPad : dans Safari, bouton Partager puis « Sur l\'écran d\'accueil ». MG Planner s\'ouvre alors en plein écran, comme une application. Il a toujours besoin du réseau : aucun dossier n\'est gardé sur l\'appareil.'],
            ['q' => 'Comment passer en mode sombre ?', 'r' => 'Bouton lune en haut à droite. Le choix est gardé sur cet appareil.'],
            ['q' => 'Comment revoir la visite guidée ?', 'r' => 'Menu de votre profil (en haut à droite) puis « Revoir la visite », ou bouton du même nom en haut de cette page.'],
        ];
    }

    /**
     * Étapes de la visite guidée pour un rôle. « cible » est un sélecteur CSS ;
     * si l'élément est absent ou masqué (mobile), l'étape s'affiche au centre.
     *
     * @return list<array{cible: ?string, titre: string, texte: string}>
     */
    public static function visite(Role $role): array
    {
        $etapes = [
            ['cible' => null, 'titre' => 'Bienvenue dans MG Planner', 'texte' => 'En une minute, voici où trouver l\'essentiel. Vous pouvez passer la visite à tout moment et la revoir depuis le menu de votre profil.'],
            ['cible' => '[data-visite="kpi"]', 'titre' => 'Vos indicateurs', 'texte' => 'Dossiers en cours, retards, échéances sous 7 jours et heures réalisées. Cliquez sur une tuile pour voir la liste correspondante.'],
        ];

        if ($role === Role::Collaborateur) {
            $etapes[] = ['cible' => '[data-visite="encours"]', 'titre' => 'Votre dossier en cours', 'texte' => 'Le dossier à traiter maintenant, puis le suivant. Ouvrez-le pour changer son statut, cocher la checklist ou saisir vos heures.'];
            $etapes[] = ['cible' => '[data-visite="nav-dossiers.index"]', 'titre' => 'Mes dossiers', 'texte' => 'Tous vos dossiers, avec filtres et tri par échéance.'];
            $etapes[] = ['cible' => '[data-visite="nav-kanban"]', 'titre' => 'Le kanban', 'texte' => 'Glissez une carte d\'une colonne à l\'autre pour changer le statut d\'un dossier.'];
        } elseif ($role === Role::Admin) {
            $etapes[] = ['cible' => '[data-visite="nav-admin.imports.index"]', 'titre' => 'Import des dossiers', 'texte' => 'Déposez le fichier Excel de la saison : aperçu, erreurs ligne par ligne, puis confirmation.'];
            $etapes[] = ['cible' => '[data-visite="nav-admin.reglages.edit"]', 'titre' => 'Réglages de saison', 'texte' => 'Dates de la saison, part du chef et de l\'associé, types de dossier et portefeuilles.'];
            $etapes[] = ['cible' => '[data-visite="nav-admin.exports.index"]', 'titre' => 'Exports', 'texte' => 'CSV, Excel ou PDF, à la demande ou envoyés par e-mail selon un calendrier.'];
        } else {
            $etapes[] = ['cible' => '[data-visite="nav-planning.global"]', 'titre' => 'Le planning global', 'texte' => 'Tous les dossiers sur un Gantt, avec les fériés de la Martinique grisés. Filtrez par collaborateur ou par statut.'];
            $etapes[] = ['cible' => '[data-visite="nav-echeances"]', 'titre' => 'Échéances', 'texte' => 'Les dossiers à rendre bientôt et ceux déjà en retard.'];
            $etapes[] = ['cible' => '[data-visite="nav-repartition"]', 'titre' => 'Répartition', 'texte' => 'La charge de chacun comparée à sa capacité, mois par mois. Les cases rouges signalent une surcharge.'];
        }

        $etapes[] = ['cible' => '[data-visite="nav-alertes.index"]', 'titre' => 'Les alertes', 'texte' => 'Retards, dépassements d\'heures et échéances proches, détectés automatiquement deux fois par jour.'];
        $etapes[] = ['cible' => '[data-visite="nav-aide"]', 'titre' => 'Besoin d\'aide ?', 'texte' => 'Guides par rôle, gestes pas à pas, FAQ et guide PDF. Les nouveautés de chaque version sont juste en dessous.'];

        return $etapes;
    }
}
