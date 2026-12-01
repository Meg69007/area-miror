<div align="center">

# 🌱 AI Footprint

### Voir l'empreinte de son usage de l'IA, là où on l'utilise.

Une plateforme **AREA** (Action → REAction) qui repère l'usage de l'IA sur la machine de l'utilisateur,
en estime l'empreinte énergétique et carbone, et déclenche des workflows automatiques sur Google, GitHub et le poste lui-même.

![Laravel](https://img.shields.io/badge/Backend-Laravel-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8-777BB4?logo=php&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-16-4169E1?logo=postgresql&logoColor=white)
![React](https://img.shields.io/badge/Web-React%20%2B%20Vite-61DAFB?logo=react&logoColor=black)
![React Native](https://img.shields.io/badge/Mobile-React%20Native%20(Expo)-000020?logo=expo&logoColor=white)
![Chrome](https://img.shields.io/badge/Extension-Manifest%20V3-4285F4?logo=googlechrome&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)
![OpenAPI](https://img.shields.io/badge/API-OpenAPI%203-6BA539?logo=openapiinitiative&logoColor=white)
![i18n](https://img.shields.io/badge/i18n-FR%20%7C%20EN-orange)
![WCAG](https://img.shields.io/badge/WCAG-AA-purple)

[Fonctionnalités](#-fonctionnalités-principales) •
[Features additionnelles](#-features-additionnelles) •
[Architecture](#%EF%B8%8F-architecture) •
[Démarrage](#-démarrage-rapide) •
[Sécurité](#-sécurité) •
[Roadmap](#%EF%B8%8F-roadmap)

</div>

---

## 📖 Sommaire

- [Pourquoi AI Footprint ?](#-pourquoi-ai-footprint-)
- [Fonctionnalités principales](#-fonctionnalités-principales)
- [Features additionnelles](#-features-additionnelles)
- [Architecture](#%EF%B8%8F-architecture)
- [Services, Actions et REActions](#-services-actions-et-reactions)
- [Démarrage rapide](#-démarrage-rapide)
- [Structure du dépôt](#-structure-du-dépôt)
- [API et contrat OpenAPI](#-api-et-contrat-openapi)
- [Estimation de l'empreinte](#-estimation-de-lempreinte)
- [Sécurité](#-sécurité)
- [Accessibilité et langues](#-accessibilité-et-langues)
- [Stack technique](#-stack-technique)
- [Roadmap](#%EF%B8%8F-roadmap)
- [Décisions d'architecture (ADR)](#-décisions-darchitecture-adr)
- [Contribuer](#-contribuer)

---

## 💡 Pourquoi AI Footprint ?

Chaque prompt consomme de l'énergie, mais personne ne le voit. AI Footprint **détecte l'usage de l'IA là où il a lieu** (navigateur, applications, modèles locaux, outils CLI, code) et **rend ses conséquences visibles là où l'utilisateur vit déjà** : une popup sur sa machine, une ligne dans son Google Sheets, un commentaire sur sa PR GitHub.

> **Repère :** un prompt texte médian sur Gemini ≈ **0,24 Wh** et **0,03 gCO₂e** ([Google, août 2025](https://cloud.google.com/blog/products/infrastructure/measuring-the-environmental-impact-of-ai-inference)).

Trois principes guident le projet :

| | Principe | Concrètement |
|---|---|---|
| 🎯 | **Des chiffres honnêtes** | Toujours une fourchette, jamais un chiffre unique. Méthodologie publique, taux de couverture affiché. |
| 🔒 | **Le prompt reste chez vous** | Seuls le site, le modèle, le nombre de tokens et l'heure quittent la machine. Jamais le contenu. |
| 🧩 | **Simple à faire tourner** | Un seul backend Laravel, une seule base PostgreSQL, pas de Redis ni de WebSocket. |

---

## ✨ Fonctionnalités principales

### 🔍 Détection de l'usage de l'IA

| Usage | Capteur | Ce qu'on obtient | Précision | Jalon |
|---|---|---|---|---|
| **IA sur le web** (ChatGPT, Claude, Gemini…) | Extension navigateur | Modèle + tokens estimés | 🟢 Bonne | MVP |
| **Apps desktop** | Agent léger | Temps d'usage, puis extrapolation | 🔴 Faible → 🟡 estimée | Final |
| **Modèles locaux** | Agent léger (NVML, powermetrics) | Énergie GPU mesurée | 🟢 Excellente | Final |
| **Outils CLI** (ex. Claude Code) | Agent léger (journaux locaux) | Tokens exacts | 🟢 Excellente | Final |
| **Code écrit avec une IA** | GitHub (polling) | PR et commits assistés (`Co-Authored-By`, bots) | 🟡 Partielle | Final |

### ⚙️ Moteur de workflows AREA

- **Une Action, une condition, plusieurs REActions** : nœud condition à deux branches (alors / sinon).
- **Données transmises entre nœuds** grâce aux variables : `{{trigger.tokens}}`, `{{trigger.model}}`, `{{trigger.co2_max}}`…
- **Exécution fiable** : queues Laravel sur le driver `database` (PostgreSQL), retries avec backoff (`$tries`, `$backoff`), jobs uniques pour la déduplication, protection anti-boucle.
- **Historique des runs** visible sur le web et le mobile.

### 👤 Comptes et services

- Inscription locale avec **e-mail de confirmation** (jeton à usage unique, expire après 24 h, renvoi possible).
- Connexion **Google (OIDC)** sur le web et sur Android.
- Écran **Services** : connecter, voir l'état (actif, reconnexion requise), déconnecter.
- **Appairage de l'extension** par token d'appareil, révocable à tout moment.

### 📱 Clients

- **Web** (React) et **Android** (React Native) générés depuis le même catalogue de services.
- **Adresse du serveur configurable** sur mobile, vérifiée par un appel de santé.
- **APK installable** produit directement par `docker compose`.

---

## 🚀 Features additionnelles

Au-delà des critères obligatoires, voici les fonctionnalités qui distinguent AI Footprint. Elles sont classées par priorité : 🥇 visée pour le produit final, 🥈 si le temps le permet, 🥉 piste pour la suite.

### 🌍 Empreinte et sensibilisation

| Priorité | Feature | Description |
|:---:|---|---|
| 🥇 | **Équivalences parlantes** | Traduire les gCO₂e en repères concrets : km en voiture, charges de smartphone, minutes de streaming vidéo. |
| 🥇 | **Indicateurs multicritères** | En plus du CO₂ : énergie (Wh), énergie primaire et épuisement des ressources abiotiques (ADPe), tous fournis par EcoLogits. |
| 🥇 | **Suggestion de modèle plus sobre** | « Ce prompt aurait coûté ~8× moins avec un modèle plus petit » : alternative proposée quand la tâche le permet. |
| 🥈 | **Créneaux bas carbone pour les modèles locaux** | Intensité carbone du réseau en temps réel ; l'agent propose de lancer les gros jobs locaux aux heures les moins carbonées. |
| 🥈 | **Objectifs et séries** | Budgets hebdomadaires et mensuels, séries de jours sous l'objectif, historique de progression. |
| 🥉 | **Comparaison anonyme** | Situer son empreinte par rapport à la médiane des utilisateurs, sans classement nominatif. |

### 👥 Collaboration et équipe

| Priorité | Feature | Description |
|:---:|---|---|
| 🥈 | **Espace équipe** | Tableau de bord agrégé pour une équipe ou une promo : empreinte totale, répartition par outil, tendance. |
| 🥈 | **Badge d'empreinte par dépôt** | Badge dynamique dans le README d'un dépôt GitHub : part du code assisté par IA et son empreinte estimée. |
| 🥉 | **Rapport de sprint** | Bilan de l'empreinte IA d'un sprint, publié dans une issue ou un événement Calendar. |

### ⚡ Workflows et productivité

| Priorité | Feature | Description |
|:---:|---|---|
| 🥇 | **Modèles de workflows en un clic** | Galerie de workflows prêts à l'emploi (« alerte budget », « bilan du vendredi »…) à activer sans configuration. |
| 🥇 | **Tester un workflow** | Bouton « Simuler » qui exécute le workflow avec un événement fictif et montre chaque étape, sans effet réel. |
| 🥈 | **Activer / mettre en pause** | Pause d'un workflow sans le supprimer ; pause automatique si un service demande une reconnexion. |
| 🥈 | **Bilan hebdomadaire par e-mail** | Résumé de la semaine envoyé par le fournisseur d'e-mails déjà utilisé pour la confirmation de compte. |
| 🥉 | **Éditeur visuel** | Construction des workflows en glisser-déposer, nœuds et branches affichés en graphe. |

### 📊 Données et confidentialité

| Priorité | Feature | Description |
|:---:|---|---|
| 🥇 | **Export de ses données** | Export CSV / JSON de l'historique d'usage et de l'empreinte (RGPD). |
| 🥇 | **Suppression du compte** | Suppression complète, révocation des tokens chez Google et GitHub comprise. |
| 🥈 | **Mode pause de l'extension** | Désactiver la détection pendant une durée choisie ou sur un site donné. |
| 🥈 | **Tampon hors ligne** | L'extension garde les événements en local si le serveur est injoignable et les renvoie à la reconnexion. |

### 🔐 Sécurité renforcée

| Priorité | Feature | Description |
|:---:|---|---|
| 🥈 | **Double authentification (TOTP)** | Code à usage unique via une application d'authentification. |
| 🥈 | **Journal de sécurité** | Connexions, appareils appairés, services connectés : visibles et révocables depuis une seule page. |
| 🥉 | **Alerte de nouvelle connexion** | E-mail envoyé lors d'une connexion depuis un nouvel appareil. |

### 🖥️ Plateformes et confort

| Priorité | Feature | Description |
|:---:|---|---|
| 🥇 | **Thème sombre** | Clair, sombre ou selon le système, sur le web, le mobile et la popup de l'extension. |
| 🥈 | **Firefox** | L'extension Manifest V3 publiée aussi pour Firefox. |
| 🥈 | **iOS** | Build iOS de l'app React Native, sans réécriture. |
| 🥉 | **Widget Android** | Empreinte du jour sur l'écran d'accueil. |

---

## 🏗️ Architecture

```mermaid
flowchart LR
    subgraph USER["💻 Machine de l'utilisateur"]
        EXT["Extension<br/><sub>capteur + popup</sub>"]
        AGENT["Agent léger<br/><sub>NVML, logs CLI</sub>"]
        CLIENTS["Web & Mobile<br/><sub>client généré (OpenAPI)</sub>"]
    end

    subgraph VPS["🐳 VPS — Docker Compose"]
        CADDY["Caddy<br/><sub>HTTPS + reverse proxy</sub>"]
        subgraph LARAVEL["Backend Laravel (api + queue worker + scheduler)"]
            API["API REST<br/><sub>OpenAPI (Scramble), catalogue</sub>"]
            AUTH["Auth & coffre<br/><sub>Sanctum, Socialite, tokens chiffrés</sub>"]
            WORKER["Queue worker<br/><sub>jobs, polling</sub>"]
            SCHED["Scheduler<br/><sub>tâches planifiées</sub>"]
            ENGINE["Moteur de workflow<br/><sub>conditions, REActions multiples</sub>"]
        end
        CO2["Estimation CO₂<br/><sub>service Python EcoLogits</sub>"]
        DB[("PostgreSQL<br/><sub>données, table jobs,<br/>tokens chiffrés</sub>")]
    end

    subgraph EXTSVC["🌐 Services externes"]
        GOOGLE["Google<br/><sub>OIDC, Sheets, Calendar</sub>"]
        GITHUB["GitHub<br/><sub>OAuth, polling</sub>"]
        MAIL["Fournisseur e-mail"]
    end

    EXT <-->|HTTPS| CADDY
    AGENT -.->|HTTPS| CADDY
    CLIENTS -->|HTTPS| CADDY
    CADDY --> API
    API --> AUTH
    API -->|HTTP interne| CO2
    API --> ENGINE
    SCHED --> WORKER
    WORKER --> ENGINE
    LARAVEL --> DB
    WORKER <-->|OAuth délégué| GOOGLE
    WORKER -->|polling| GITHUB
    WORKER --> MAIL
```

**Choix structurants**

- **Un seul backend Laravel**, lancé en trois processus : `api`, `worker` (`php artisan queue:work`) et `scheduler` (`php artisan schedule:work`).
- **Estimation CO₂ dans un petit service Python** : EcoLogits n'existe qu'en Python, le backend l'appelle en HTTP sur le réseau interne de Compose.
- **PostgreSQL fait tout** : données, file de jobs (queue driver `database`), tokens chiffrés. Pas de Redis.
- **Polling** pour les services tiers : aucun webhook entrant à exposer.
- **L'extension récupère ses popups** par la même connexion HTTPS qui envoie ses événements. Pas de WebSocket.

---

## 🔗 Services, Actions et REActions

| Service | Actions | REActions | Déclenchement |
|---|---|---|---|
| 🌱 **AI Footprint** | Session IA détectée · Budget du jour dépassé · Bilan quotidien prêt | Popup sur la machine | Événements de l'extension + planificateur |
| 🟦 **Google** | Budget modifié dans Sheets | Ligne quotidienne dans Sheets · Bilan du vendredi dans Calendar | Polling |
| 🐙 **GitHub** | PR ou commit écrit avec une IA | Commentaire avec l'empreinte · Badge dans le README du profil | Polling |

### Exemples de workflows

```mermaid
flowchart LR
    A["⚡ Session IA détectée"] --> C{"Budget du jour<br/>dépassé ?"}
    C -->|oui| R1["💬 Popup"]
    C -->|oui| R2["📊 Ligne dans Sheets"]
```

| Action | Condition | REActions |
|---|---|---|
| Session IA détectée | Budget du jour dépassé | Popup + ligne dans Sheets |
| Bilan quotidien prêt | Hausse par rapport à la veille | Ligne Sheets + popup, **sinon** ligne Sheets seule |
| PR écrite avec une IA | Plus de 500 lignes | Commentaire sur la PR + ligne Sheets |

---

## 🚀 Démarrage rapide

### Prérequis

- [Docker](https://docs.docker.com/get-docker/) et Docker Compose v2
- Des identifiants OAuth **Google** et **GitHub** (voir [Configuration OAuth](#configuration-oauth))

### Installation

```bash
git clone <url-du-depot> ai-footprint
cd ai-footprint

# Copier la configuration et remplir les secrets
cp .env.example .env

# Construire et lancer tous les services (serveur, web, base, build Android)
docker compose up --build
```

Une fois lancé :

| Service | URL locale |
|---|---|
| 🌐 Client web | http://localhost:8081 |
| 🔌 API | http://localhost:8080 |
| 📚 Documentation interactive (Scramble) | http://localhost:8080/docs/api |
| 📄 Spec OpenAPI | http://localhost:8080/docs/api.json |
| 🗂️ Catalogue des services | http://localhost:8080/api/catalog |
| 📱 APK Android | http://localhost:8081/client.apk |
| 📬 Mailpit (e-mails capturés) | http://localhost:8025 |

> Les ports sont indicatifs ; la référence reste `docker-compose.yml`.

### Variables d'environnement

| Variable | Rôle |
|---|---|
| `APP_KEY` | Clé de chiffrement Laravel, utilisée pour les tokens délégués (jamais commitée) |
| `APP_URL` | Adresse publique du serveur (callbacks OAuth) |
| `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Connexion PostgreSQL |
| `QUEUE_CONNECTION=database` | File de jobs dans PostgreSQL |
| `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` | OIDC et accès Sheets / Calendar (Socialite) |
| `GITHUB_CLIENT_ID` / `GITHUB_CLIENT_SECRET` | OAuth GitHub (Socialite) |
| `ESTIMATOR_URL` | Adresse interne du service d'estimation EcoLogits |
| `MAIL_*` | Fournisseur d'e-mails (Mailpit en local) |

Après le premier lancement :

```bash
docker compose exec api php artisan key:generate
docker compose exec api php artisan migrate
```

### Configuration OAuth

Les URL de redirection doivent être déclarées chez Google et GitHub :

```
http://localhost:8080/auth/google/callback
http://localhost:8080/auth/github/callback
```

> ⚠️ **Piège Google** : en mode « Testing », le refresh token expire au bout de 7 jours.

### Installer l'extension

1. Ouvrir `chrome://extensions` et activer le **mode développeur**.
2. **Charger l'extension non empaquetée** depuis `extension/dist`.
3. Dans l'app web, aller dans **Services → AI Footprint** et copier le token d'appareil dans la popup de l'extension.

---

## 📁 Structure du dépôt

```
.
├── server/          # Laravel : API, jobs, scheduler, moteur de workflow
├── estimator/       # Service Python EcoLogits (estimation CO₂)
├── web/             # React + Vite
├── mobile/          # React Native (Expo)
├── extension/       # Extension Manifest V3 (TypeScript)
├── agent/           # Agent léger Python (psutil, nvidia-ml-py)
├── openapi/         # Spec OpenAPI commitée, référence entre équipes
├── docs/
│   ├── adr/         # Journal des décisions d'architecture
│   ├── security/    # Liaison des identités, cycle de vie des credentials
│   └── a11y/        # Rapport d'audit WCAG AA
├── docker-compose.yml
└── .env.example
```

---

## 📜 API et contrat OpenAPI

La spec OpenAPI est **le contrat** entre l'équipe serveur et l'équipe clients.

- Générée depuis le code Laravel par **Scramble** (routes, Form Requests, API Resources), **commitée** dans `openapi/`, et toute modification passe par une revue.
- **Schemathesis en CI** : le build échoue si l'implémentation et la description divergent.
- Les clients codent contre un **client TypeScript généré** et des **mocks** (Prism), sans attendre le serveur.
- **Format d'erreur unique** : un code stable et un message, sans trace ni détail interne.

```json
{ "error": { "code": "SERVICE_RECONNECT_REQUIRED", "message": "Reconnectez votre compte Google." } }
```

Le catalogue `GET /api/catalog` décrit chaque service de façon lisible par machine : identifiants, descriptions en français et en anglais, paramètres en JSON Schema et `schema_version`. Les formulaires des clients sont générés à partir de lui.

---

## 🧮 Estimation de l'empreinte

| Source | Méthode |
|---|---|
| ☁️ **Modèles cloud** | [EcoLogits](https://doi.org/10.21105/joss.07471), via le service Python `estimator` : modèle, tokens en sortie, zone du datacenter |
| 🖥️ **Modèles locaux** | Énergie GPU mesurée × intensité carbone du réseau local |
| 🪟 **Apps desktop** | Rythme en tokens/min appris sur le web × temps d'usage, affiché « estimé » |

**Transparence**

- Résultats toujours affichés en **fourchette** (min – max).
- **Page méthodologie** accessible depuis l'interface.
- **Taux de couverture** : part mesurée, estimée, chronométrée.
- Les tokens de raisonnement cachés ne sont pas visibles : la **sous-estimation est signalée**.
- Les sélecteurs de page sont **servis par le serveur**, pour réparer l'extension sans la republier.

**Preuves de précision mesurées**

- Erreur de comptage : N prompts envoyés via l'API (tokens exacts) comparés à l'extension.
- Coût du capteur : l'agent consomme moins de 1 % de ce qu'il mesure.
- Erreur de l'extrapolation desktop, testée sur des sessions web.

---

## 🔐 Sécurité

<details>
<summary><b>Authentification</b></summary>

- Mots de passe hachés en **Argon2id** (driver `argon2id` de Laravel), limitation des tentatives (`RateLimiter`).
- Sessions avec **Laravel Sanctum** : cookie **httpOnly** sur le web, token d'API stocké dans le **Keystore** (expo-secure-store) sur Android.
- Connexions Google et GitHub via **Laravel Socialite**.
- OIDC Google : vérification de la signature, de `iss`, `aud`, `exp`, du `nonce`, paramètre `state` et **PKCE**.
- Liaison des identités par `(fournisseur, sub)`, jamais par l'e-mail seul.

</details>

<details>
<summary><b>Délégation OAuth</b></summary>

- Scopes minimaux, demandés à l'abonnement au service et non au login.
- Tokens chiffrés au repos en **AES-256-GCM** (cast `encrypted` d'Eloquent, cipher `AES-256-GCM`), clé `APP_KEY` hors base.
- Refresh avant expiration ; `invalid_grant` → état « reconnexion requise » et pause des workflows.
- Révocation chez le fournisseur à la déconnexion du service.

</details>

<details>
<summary><b>Extension, vie privée, API</b></summary>

- **Le contenu des prompts ne quitte jamais la machine.**
- Permissions de l'extension limitées aux domaines des IA suivies.
- Token d'appareil (token Sanctum) affiché une seule fois, haché en base, limité aux abilities « envoyer des événements, lire ses popups », révocable.
- Rate limiting (middleware `throttle`), validation par Form Requests, CORS strict, HTTPS partout.
- HTTP en clair bloqué sur Android, sauf pour les adresses locales de développement.
- RGPD : export, suppression du compte, durée de conservation définie.
- Secrets hors du dépôt : `.env` ignoré, `.env.example` documenté.

</details>

---

## ♿ Accessibilité et langues

- **WCAG niveau AA** sur le web et Android, avec un [rapport d'audit](docs/a11y/) : outils (axe, Lighthouse, Accessibility Scanner, TalkBack), écrans audités, corrections et points restants.
- Graphiques lisibles **sans la couleur** (valeurs écrites, motifs) et alternative texte pour chacun.
- **Français 🇫🇷 et anglais 🇬🇧** de l'inscription à la création d'un AREA, via i18next sur les deux clients ; catalogue et codes d'erreur traduisibles.

---

## 🧰 Stack technique

| Couche | Choix |
|---|---|
| Serveur | Laravel (PHP), Form Requests, API Resources |
| Auth | Laravel Sanctum, Laravel Socialite |
| Base & file de jobs | PostgreSQL, queues Laravel (driver `database`), scheduler |
| Service d'estimation | Python, EcoLogits |
| Web | React + Vite, React Aria / Radix |
| Mobile | React Native (Expo) |
| Extension | Manifest V3, TypeScript |
| Agent | Python, psutil, nvidia-ml-py |
| Estimation | EcoLogits |
| Contrat d'API | OpenAPI (Scramble), Schemathesis, Orval / openapi-typescript, Prism |
| Tests & qualité | Pest / PHPUnit, Laravel Pint |
| i18n | i18next |
| E-mails | Brevo / Mailjet, Mailpit en local |
| Infra | VPS, Caddy, Docker Compose |
| Sécurité | Argon2id, AES-256-GCM, OIDC + PKCE |

---

## 🗺️ Roadmap

| Partie | 📋 Plan | 🧪 MVP | 🏁 Produit final |
|---|---|---|---|
| **IA** | POC comptage des tokens sur deux sites · POC EcoLogits · benchmark | Extension → estimation en fourchettes · page méthodologie · textes traduits | Agent léger (NVML, CLI) · extrapolation desktop · métriques de preuve |
| **Software** | ADR stack et données · squelette Laravel + PostgreSQL · première spec OpenAPI · Compose qui construit un APK vide | Catalogue versionné · moteur AREA · Google et GitHub · web + Android · deux langues · tests de contrat · déploiement | Conditions et REActions multiples · historique des runs · audit WCAG AA |
| **Cybersécurité** | POC OAuth Google et GitHub avec adresse configurable · ADR identités et credentials | Auth locale + confirmation · OIDC web et Android · tokens chiffrés · appairage · secrets hors dépôt | Révocation · RGPD · rate limiting · documents finaux |

---

## 📝 Décisions d'architecture (ADR)

Chaque changement de décision est consigné dans [`docs/adr/`](docs/adr/) avec sa raison et ses conséquences.

> **🔄 Changement : backend FastAPI → Laravel**
>
> - **Raison** : _à compléter_
> - **Conséquences** :
>   - EcoLogits étant une bibliothèque Python, l'estimation CO₂ passe dans un petit service Python séparé (`estimator`).
>   - La spec OpenAPI est générée par Scramble au lieu de FastAPI ; Schemathesis reste en CI.
>   - La file de jobs utilise les queues Laravel sur PostgreSQL ; toujours pas de Redis.
>   - L'authentification s'appuie sur Sanctum et Socialite.

Options écartées à ce jour :

| Option | Pourquoi on l'écarte | Ce qu'on garde |
|---|---|---|
| VLM qui observe l'écran | Consommerait plus que ce qu'il mesure, captures permanentes | Extension + agent système |
| Router ou exécuter les prompts | Hors objectif : c'est un harness | Lecture seule |
| WebSocket, Redis, webhooks, microservices | Trop de composants pour le gain | Un backend Laravel, PostgreSQL, polling |
| Framework full-stack (Next.js, Nuxt, Laravel + Blade / Inertia…) | Brouille la frontière client / serveur | Laravel en API seule + React / React Native |
| Lire le texte des apps, mesurer leur trafic | Intrusif, bruité, fragile | Extrapolation depuis le web |

---

## 🤝 Contribuer

1. Créer une branche depuis `main` : `feat/<sujet>` ou `fix/<sujet>`.
2. Toute modification de la spec OpenAPI passe par une **revue des deux équipes**.
3. La CI doit être verte : Pest, Schemathesis, Pint, axe.
4. Une décision structurante = un nouvel ADR.

---

<div align="center">

**Sources** · [Google — impact de l'inférence (2025)](https://cloud.google.com/blog/products/infrastructure/measuring-the-environmental-impact-of-ai-inference) · [EcoLogits, JOSS 2025](https://doi.org/10.21105/joss.07471) · [Google Cloud — statut de publication OAuth](https://support.google.com/cloud/answer/15549945)

Fait avec 🌱 dans le cadre du projet AREA

</div>
