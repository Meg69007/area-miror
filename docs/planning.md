# Planning

## Dates

| Étape | Quand | Objectif |
|---|---|---|
| Début du projet | **23 nov.** | |
| **P0 - Plan** | 23 nov. → 3 déc. | Choisir les technos, les services et s'organiser |
| Soutenance Plan | **3 déc.** | |
| **P1 - MVP** | 4 → 14 déc. | Une AREA Google qui marche de bout en bout |
| Soutenance MVP | **15 déc.** | |
| **P2** | 15 → 21 déc. | Conditions, plusieurs REActions, Microsoft et Spotify |
| **P3** | 22 déc. → 4 janv. | GitHub, Discord, mobile complet (fêtes : rythme réduit) |
| **P4** | 5 → 11 janv. | Sécurité, RGPD, traductions, accessibilité |
| **P5** | 12 → 17 janv. | Finitions, doc, tests |
| Rendu | **17 janv.** | |
| Soutenance finale | **20 janv.** | |

## Services

| Service | Actions | REActions |
|---|---|---|
| Spotify | Musique d'humeur écoutée | Lancer la musique d'humeur |
| Google | Mail reçu le week-end | Préparer un brouillon, bloquer un créneau |
| Microsoft | Avalanche de mails, tâche To Do en retard | Réponse automatique, créer une tâche To Do |
| GitHub | Issue urgente ouverte | Commenter l'issue, créer une issue |
| Discord | Mot-clé posté dans un salon | Envoyer un message |

**Démo MVP :** mail reçu le week-end (Google) → préparer un brouillon (Google).

## Features (15 points)

ENG-ADR - ENG-RETRY - SEC-CRYPTO - SEC-GDPR - SYS-SECRETS - SEC-AUTH - ENG-ADMIN

## Tâches

### Mathieu - Back

| ID | Tâche | Dépend de | Quand |
|---|---|---|---|
| B01 | Projet Laravel + laravel-modules | – | P1 |
| B02 | Inscription et connexion (Sanctum) | B01, D02 | P1 |
| B03 | Doc OpenAPI générée (Scramble) | B01 | P1 |
| B04 | Moteur : une Action → une REAction, interfaces des connecteurs | B01, D02 | P1 |
| B05 | Planificateur qui vérifie les Actions | B04, D03 | P1 |
| B06 | Condition à deux branches + plusieurs REActions | B04 | P2 |
| B07 | Connexion avec Google (OAuth2) | B02 | P2 |
| B08 | API de l'historique des exécutions | B04 | P2 |
| B09 | Tests d'architecture (Pest) | B01 | P2 |
| B10 | Doc testée en CI (Schemathesis) | B03, D05 | P3 |

### Gabriel - Base de données et sécurité

| ID | Tâche | Dépend de | Quand |
|---|---|---|---|
| D01 | Docker Compose (api, worker, planificateur, PostgreSQL, web) | – | P1 |
| D02 | Modèle de données + migrations | B01 | P1 |
| D03 | File de jobs dans PostgreSQL | D01 | P1 |
| D04 | Tokens OAuth chiffrés | D02 | P1 |
| D05 | CI GitHub Actions | D01 | P1 |
| D06 | APK Android construit par Compose | D01, F03 | P1 |
| D07 | Aucun événement traité deux fois | D03, B05 | P2 |
| D08 | Réessais avec délai | D03 | P2 |
| D09 | Mise en ligne | D01 | P3 |
| D10 | Export et suppression des données | D02 | P4 |

### Pierre - API externes

| ID | Tâche | Dépend de | Quand |
|---|---|---|---|
| P01 | Apps OAuth créées chez les 5 services | – | P1 |
| P02 | Connecter un service (OAuth2 + stockage du token) | B02, D04 | P1 |
| P03 | Connecteur Google | P02, B04 | P1 |
| P04 | Faux connecteur (tests et démo de secours) | B04 | P2 |
| P05 | Connecteur Microsoft | P02 | P2 |
| P06 | Connecteur Spotify | P02 | P2 |
| P07 | Connecteur GitHub | P02 | P3 |
| P08 | Connecteur Discord | P02 | P3 |
| P09 | Renouvellement des tokens + « reconnexion requise » | P02 | P3 |

### Hugo - Front

| ID | Tâche | Dépend de | Quand |
|---|---|---|---|
| F01 | Projet web (Vite, Tailwind, shadcn) | – | P1 |
| F02 | Client API généré depuis l'OpenAPI | B03 | P1 |
| F03 | Projet mobile (Expo, NativeWind) | – | P1 |
| F04 | Inscription et connexion (web) | F02, B02 | P1 |
| F05 | Écran Services (web) | P02 | P1 |
| F06 | Créer un workflow simple (web) | F02, B04 | P1 |
| F07 | Builder : condition + plusieurs REActions (web) | F06, B06 | P2 |
| F08 | Connexion et Services (mobile) | F03, F02 | P2 |
| F09 | Adresse du serveur configurable (mobile) | F03 | P2 |
| F10 | Liste et activation des workflows (mobile) | F08 | P3 |
| F11 | Historique des exécutions (web + mobile) | B08 | P3 |
| F12 | Connexion Google sur mobile (deep link) | F08, B07 | P3 |
| F13 | Traductions FR / EN | F04 | P4 |
| F14 | Audit WCAG AA + corrections | écrans finis | P4 |

### Tous

| Tâche | Quand |
|---|---|
| Tests, relectures de PR | Toujours |
| README, doc, bilan du projet | P5 |
| Préparation de la soutenance | P5 |
