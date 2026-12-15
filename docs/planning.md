# Planning

## Dates

| Étape | Quand | Objectif |
|---|---|---|
| Début du projet | **23 nov.** | |
| **P0 - Plan** | 23 nov. → 3 déc. | Choisir les technos, les services et s'organiser |
| Soutenance Plan | **3 déc.** | |
| **P1 - MVP** | 4 → 14 déc. | Workflow Google avec une condition et deux REActions, ~4 points de features |
| Soutenance MVP | **15 déc.** | |
| **P2** | 15 → 21 déc. | OIDC, données entre étapes, Microsoft et Spotify, catalogue et builder complet, APK |
| **P3** | 22 déc. → 4 janv. | GitHub, Discord, mobile complet, déploiement automatique (fêtes : rythme réduit) |
| **P4** | 5 → 11 janv. | Sécurité, RGPD, traductions, accessibilité, démo à 4 REActions |
| **P5** | 12 → 17 janv. | Finitions, doc, tests, post-mortem |
| Rendu | **17 janv.** | |
| Soutenance finale | **20 janv.** | |

## Services

| Service | Actions | REActions |
|---|---|---|
| Spotify | Musique d'humeur écoutée | Lancer la musique d'humeur |
| Google | Mail reçu le week-end | Préparer un brouillon, bloquer un créneau |
| Microsoft | Avalanche de mails, tâche To Do en retard | Réponse automatique, créer une tâche To Do |
| GitHub | Issue urgente ouverte, PR en attente de relecture | Commenter l'issue, créer une issue |
| Discord | Mot-clé posté dans un salon | Envoyer un message |

5 services en OAuth2, 7 Actions + 8 REActions = 15 (minimum demandé : 5 services, 10 Actions + REActions).

## AREA

| AREA | Action | Condition | REActions |
|---|---|---|---|
| Démo MVP | Mail reçu le week-end (Google) | Expéditeur important | Brouillon + créneau Calendar, sinon brouillon |
| Relecture oubliée | PR en attente de relecture (GitHub) | – | Message Discord |
| Issue depuis Discord | Mot-clé `!issue` posté (Discord) | – | Créer une issue (GitHub) |
| Trop de mails | Avalanche de mails (Microsoft) | – | Réponse automatique (Microsoft) |
| Tâche oubliée | Tâche To Do en retard (Microsoft) | – | Message Discord |
| Musique d'humeur | Musique d'humeur écoutée (Spotify) | – | Lancer la musique d'humeur (Spotify) |
| Démo finale | Issue urgente ouverte (GitHub) | Label `bug` | Commenter l'issue + message Discord + tâche To Do + créneau Calendar, sinon commenter l'issue |

## Features (10 points, minimum 8)

| Feature | Points | Responsable | Pourquoi on la prend | Quand |
|---|---|---|---|---|
| ENG-ADR | 1 | Mathieu | Garder la trace de chaque décision et de ses changements | P1 → P5 |
| SEC-CRYPTO | 2 | Gabriel | Les tokens OAuth donnent accès aux comptes : ils doivent être chiffrés | P1 |
| SYS-SECRETS | 1 | Pierre | 5 apps OAuth = beaucoup de clés à garder hors du dépôt | P1 |
| ENG-RETRY | 2 | Gabriel | Les API externes tombent : réessayer sans lancer deux fois la même REAction | P2 |
| SEC-AUTH | 2 | Mathieu | Apprendre à protéger la connexion (limites de tentatives, mots de passe) | P4 |
| SEC-GDPR | 2 | Pierre | On stocke des données perso et des accès à des comptes tiers | P4 |

Au MVP : ENG-ADR + SEC-CRYPTO + SYS-SECRETS = 4 points avancés (1/3 demandé).

## État au MVP (15 déc.)

| Membre | Fait | Reporté en P2 |
|---|---|---|
| Mathieu | B01, B02, B03, B04, B06, B08 (3 ADR), commande `workflows:run` pour lancer la démo | B05, B16 |
| Gabriel | D01, D02, D03, D04, D05, D06, D07, D08 | – |
| Pierre | P02, P03, P04 | – |
| Hugo | F01, F03, F04, F05, F06a | F06b |

Features au MVP : ENG-ADR (3 ADR), SEC-CRYPTO (tokens chiffrés, rotation de clé), SYS-SECRETS (`.env.example`, scan des secrets en CI) = 4 points.

## Changements depuis la soutenance Plan

En avance l'APK construit par Compose (D06) et les réessais (D08) étaient prévus en P2 et P4. Ils sont faits au MVP parce que Gabriel a monté l'infrastructure d'un bloc: Compose, CI, modèle de données et jobs.

En retard le moteur exécute le workflow de démo (condition à deux branches, puis les REActions dans l'ordre), mais deux morceaux manquent pour qu'il tourne tout seul :
- l'API des workflows (B16, nouvelle tâche) : la page Workflows garde donc sa liste dans la page, en attendant F06b ;
- le planificateur qui vérifie les Actions (B05, passé de P1 à P2) : à la place, la commande `workflows:run` lance la démo à la main.

La raison : le moteur et les REActions Google ont été finis tard (14 et 15 déc) et on a préféré un bout en bout qui marche et qui est testé plutôt qu'une API à moitié faite.


## Tâches

### Mathieu - Back

| ID | Tâche | Dépend de | Quand |
|---|---|---|---|
| B01 | Projet Laravel + laravel-modules | – | P1 |
| B02 | Inscription et connexion (Sanctum) | B01, D02 | P1 |
| B03 | Doc OpenAPI générée (Scramble) | B01 | P1 |
| B04 | Moteur : une Action → une REAction, interfaces des connecteurs | B01, D02 | P1 |
| B05 | Planificateur qui vérifie les Actions | B04, D03 | P2 |
| B06 | Condition à deux branches + plusieurs REActions | B04 | P1 |
| B07 | Catalogue des services (endpoint lu par les clients) | B04 | P2 |
| B08 | ADR : une fiche par décision (ENG-ADR) | – | P1 → P5 |
| B09 | Confirmation du compte par e-mail | B02 | P2 |
| B10 | Connexion avec Google (OIDC) | B02 | P2 |
| B11 | Données entre étapes (`{{trigger.x}}`) + validation à l'enregistrement | B06 | P2 |
| B12 | API de l'historique des exécutions | B04 | P2 |
| B13 | Tests d'architecture (Pest) | B01 | P2 |
| B14 | Doc testée en CI (Schemathesis) | B03, D05 | P3 |
| B15 | Durcissement de la connexion (SEC-AUTH) | B02 | P4 |
| B16 | API des workflows : enregistrer, lister, supprimer (`/workflows`) | B06, D02 | P2 |

### Gabriel - Base de données, sécurité, back

| ID | Tâche | Dépend de | Quand |
|---|---|---|---|
| D01 | Docker Compose (api, worker, planificateur, PostgreSQL, web) | – | P1 |
| D02 | Modèle de données + migrations, avec les règles en base (un seul déclencheur, suppression en cascade) | B01 | P1 |
| D03 | File de jobs dans PostgreSQL, worker séparé | D02 | P1 |
| D04 | Tokens OAuth chiffrés, clé hors du dépôt et de la base (SEC-CRYPTO) | D02 | P1 |
| D05 | CI : lint, tests et build sur chaque PR | B01, F01, F03 | P1 |
| D06 | APK Android construit par Compose | D01, F03 | P2 |
| D07 | Aucun événement traité deux fois : identifiant unique par événement, dernier élément vu par hook, événement et job enregistrés ensemble | D03, B05 | P1 |
| D08 | Réessais automatiques avec délais croissants, réglables en configuration (ENG-RETRY) | D03 | P2 |
| D09 | Une REAction déjà faite n'est pas refaite pendant un réessai (ENG-RETRY) | D08, B06 | P2 |
| D10 | Runs en échec mis de côté, consultables et relançables (ENG-RETRY) | D08 | P2 |
| D11 | Test : worker coupé en pleine tâche → rien de perdu, rien en double | D07, D09 | P2 |
| D12 | Doc : modèle de données, modèle de workflow et gestion des échecs | D02, B06, D10 | P2 |
| D13 | Déploiement automatique sans étape manuelle | D01, D05 | P3 |
| D14 | SEC-CRYPTO : dump avant / après, rotation de clé, token modifié refusé, aucun token dans les logs, fiche de preuve | D04, P04 | P4 |
| D15 | Durée de conservation des exécutions appliquée automatiquement (avec P12, SEC-GDPR) | D02 | P4 |

### Pierre - API externes

| ID | Tâche | Dépend de | Quand |
|---|---|---|---|
| P01 | Apps OAuth créées chez les 5 services | – | P1 |
| P02 | Secrets hors du dépôt, `.env.example` (SYS-SECRETS) | P01 | P1 |
| P03 | Connecter un service (OAuth2 + stockage du token) | B02, D04 | P1 |
| P04 | Connecteur Google | P03, B04 | P1 |
| P05 | Faux connecteur (tests et démo de secours) | B04 | P2 |
| P06 | Connecteur Microsoft | P03 | P2 |
| P07 | Connecteur Spotify | P03 | P2 |
| P08 | Connecteur GitHub | P03 | P3 |
| P09 | Connecteur Discord | P03 | P3 |
| P10 | Renouvellement des tokens + « reconnexion requise » | P03 | P3 |
| P11 | Doc : liaison des identités et cycle de vie des tokens | P03, B10 | P3 |
| P12 | Export, suppression du compte, révocation des tokens (SEC-GDPR) | D02, P03 | P4 |

### Hugo - Front

| ID | Tâche | Dépend de | Quand |
|---|---|---|---|
| F01 | Projet web (Vite, Tailwind, shadcn) | – | P1 |
| F02 | Client API généré depuis l'OpenAPI | B03 | P2 |
| F03 | Projet mobile (Expo, NativeWind) | – | P1 |
| F04 | Inscription et connexion (web) | B02 | P1 |
| F05 | Écran Services (web) | P03 | P1 |
| F06a | Formulaire du workflow de démo + liste des workflows (web) | B06 | P1 |
| F06b | Page Workflows branchée sur l'API (liste gardée après rechargement) | F06a, B16 | P2 |
| F06 | Builder : Action, condition et plusieurs REActions (web) | F02, B07, F06b | P2 |
| F07 | Références de données dans le builder (`{{trigger.x}}`) | F06, B11 | P2 |
| F08 | Connexion et Services (mobile) | F03, F02 | P2 |
| F09 | Adresse du serveur configurable (mobile) | F03 | P2 |
| F10 | Liste et activation des workflows (mobile) | F08 | P3 |
| F11 | Historique des exécutions (web + mobile) | B12 | P3 |
| F12 | Connexion Google sur mobile (deep link) | F08, B10 | P3 |
| F13 | Traductions FR / EN | F04 | P4 |
| F14 | Audit WCAG AA + rapport | écrans finis | P4 |

### Tous

| Tâche | Quand |
|---|---|
| Tests, relectures de PR | Toujours |
| Analyse écrite du changement de sujet (IA → AREA) | P1 |
| Workflow de démo à 4 REActions | P4 |
| `README.md` et `HOWTOCONTRIBUTE.md` | P5 |
| Doc des features : où voir chaque critère d'acceptation | P5 |
| Post-mortem | P5 |
| Vidéo de secours pour la démo | P5 |
| Préparation de la soutenance | P5 |
