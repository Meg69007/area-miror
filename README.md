# AREA

Plateforme **AREA**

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

## Lancer

Il faut Docker avec le plugin Compose (`docker compose version`). Sur Ubuntu : `sudo apt install docker-compose-v2`.

1. Créer le fichier de configuration à la racine :

   ```bash
   cp .env.example .env
   ```

2. Remplir dans `.env` :
   - `APP_KEY` : le résultat de `echo "base64:$(openssl rand -base64 32)"`
   - `DB_PASSWORD` : un mot de passe au choix
   - `GOOGLE_CLIENT_ID` et `GOOGLE_CLIENT_SECRET` : à demander à l'équipe, jamais dans le dépôt

3. Tout construire et lancer :

   ```bash
   docker compose up --build
   ```

   La première fois, compter 10 à 20 minutes (construction de l'APK).

| Quoi | Adresse |
|---|---|
| Site web | http://localhost:8081 |
| APK Android | http://localhost:8081/client.apk |
| API | http://localhost:8080/api/v1 |
| Doc de l'API (OpenAPI) | http://localhost:8080/docs/api |

Pour tout arrêter : `docker compose down`.

### Lancer le workflow de démo

Après avoir créé un compte et connecté Google sur le site :

```bash
docker compose exec api php artisan workflows:run <id utilisateur> "expediteur@important.com"
```

Ajouter `--fake` pour simuler le mail reçu au lieu de lire Gmail.

## Documentation

- [Architecture](docs/architecture.md)
- [Planning et tâches](docs/planning.md)
- [Organisation du projet](docs/project-management.md)
- [Questions d'architecture](docs/architecture-questions.md)
- Choix techniques : [front-end](docs/tech-choices/frontend.md), [back-end](docs/tech-choices/backend.md), [base de données](docs/tech-choices/choix-base-de-donnees.md)
