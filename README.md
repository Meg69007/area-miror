# AREA

Plateforme **AREA** pour un usage plus sobre du numérique au travail : elle protège le temps de repos, amortit les avalanches de mails et adapte la musique à l'humeur de la journée.

> Soutenance MVP le 15 décembre 2026, rendu le 17 janvier 2027, soutenance finale le 20 janvier 2027.

## Idée

- L'utilisateur connecte ses services (Google, Microsoft, Spotify, GitHub, Discord) en OAuth2.
- Il crée des workflows : une Action, une condition, une ou plusieurs REActions.
- Le serveur surveille les services sans client ouvert et ne traite jamais deux fois le même événement.

## Services

Google, Microsoft, Spotify, GitHub et Discord, tous connectés en OAuth2.

## Stack

| Partie | Choix |
|---|---|
| Serveur | Laravel (PHP), monolithe modulaire (laravel-modules), API REST documentée en OpenAPI |
| Base de données | PostgreSQL (données et file de jobs) |
| Web | React + Vite |
| Mobile | React Native (Expo), Android |
| Lancement | Docker Compose |

## Documentation

- [Architecture](docs/architecture.md)
- [Planning et tâches](docs/planning.md)
- [Organisation du projet](docs/project-management.md)
- [Questions d'architecture](docs/architecture-questions.md)
- Choix techniques : [front-end](docs/tech-choices/frontend.md), [back-end](docs/tech-choices/backend.md), [base de données](docs/tech-choices/choix-base-de-donnees.md)
