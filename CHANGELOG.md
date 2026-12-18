# Journal des modifications

Toutes les évolutions notables de MG Planner sont notées ici.
Format inspiré de [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/), versions en [gestion sémantique](https://semver.org/lang/fr/).

## [1.2.0] - 2026-12-18

### Ajouté

- Couche IA optionnelle (Claude, d'Anthropic), branchée avec la clé API du cabinet. MG Planner reste la boîte à calcul ; l'IA lit ses résultats, les résume, les explique et propose, sans jamais les remplacer.
- Administration › Réglages, bloc « Intelligence artificielle (Claude) » : activer ou couper l'IA, clé API (chiffrée, jamais réaffichée : seuls ses 4 derniers caractères sont montrés), choix du modèle (Claude Sonnet 5.5 par défaut, Haiku 5.5 ou Opus 5.5), bouton « Tester la connexion », suppression de la clé, total des appels et des jetons du mois.
- Tableau de bord (associé, chef de mission, admin) : bloc « Assistant IA ». « Générer la synthèse » donne l'état de la campagne en quelques points et 3 actions prioritaires, à partir de la projection, des retards, des surcharges et des alertes ouvertes. La synthèse est gardée jusqu'à la prochaine analyse (6 h au plus), avec son heure de génération.
- « Demander à l'IA » : une question libre sur la planification, à laquelle l'IA répond uniquement à partir des données de MG Planner, avec le rappel que les chiffres font foi dans MG Planner.
- Fiche dossier, « Réaffecter » : si l'IA est activée, les personnes proposées par les règles sont classées et expliquées en une phrase chacune.
- Aide : gestes « Utiliser l'assistant IA » et « Activer l'IA (Claude) », deux nouvelles questions fréquentes.

### Sécurité

- Règle de confidentialité : vers l'IA ne partent que des données de planification déjà calculées. Les dossiers sont désignés par leur code (le nom de la société seulement si l'option « Envoyer les noms des dossiers à l'IA » est cochée, décochée par défaut), les personnes toujours par leur code collaborateur.
- L'IA ne peut proposer qu'une personne déjà jugée compatible par les règles. Si elle est coupée, sans clé, en erreur ou trop lente, les suggestions retombent sur les règles seules.
- Journal d'audit : activation, changement de clé (sans la clé), réglages, test de connexion et chaque appel à l'IA avec le modèle et les jetons consommés. La clé n'apparaît jamais dans les journaux.
- Appels à l'IA limités à 6 par minute et par personne.

## [1.1.1] - 2026-12-14

### Corrigé

- Un import laissé en file d'attente sans rien pour l'exécuter (serveur sans worker) restait « en attente » sans fin. L'import s'exécute désormais toujours directement, quel que soit le réglage de la file d'attente ; un import resté bloqué est signalé, avec « Lancer maintenant » (ou `php artisan mgp:lancer-imports` sur le serveur).

### Modifié

- L'écran d'un import en cours affiche une barre d'avancement (lot, lignes traitées) qui se met à jour seule, puis le rapport dès la fin, sans recharger la page.

## [1.1.0] - 2026-12-14

### Ajouté

- MG Planner s'installe comme une application sur téléphone, tablette et ordinateur : icône sur l'écran d'accueil, ouverture en plein écran, raccourcis Mon planning, Dossiers, Calendrier et Alertes. Bouton « Installer l'application » dans le menu du profil quand le navigateur le propose ; marche à suivre sur iPhone dans l'aide.
- Sans réseau, une page « Vous êtes hors ligne » remplace l'erreur du navigateur et se recharge seule au retour de la connexion.

### Sécurité

- Aucune page ni aucun dossier n'est gardé sur l'appareil : seuls les fichiers de l'interface (styles, scripts, polices, images) le sont.

## [1.0.0] - 2026-12-11

Première version de MG Planner, qui remplace l'ancienne application de planification du cabinet.

### Ajouté

- Connexion par e-mail ou code collaborateur, essais limités, mot de passe oublié par e-mail.
- Première connexion : changement du mot de passe provisoire obligatoire, avec règles de complexité.
- Tableau de bord : indicateurs, dossier en cours, prochain dossier, alertes, projection de fin de campagne.
- Planning global (Gantt) avec filtres, Mon planning, calendrier avec les jours fériés de la Martinique.
- Kanban : changement de statut par glisser-déposer (ou au clavier), dans le respect des règles de passage.
- Liste des dossiers avec filtres, tri et pagination ; fiche dossier complète (statut, dates, workflow fiscal, checklist des pièces, ventilation mensuelle, temps réels, intervenants, alertes, historique).
- Échéances et Répartition de la charge pour le chef de mission et l'associé.
- Planification intelligente par règles : retards, risques de dépassement, échéances proches, surcharges, projection de campagne et propositions de réaffectation.
- Administration : comptes, réglages de saison, statistiques, import Excel avec aperçu et rapport d'erreurs, exports CSV / Excel / PDF, exports programmés par e-mail, journal d'audit.
- Temps réels : saisie dans la fiche dossier et import CSV.
- Aide intégrée par rôle, FAQ, guide PDF téléchargeable et visite guidée à la première connexion.
- Page Nouveautés, avec le comparatif avec l'ancienne version.
- Mode sombre, menu repliable, affichage adapté à la tablette et au téléphone.

### Modifié

- Six statuts uniques remplacent les deux séries de statuts de l'ancienne application.
- La saison (dates, parts chef et associé, types de dossier, portefeuilles) se règle dans l'application.
- Les jours fériés suivent le calendrier de la Martinique (22 mai, 21 juillet, Pâques calculé chaque année).
- Les temps réels ne sont plus récupérés en se connectant automatiquement à Suite Expert.

### Sécurité

- Toutes les pages vérifient la connexion et le rôle.
- Plus aucun identifiant ni mot de passe écrit dans le code.
- Mots de passe provisoires différents pour chaque compte, à changer à la première connexion.
