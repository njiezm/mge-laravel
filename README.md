# MG Planner

Outil de planification des dossiers du cabinet **MG Expertise** (Martinique) : qui traite quel dossier, pour quand, avec quelle charge, et où en est la campagne fiscale.

MG Planner fait de la **planification intelligente par règles** : jours ouvrés (fériés de la Martinique exclus), capacité de chacun, échéances et rythme réel de la campagne. Il signale les risques et propose des réaffectations, sans décider à la place de l'équipe.

Une **couche IA optionnelle** (Claude, avec la clé API Anthropic du cabinet) vient en complément : MG Planner reste la boîte à calcul, Claude lit ses résultats, les résume, les explique et propose des priorités, sans jamais les remplacer (voir « Couche IA (Claude) »).

Laravel 12 · PHP 8.3 · PostgreSQL · Blade · Bootstrap 5.3 (thème maison aux couleurs MG Expertise) · FullCalendar · Frappe Gantt (MIT) · Chart.js.

## Sommaire

1. [Installation locale](#installation-locale)
2. [Démo](#démo)
3. [Données réelles MG Expertise](#données-réelles-mg-expertise)
4. [Structure du code](#structure-du-code)
5. [Planification](#planification)
   - [Couche IA (Claude)](#couche-ia-claude)
6. [File d'attente, tâches planifiées et e-mails](#file-dattente-tâches-planifiées-et-e-mails)
7. [Application installable (PWA)](#application-installable-pwa)
8. [Mise en production](#mise-en-production)
9. [Reprise des données de l'ancienne app](#reprise-des-données-de-lancienne-app)
10. [Ce qui change par rapport à l'ancienne version](#ce-qui-change-par-rapport-à-lancienne-version)
11. [Tests](#tests)
12. [Ce qui ne doit jamais être versionné](#ce-qui-ne-doit-jamais-être-versionné)

## Installation locale

Prérequis : PHP 8.3 avec `pdo_pgsql`, Composer, Node 20+, PostgreSQL 15+.

```bash
composer install
cp .env.example .env
php artisan key:generate
# Renseigner DB_PASSWORD dans .env, puis créer les bases :
#   CREATE DATABASE mg_planner;  CREATE DATABASE mg_planner_test;
php artisan migrate --seed        # en local : jeu de démonstration fictif
npm install
npm run build                     # ou « npm run dev » pendant le développement
```

Adresse locale : **http://mg-planner.test** (hôte virtuel Laragon). Sans hôte virtuel : `php artisan serve --port=8096` puis http://127.0.0.1:8096.

> Pendant le développement, ne lancez pas `php artisan config:cache` : les tests liraient alors la configuration en cache (et donc la base de développement).

## Démo

`php artisan migrate:fresh --seed` (en environnement `local`) crée le **Cabinet Démo** : 10 collaborateurs fictifs, environ 120 dossiers sur une saison « glissante » (elle commence environ neuf semaines avant la date du seed, pour que la démo ait toujours des dossiers en cours, en retard et à venir), des temps réalisés, des alertes et un historique. **Aucune donnée réelle.**

Comptes de démonstration (un par rôle) :

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | `admin@cabinet-demo.test` | `Demo-Admin-2026!` |
| Associé | `associe@cabinet-demo.test` | `Demo-Associe-2026!` |
| Chef de mission | `chef@cabinet-demo.test` | `Demo-Chef-2026!` |
| Collaborateur | `collaborateur@cabinet-demo.test` | `Demo-Collab-2026!` |

À la première arrivée sur le tableau de bord, une visite guidée adaptée au rôle se lance. Elle se revoit depuis le menu du profil ou la page Aide.

Ces mots de passe sont publics : **ne jamais lancer le DemoSeeder sur un serveur accessible avec de vraies données**, et changer ces comptes sur une démo en ligne.

## Données réelles MG Expertise

Les vraies données n'entrent jamais dans le dépôt.

1. **Comptes et réglages** : déposer le fichier privé `storage/app/private/mg-expertise.json` (ignoré par git), puis :
   ```bash
   php artisan db:seed --class=MgExpertiseSeeder
   ```
   Le seeder s'arrête proprement si le fichier est absent. Il enregistre les réglages de saison (10/01 → 15/05 par défaut) et crée les comptes. **Aucun mot de passe n'est repris** : chaque nouveau compte reçoit un mot de passe provisoire aléatoire, à changer à la première connexion. La liste est écrite dans `storage/app/private/mg-expertise-mots-de-passe.txt` (ignoré par git) : la transmettre individuellement puis la supprimer. Relancer le seeder ne touche pas aux mots de passe déjà choisis.

   Format du fichier :
   ```json
   {
     "cabinet_nom": "MG Expertise",
     "reglages": {
       "saison_debut_mm_jj": "01-10", "saison_fin_mm_jj": "05-15",
       "part_chef": 0.20, "part_associe": 0.10, "heures_par_jour": 7,
       "types_dossier": ["Liasse IS", "BNC"], "portefeuilles": []
     },
     "comptes": [
       { "code": "ABC", "nom": "Nom", "prenom": "Prénom", "email": "prenom.nom@exemple.fr", "role": "Collaborateur", "actif": true, "temps_travail": 100 }
     ]
   }
   ```
   `role` accepte `admin`, `associe`, `Chef de mission` (ou `chef`, `cdm`) et `Collaborateur`.

2. **Dossiers** : Administration › Import. Déposer le fichier Excel de la saison (l'ancien format du cabinet est reconnu : « N°Dossier », « Nom Société », « Collab 2025 », « CDM 2025 »…). Un **modèle vide** est téléchargeable sur la même page. L'import montre un aperçu, les erreurs ligne par ligne, et ne crée les comptes inconnus que sur confirmation.

## Structure du code

```
app/
  Enums/            Rôles, statuts (avec transitions autorisées), étapes du workflow, alertes
  Models/           User, Dossier, Affectation, Ventilation (+ historique), TempsRealise,
                    ChecklistItem, Alerte, AuditLog, ExportPlanifie, Import, Reglage
  Planification/    Règles : JoursFeriesMartinique, CalendrierOuvre, DetecteurRisques,
                    AnalyseCharge, ProjectionCampagne, MoteurPlanification
    Contrats/       SuggestionProvider (point d'extension), Suggestion, Risque
    Regles/         RegleSuggestionProvider (implémentation par règles)
    Ia/             ClaudeSuggestionProvider (classe et explique les suggestions des règles)
  Ia/               Couche IA : ReglagesIa (clé chiffrée), ClientClaude (API Messages, journal),
                    Pseudonymiseur (codes au lieu des noms), ContexteCampagne (indicateurs envoyés),
                    AssistantCampagne (synthèse en cache, question libre), ErreurIa
  Temps/            TempsProvider : SaisieTempsProvider (actif), SuiteExpertProvider (désactivé)
  Import/           Lecture Excel/CSV, correspondance des en-têtes, analyse, exécution par lots
  Exports/          Jeux de données et formats CSV / XLSX / PDF
  Reprise/          Lecture d'un dump MySQL de l'ancienne application
  Services/         ServiceDossier, PlanificateurDossier, Journal (audit), MotDePasse
  Support/          Reglages (saison en base), Aide (contenu de l'aide et de la visite),
                    Comparatif, Changelog, helpers (heures(), date_fr())
  Http/             Contrôleurs fins, FormRequests, Policies, middleware de rôle
resources/
  scss/             Thème maison : variables, thème clair/sombre, layout, composants, pages
  js/               app.js (commun), visite.js (visite guidée), pages/* (Gantt, kanban…)
  views/            Blade : layouts, composants, pages, aide, PDF, e-mails
database/seeders/   DemoSeeder (fictif), MgExpertiseSeeder (fichier privé)
CHANGELOG.md        Journal des versions, affiché dans la page Nouveautés
```

Rôles : **collaborateur** (ses dossiers), **chef de mission** et **associé** (tout le cabinet, Échéances, Répartition, validations), **administrateur** (tout + Administration).

## Planification

- **Retard** : échéance (ou fin prévue) dépassée sans liasse envoyée ; critique au-delà de 7 jours.
- **Dépassement** : heures réalisées > heures prévues ; critique à 120 %. **Risque de dépassement** : 90 % des heures consommées (réglable) pour un statut encore peu avancé.
- **Échéance proche** : sous 7 jours (réglable) avec un statut peu avancé ; critique à 2 jours.
- **Surcharge** : charge ventilée d'un mois supérieure à la capacité (jours ouvrés hors fériés de la Martinique × heures par jour × temps de travail).
- **Projection** : avancement pondéré par les heures, rythme par jour ouvré, date de fin estimée et écart avec la fin de saison.
- **Réaffectation** : `SuggestionProvider` (interface dans `app/Planification/Contrats`). `RegleSuggestionProvider` propose les personnes compatibles les moins chargées. Avec `PLANIFICATION_SUGGESTIONS=auto` (défaut), `ClaudeSuggestionProvider` part de ces candidats et, si l'IA est activée, les fait classer et expliquer par Claude ; sinon il renvoie les règles telles quelles. `PLANIFICATION_SUGGESTIONS=regles` force les règles seules. Un autre moteur s'ajoute dans `config/planification.php`.

L'analyse tourne deux fois par jour (06:30 et 13:00) et à la demande (Administration › Réglages, ou `php artisan planification:analyser`). Les alertes sont dédoublonnées et se ferment seules quand le problème disparaît.

### Couche IA (Claude)

**Principe : MG Planner calcule, Claude explique.** Les règles ci-dessus restent la référence. Claude reçoit uniquement des indicateurs déjà calculés et ne fait que les résumer, les classer et proposer. Tout est désactivé tant que l'admin n'a pas activé l'IA et enregistré une clé.

| Fonction | Où | Qui | Ce que fait Claude |
|---|---|---|---|
| Réglages | Administration › Réglages, bloc « Intelligence artificielle » (`/admin/reglages#ia`) | admin | — |
| Suggestions de réaffectation expliquées | Fiche dossier › Réaffecter | chef, associé, admin | Classe les candidats **retenus par les règles** et explique chaque place en une ou deux phrases. Un code hors liste est ignoré. |
| Synthèse de campagne | Tableau de bord, bloc « Assistant IA » (bouton « Générer la synthèse ») | chef, associé, admin | 3 à 6 constats + 3 actions prioritaires, à partir de la projection, des retards, des échéances à 14 jours, de la charge, des surcharges et des alertes ouvertes. |
| Question libre | Tableau de bord, « Demander à l'IA » | chef, associé, admin | Répond à partir des mêmes données seulement, en 10 lignes au plus. |

- **Réglages** (table `reglages`, clés `ia_*`) : activation ; clé API chiffrée avec `Crypt` (donc avec `APP_KEY`, et jamais réaffichée : seuls ses 4 derniers caractères sont montrés ; champ vide = clé conservée ; bouton de suppression) ; modèle (`claude-sonnet-5-5` par défaut, `claude-haiku-5-5`, `claude-opus-5-5`, liste dans `config/ia.php`) ; « Tester la connexion » (API Models, ne consomme pas de jetons) ; option « Envoyer les noms des dossiers à l'IA », décochée par défaut. **Si `APP_KEY` change, la clé est illisible : la ressaisir.**
- **Confidentialité** (`app/Ia/Pseudonymiseur.php`) : un dossier part sous son code (ou `D` + identifiant), le nom de la société seulement si l'option est cochée ; une personne part toujours sous son code collaborateur (ou `P` + identifiant), jamais son nom ni son e-mail. Pas de pièces, commentaires, checklists, comptes. Les messages des alertes ne sont pas envoyés (seulement type, niveau, codes).
- **Appel** (`app/Ia/ClientClaude.php`) : API Messages via le client HTTP de Laravel (pas de SDK), en-têtes `x-api-key` et `anthropic-version: 2026-10-21`, sortie JSON structurée (`output_config.format`) pour les suggestions et la synthèse, effort `low` (suggestions, question) ou `medium` (synthèse). Pour Sonnet 5.5 et Opus 5.5, repli serveur activé (`fallbacks: "default"`, bêta `server-side-fallback-2026-07-01`) si le modèle refuse de répondre. Délais : 12 s pour les suggestions, 45 s pour la synthèse et la question (`config/ia.php`). Erreurs 401, 402, 403, 404, 429, 5xx, 529 et délai dépassé traduites en messages clairs.
- **Repli** : IA coupée, sans clé, en erreur ou trop lente → suggestions par les règles seules, sans message bloquant. La synthèse et la question affichent l'erreur.
- **Cache** : la synthèse est gardée 6 h et effacée à chaque analyse (`MoteurPlanification::analyser`) ou changement des réglages IA. Afficher le tableau de bord n'appelle jamais l'IA.
- **Journal d'audit** : `ia_activation`, `ia_cle` (sans la clé), `ia_reglages`, `ia_test`, et `ia_appel` pour chaque appel (usage, modèle, jetons d'entrée et de sortie, durée, résultat). Le bloc des réglages affiche le total du mois. Appels limités à 6 par minute et par personne (`throttle:ia`).

Mise en route en production : aucune migration (les réglages IA utilisent la table `reglages`). Mettre `PLANIFICATION_SUGGESTIONS=auto` dans `.env` (ou supprimer la ligne), `php artisan config:cache`, puis Administration › Réglages › Intelligence artificielle : coller la clé, cocher « Activer l'IA », enregistrer et « Tester la connexion ». Côté Anthropic, prévoir un plafond de dépense mensuel sur le compte.

**Temps réels** : saisie dans la fiche dossier ou import CSV (`code_dossier;code_collaborateur;date;heures;commentaire`). Le connecteur Suite Expert (`app/Temps/SuiteExpertProvider.php`) est **désactivé** : l'ancienne récupération par connexion automatique au site n'a pas été reprise. Ses éventuels identifiants se liraient uniquement dans `.env` (`SUITE_EXPERT_*`), jamais dans le code.

## File d'attente, tâches planifiées et e-mails

- **File d'attente : `QUEUE_CONNECTION=sync` par défaut (et si la variable manque, `config/queue.php`).** C'est le réglage à garder sur o2switch, qui n'a pas de worker. Pas de worker à faire tourner : l'import s'exécute dans la requête, par lots de 200 lignes (une transaction par lot, `config/mgp.php`). Au-delà de 1 500 lignes, l'écran prévient que le traitement peut prendre quelques minutes. Si la requête est coupée, les lots déjà traités restent enregistrés ; relancer le même fichier termine le travail (les dossiers sont mis à jour par code, jamais dupliqués).
- **Option** : `QUEUE_CONNECTION=database` + un worker permanent (`php artisan queue:work --tries=1 --timeout=600`, via Supervisor ou systemd). L'import passe alors en arrière-plan et la page affiche sa progression, mise à jour toutes les deux secondes.
- **L'import des dossiers s'exécute toujours dans la requête**, quel que soit `QUEUE_CONNECTION` (o2switch n'a pas de worker) : le fichier annuel MG Expertise, 514 dossiers, prend une quinzaine de secondes.
- **Import bloqué** (resté en attente, par exemple lancé par une version précédente, ou en cours sans nouveau lot depuis dix minutes) : l'écran de l'import le signale et propose « Lancer maintenant ». En SSH : `php artisan mgp:lancer-imports` (ou `mgp:lancer-imports 3` pour l'import n° 3).
- **Tâches planifiées** (analyse 2×/jour, exports programmés toutes les 5 minutes) : une seule ligne cron sur le serveur :
  ```
  * * * * * cd /chemin/vers/mg-planner && php artisan schedule:run >> /dev/null 2>&1
  ```
- **E-mails** (mot de passe oublié, exports programmés) : renseigner `MAIL_*` dans `.env`. En local, `MAIL_MAILER=log` écrit les e-mails dans `storage/logs`.

## Application installable (PWA)

MG Planner s'installe comme une application (Chrome, Edge, Android ; sur iPhone, Safari puis « Sur l'écran d'accueil ») :

- `public/manifest.webmanifest` : nom, couleurs de la charte, icônes `public/images/pwa` (tirées de `images/brand/favicon-512.png` ; les versions « maskable » réduisent le monogramme pour la zone de sécurité d'Android) et raccourcis Mon planning, Dossiers, Calendrier, Alertes ;
- `public/sw.js` : le service worker, enregistré par `resources/js/app.js`. Il garde **seulement** les fichiers de l'interface (`/build/assets`, servis du cache car leur nom porte une empreinte ; images et manifeste, rafraîchis en arrière-plan) et la page `/hors-ligne`, affichée quand le réseau manque. **Les pages ne sont jamais gardées** : elles contiennent les dossiers des clients, et un appareil peut être partagé ;
- le menu du profil affiche « Installer l'application » quand le navigateur le propose (`beforeinstallprompt`), et la FAQ de l'aide explique la marche à suivre sur iPhone ;
- `public/.htaccess` sert le manifeste en `application/manifest+json` et le service worker sans cache HTTP.

Un service worker exige HTTPS : sur `http://mg-planner.test`, le site marche sans lui (ou activer le SSL de Laragon). Changer `VERSION` dans `sw.js` quand la liste `PRECHARGE` change, pour effacer l'ancien cache.

## Mise en production

1. Serveur PHP 8.3 (`pdo_pgsql`, `intl`, `gd`, `zip`, `mbstring`), PostgreSQL, HTTPS obligatoire.
2. `.env` : `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` en https, base, `MAIL_*`, `SESSION_SECURE_COOKIE=true`.
3. Déploiement :
   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan key:generate          # première fois seulement
   php artisan migrate --force
   npm ci && npm run build
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
4. Données : `php artisan db:seed --class=MgExpertiseSeeder` (fichier privé), puis import Excel des dossiers.
5. Cron `schedule:run` (ci-dessus). En production, les mots de passe sont aussi vérifiés contre les fuites connues.
6. Sauvegardes : base PostgreSQL et `storage/app/private`.

## Reprise des données de l'ancienne app

Commande qui lit un **dump MySQL** de l'ancienne application (sans avoir besoin de MySQL) :

```bash
php artisan mgp:reprise-ancienne-app chemin/vers/dump.sql --simulation   # analyse seule
php artisan mgp:reprise-ancienne-app chemin/vers/dump.sql --annee=2025
```

Tables lues : `utilisateurs`, `dossiers`, `affectation`, `ventilation` (colonnes janvier à mai, rattachées à l'année `--annee`). Le préfixe « CODE - » des noms de clients est retiré. **Les mots de passe ne sont jamais repris** : provisoires aléatoires, écrits dans `storage/app/private/reprise-mots-de-passe-*.txt`, changement obligatoire.

Correspondance des statuts (y compris ceux d'`actions.php`, qui écrivait « validé » en Latin-1 ; l'encodage est corrigé à la lecture) :

| Ancien statut | Nouveau statut |
|---|---|
| `non_traite`, vide | Non traité |
| `en_cours_traitement`, `en cours` (actions.php) | En cours |
| `revu_en_cours` | Revue en cours |
| `revu_associe` | Revue associé |
| `liasse_envoyee`, `validé` (actions.php) | Liasse envoyée |
| `declarer_en_retard`, `en retard` (actions.php) | En retard |
| autre valeur inconnue | Non traité (listée par `--simulation`) |

Lancer d'abord avec `--simulation` : la commande affiche le nombre de lignes par table et la correspondance des statuts trouvés.

## Ce qui change par rapport à l'ancienne version

Même tableau que la page **Nouveautés** de l'application (source : `app/Support/Comparatif.php`), vérifié contre le code de l'ancienne application.

| Sujet | Avant | Maintenant |
|---|---|---|
| **Accès aux pages** | Une vingtaine de pages (exports, import, envoi d'e-mails, création de comptes) s'ouvraient sans être connecté. | Chaque page vérifie la connexion et le rôle. Un collaborateur ne voit que ses dossiers ; Échéances, Répartition et Administration sont réservées. |
| **Identifiants Suite Expert** | Identifiant et mot de passe du compte Suite Expert écrits en clair dans le code. | Aucun identifiant dans le code. S'ils redeviennent utiles, ils seront rangés dans la configuration privée du serveur. |
| **Mots de passe** | Comptes créés à l'import avec le même mot de passe pour tous ; une page de test affichait l'empreinte d'un mot de passe. | Mot de passe provisoire différent pour chaque compte, à changer à la première connexion : 12 caractères minimum avec majuscule, chiffre et symbole. Essais de connexion limités. |
| **Statuts des dossiers** | Deux séries de statuts coexistaient (« en cours / validé / en retard » et « en cours de traitement / revu… »), sans contrôle des passages. | Six statuts uniques. Seuls les passages logiques sont proposés ; « Revue associé » et « Liasse envoyée » sont réservés au chef, à l'associé et à l'admin. |
| **Saison** | Mois de janvier à mai écrits dans le code (colonnes de ventilation fixes). | Dates de saison, part du chef et de l'associé, types de dossier et portefeuilles se règlent dans l'écran « Réglages de saison ». |
| **Jours fériés** | Calendrier de métropole, Pâques parfois à une date approximative. Ni le 22 mai ni le 21 juillet. | Calendrier de la Martinique : 22 mai, 21 juillet, Pâques, Ascension et Pentecôte calculés chaque année. Exclus des jours ouvrés, de la ventilation et de la charge. |
| **Vues** | Un grand tableau et un calendrier. | Tableau de bord, Gantt, Mon planning, calendrier, kanban par glisser-déposer, Échéances et Répartition de la charge. |
| **Planification intelligente** | Dates calculées une fois, à l'import. | Deux fois par jour, MG Planner repère retards, dépassements d'heures, échéances proches et surcharges ; il projette la fin de campagne et propose des réaffectations. Des règles claires, pas de boîte noire. |
| **Intelligence artificielle** | Aucune. | Couche IA optionnelle (Claude, avec la clé API du cabinet) : synthèse de campagne, question libre et suggestions de réaffectation expliquées. Elle s'appuie sur les calculs de MG Planner sans les remplacer ; codes seulement, jamais les noms des personnes. |
| **Traçabilité et exports** | Pas d'historique des modifications ; exports à lancer à la main. | Journal d'audit (qui, quoi, quand) et historique de la ventilation. Exports CSV, Excel ou PDF, et envois programmés par e-mail. |
| **Import Excel** | Enregistrement direct, erreurs notées dans des fichiers techniques sur le serveur. | Aperçu avant import, erreurs ligne par ligne, comptes manquants créés seulement sur confirmation, modèle vide à télécharger, gros fichiers traités par lots. |
| **Temps réels** | Récupérés en se connectant automatiquement à Suite Expert avec un compte partagé (copie de pages web, fragile). | Saisie dans la fiche dossier ou import d'un fichier CSV. Un connecteur Suite Expert propre pourra être branché plus tard. |
| **Confort** | Affichage clair uniquement, quelques ajustements pour petits écrans. | Mode sombre, menu repliable, utilisable sur tablette et téléphone, navigation au clavier. |
| **Aide** | Pas d'aide dans l'application. | Visite guidée à la première connexion, aide par rôle, FAQ, guide PDF et page Nouveautés. |
| **Fiabilité** | Aucun test automatique. | Tests automatiques (connexion, droits, statuts, import, fériés, retards, exports) à lancer avant chaque mise en ligne. |

## Tests

```bash
php artisan test
```

Base dédiée `mg_planner_test` (PostgreSQL, voir `phpunit.xml`). Couverture : connexion (e-mail ou code, limitation des essais, compte désactivé), première connexion et politique de mot de passe, accès par rôle (un collaborateur ne voit ni Échéances, ni Répartition, ni Administration, ni les dossiers des autres), transitions de statut, import avec lignes invalides et par lots, jours fériés (22 mai, 21 juillet, lundi de Pâques, Ascension, Pentecôte), retards, dépassements et projection, exports CSV / XLSX / PDF et envoi programmé, aide, visite guidée et point « nouveau », seeder MG Expertise, couche IA (clé chiffrée et masquée, repli sur les règles en cas d'erreur ou de délai, aucune personne hors règles, pseudonymisation, synthèse en cache, droits par rôle ; l'API Anthropic est simulée avec `Http::fake`, aucun appel réel).

## Ce qui ne doit jamais être versionné

Le `.gitignore` les exclut ; vérifier avant tout `git add` :

- `.env` (mots de passe de la base, du serveur d'e-mails, éventuels identifiants Suite Expert) ;
- `storage/app/private/*` : `mg-expertise.json`, listes de mots de passe provisoires, fichiers importés ;
- tout fichier de données : `*.xlsx`, `*.xls`, `*.csv`, `*.ods`, dumps `*.sql`, `*.dump`, `*.bak` ;
- en particulier `dataset2022.xlsx` de l'ancien projet (vraies données clients), jamais copié ici.

Le dépôt n'a pas de remote : le choix d'un hébergement privé reste à faire.
