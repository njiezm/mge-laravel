# Journal des modifications

Toutes les évolutions notables de MG Planner sont notées ici.
Format inspiré de [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/), versions en [gestion sémantique](https://semver.org/lang/fr/).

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
