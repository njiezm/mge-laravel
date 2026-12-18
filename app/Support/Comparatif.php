<?php

namespace App\Support;

/**
 * « Ce qui change par rapport à l'ancienne version » : tableau Avant / Maintenant,
 * vérifié contre le code de l'ancienne application (mgexp). Affiché dans /nouveautes ;
 * le README reprend le même tableau.
 */
class Comparatif
{
    /**
     * @return list<array{theme: string, icone: string, avant: string, maintenant: string}>
     */
    public static function lignes(): array
    {
        return [
            [
                'theme' => 'Accès aux pages', 'icone' => 'bi-shield-lock',
                'avant' => 'Une vingtaine de pages (exports, import, envoi d\'e-mails, création de comptes) s\'ouvraient sans être connecté.',
                'maintenant' => 'Chaque page vérifie la connexion et le rôle. Un collaborateur ne voit que ses dossiers ; Échéances, Répartition et Administration sont réservées.',
            ],
            [
                'theme' => 'Identifiants Suite Expert', 'icone' => 'bi-key',
                'avant' => 'Identifiant et mot de passe du compte Suite Expert écrits en clair dans le code.',
                'maintenant' => 'Aucun identifiant dans le code. S\'ils redeviennent utiles, ils seront rangés dans la configuration privée du serveur.',
            ],
            [
                'theme' => 'Mots de passe', 'icone' => 'bi-person-lock',
                'avant' => 'Comptes créés à l\'import avec le même mot de passe pour tous ; une page de test affichait l\'empreinte d\'un mot de passe.',
                'maintenant' => 'Mot de passe provisoire différent pour chaque compte, à changer à la première connexion : 12 caractères minimum avec majuscule, chiffre et symbole. Essais de connexion limités.',
            ],
            [
                'theme' => 'Statuts des dossiers', 'icone' => 'bi-arrow-left-right',
                'avant' => 'Deux séries de statuts coexistaient (« en cours / validé / en retard » et « en cours de traitement / revu… »), sans contrôle des passages.',
                'maintenant' => 'Six statuts uniques. Seuls les passages logiques sont proposés ; « Revue associé » et « Liasse envoyée » sont réservés au chef, à l\'associé et à l\'admin.',
            ],
            [
                'theme' => 'Saison', 'icone' => 'bi-sliders',
                'avant' => 'Mois de janvier à mai écrits dans le code (colonnes de ventilation fixes).',
                'maintenant' => 'Dates de saison, part du chef et de l\'associé, types de dossier et portefeuilles se règlent dans l\'écran « Réglages de saison ».',
            ],
            [
                'theme' => 'Jours fériés', 'icone' => 'bi-calendar-x',
                'avant' => 'Calendrier de métropole, Pâques parfois à une date approximative. Ni le 22 mai ni le 21 juillet.',
                'maintenant' => 'Calendrier de la Martinique : 22 mai, 21 juillet, Pâques, Ascension et Pentecôte calculés chaque année. Exclus des jours ouvrés, de la ventilation et de la charge.',
            ],
            [
                'theme' => 'Vues', 'icone' => 'bi-bar-chart-steps',
                'avant' => 'Un grand tableau et un calendrier.',
                'maintenant' => 'Tableau de bord, Gantt, Mon planning, calendrier, kanban par glisser-déposer, Échéances et Répartition de la charge.',
            ],
            [
                'theme' => 'Planification intelligente', 'icone' => 'bi-stars',
                'avant' => 'Dates calculées une fois, à l\'import.',
                'maintenant' => 'Deux fois par jour, MG Planner repère retards, dépassements d\'heures, échéances proches et surcharges ; il projette la fin de campagne et propose des réaffectations. Des règles claires, pas de boîte noire.',
            ],
            [
                'theme' => 'Intelligence artificielle', 'icone' => 'bi-robot',
                'avant' => 'Aucune.',
                'maintenant' => 'Couche IA optionnelle (Claude, avec la clé API du cabinet) : synthèse de campagne, question libre et suggestions de réaffectation expliquées. Elle s\'appuie sur les calculs de MG Planner sans les remplacer ; codes seulement, jamais les noms des personnes.',
            ],
            [
                'theme' => 'Traçabilité et exports', 'icone' => 'bi-journal-text',
                'avant' => 'Pas d\'historique des modifications ; exports à lancer à la main.',
                'maintenant' => 'Journal d\'audit (qui, quoi, quand) et historique de la ventilation. Exports CSV, Excel ou PDF, et envois programmés par e-mail.',
            ],
            [
                'theme' => 'Import Excel', 'icone' => 'bi-upload',
                'avant' => 'Enregistrement direct, erreurs notées dans des fichiers techniques sur le serveur.',
                'maintenant' => 'Aperçu avant import, erreurs ligne par ligne, comptes manquants créés seulement sur confirmation, modèle vide à télécharger, gros fichiers traités par lots.',
            ],
            [
                'theme' => 'Temps réels', 'icone' => 'bi-stopwatch',
                'avant' => 'Récupérés en se connectant automatiquement à Suite Expert avec un compte partagé (copie de pages web, fragile).',
                'maintenant' => 'Saisie dans la fiche dossier ou import d\'un fichier CSV. Un connecteur Suite Expert propre pourra être branché plus tard.',
            ],
            [
                'theme' => 'Confort', 'icone' => 'bi-moon-stars',
                'avant' => 'Affichage clair uniquement, quelques ajustements pour petits écrans.',
                'maintenant' => 'Mode sombre, menu repliable, utilisable sur tablette et téléphone, navigation au clavier.',
            ],
            [
                'theme' => 'Aide', 'icone' => 'bi-life-preserver',
                'avant' => 'Pas d\'aide dans l\'application.',
                'maintenant' => 'Visite guidée à la première connexion, aide par rôle, FAQ, guide PDF et page Nouveautés.',
            ],
            [
                'theme' => 'Fiabilité', 'icone' => 'bi-check2-circle',
                'avant' => 'Aucun test automatique.',
                'maintenant' => 'Tests automatiques (connexion, droits, statuts, import, fériés, retards, exports) à lancer avant chaque mise en ligne.',
            ],
        ];
    }
}
