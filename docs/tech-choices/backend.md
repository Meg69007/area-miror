# Choix du back-end

## Le serveur d'application

Le back-end, c'est **le serveur d'application** : le programme qui contient toute la logique du produit.
Le site web (React) et l'appli mobile ne font qu'afficher. Ils envoient des requêtes au serveur, qui répond en JSON.

- **En développement**, on le lance sur notre machine (`php artisan serve`).
- **Pour le rendu**, il tournera dans un conteneur Docker, avec la base de données et le site, grâce à Docker Compose (exigé par le sujet).

## Ce qu'on cherche

Un framework pour faire une **API** qui :
- gère les comptes (inscription, connexion) ;
- donne la liste des services;
- enregistre les workflows et refuse ceux qui sont faux ;
- lance les hooks tout seul, même quand personne n'est connecté ;
- affiche sa documentation.

## Ce qu'on a comparé

- **FastAPI** (Python)
- **NestJS** (TypeScript)
- **Laravel** (PHP)

## Comment on a comparé

Pour chaque framework, on a lu la documentation officielle et vérifié comment il répond à chaque besoin du projet :
ce qui est **inclus** dans le framework, et ce qu'il faudrait **ajouter nous-mêmes**.

## Résultats

Vérifié dans les documentations officielles (Laravel 13.x, NestJS, FastAPI).

- **inclus** : fait partie du framework, rien à installer
- **module officiel** : paquet à installer, mais fait par l'équipe du framework
- **à ajouter** : bibliothèque externe à choisir et intégrer nous-mêmes

| Besoin | FastAPI | NestJS | Laravel |
|---|---|---|---|
| Faire une API JSON | inclus | inclus | inclus |
| Documentation OpenAPI | **inclus** (`/docs`, `/openapi.json`) | module officiel (`@nestjs/swagger`) | à ajouter (Scramble) |
| Mots de passe hachés | à ajouter (`pwdlib`) | module officiel (`@nestjs/authentication`) | **inclus** |
| Tokens de connexion | à ajouter (`PyJWT`) | module officiel (`@nestjs/authentication`) | module officiel (Sanctum, installé par `php artisan install:api`) |
| Connexion OIDC | à ajouter | module officiel (`@nestjs/authentication`) | module officiel (Socialite) pour Google, GitHub… ; paquet communautaire pour un fournisseur OIDC quelconque |
| Limite de tentatives de connexion | à ajouter | module officiel (`@nestjs/throttler`) | **inclus** |
| Chiffrement des données | à ajouter | à ajouter (module `crypto` de Node) | **inclus** (AES-256 + signature anti-modification) |
| Tâches planifiées (hooks) | à ajouter | module officiel (`@nestjs/schedule`) | **inclus** |
| Files d'attente | à ajouter | module officiel (BullMQ + Redis) | **inclus** |
| Base de données et migrations | à ajouter (SQLModel) | module officiel (TypeORM, Prisma…) | **inclus** (Eloquent) |
| Même langage que le front | non | **oui** | non |
| Facile pour débuter | **oui** | moyen | moyen |

## Notre choix : Laravel

1. **C'est celui qui inclut le plus de choses** : mots de passe hachés, limite de tentatives, chiffrement, base de données. Les tokens (Sanctum) et la connexion avec Google ou GitHub (Socialite) sont des modules officiels.
2. **Les hooks sont faciles** : le planificateur de tâches et les files d'attente sont inclus, sans rien installer. C'est le cœur du projet.
3. **On assemble au lieu de réinventer**, comme le demande le sujet.

**Ce que ça nous coûte :**
- un langage de plus (PHP), différent du front en TypeScript ;
- la documentation OpenAPI passe par un paquet externe (Scramble) ;
- pour un fournisseur OIDC autre que ceux de Socialite, il faut un paquet communautaire ;
- il faut utiliser Laravel **uniquement comme API**, sans ses pages (Blade) ni Inertia. Le site est une application React séparée (avec Vite) qui appelle l'API, comme l'appli mobile. Sinon on mélange front et back, ce que le sujet déconseille.

## Pourquoi pas les autres

- **FastAPI** : le plus simple et la meilleure doc OpenAPI, mais presque tout le reste est à ajouter avec des bibliothèques externes (hachage, tokens, base de données, tâches planifiées).
- **NestJS** : un concurrent sérieux, avec le même langage que le front et un module officiel d'authentification très complet (mots de passe, tokens, OIDC). Mais il est plus difficile à apprendre, et presque tout passe par des modules à installer : files d'attente (avec Redis en plus), tâches planifiées, base de données. Le chiffrement est à faire soi-même.

## Sources

- Laravel 13.x : https://laravel.com/docs/13.x (Sanctum, Socialite, Task Scheduling, Queues, Rate Limiting, Encryption, Eloquent)
- Scramble : https://scramble.dedoc.co
- NestJS : https://docs.nestjs.com (Security › Authentication, Encryption and Hashing, Rate Limiting ; Techniques › Task Scheduling, Queues, Database ; OpenAPI)
- FastAPI : https://fastapi.tiangolo.com (Security › OAuth2 with JWT ; SQL Databases ; Background Tasks)
