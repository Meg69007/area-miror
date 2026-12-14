# Services connectés (OAuth2)

Comment un utilisateur relie son compte Google (puis Microsoft, Spotify, GitHub, Discord) à AREA, et comment on garde les clés hors du dépôt.

## Le flux en bref

```
Web / mobile               API AREA                          Google
     │ GET /services/google/connect (token AREA)                │
     │─────────────────────────>│ crée un state (10 min, 1 usage)│
     │ { url }                  │                                │
     │<─────────────────────────│                                │
     │ ouvre url ─────────────────────────────────────────────────>│ connexion + accord
     │ 302 /services/google/callback?code&state <─────────────────│
     │─────────────────────────>│ vérifie le state → user        │
     │                          │ code + secret ────────────────>│
     │                          │ access + refresh token <───────│
     │                          │ enregistre (chiffré)           │
     │ 302 FRONTEND_URL/services?service=google&status=connected │
     │<─────────────────────────│                                │
```

- Le **state** sert à deux choses : il bloque les fausses redirections (CSRF), et il dit à quel utilisateur AREA appartient le callback. Une redirection du navigateur n'envoie pas le token AREA.
- Le **code** passe par le navigateur, mais il ne vaut rien sans le `client_secret`, qui reste sur le serveur.
- Les **tokens** sont chiffrés en base avec `APP_KEY` (cast `encrypted`).

## Endpoints (pour le web et le mobile)

| Méthode | Route | Auth | Réponse |
|---|---|---|---|
| GET | `/api/v1/services/{service}/connect` | Sanctum | `{ "url": "https://accounts.google.com/..." }` : le client fait `window.location = url` |
| GET | `/api/v1/services/{service}/callback` | aucune (appelée par le service) | Redirige vers `FRONTEND_URL/services?service=google&status=connected`, ou `status=error&error=invalid_state \| access_denied \| oauth_failed` |
| GET | `/api/v1/connections` | Sanctum | `{ "data": [{ "service", "status", "account", "scopes", "connected_at" }] }`. `status` vaut `connected` ou `reconnect_required` |
| DELETE | `/api/v1/connections/{service}` | Sanctum | 204 |

Services disponibles aujourd'hui : `google`.

## Pour les connecteurs

Un connecteur ne lit jamais la table `service_connections` : il demande un token à `Modules\Services\Support\ServiceTokens`.

- `accessTokenFor($userId, Provider::Google)` donne un token valide et le renouvelle s'il expire dans moins d'une minute. Le renouvellement est protégé par un verrou : deux workers ne renouvellent jamais en même temps.
- Si l'accès a été révoqué (`invalid_grant`), la connexion passe en `reconnect_required` et une exception `ReconnectRequired` est levée. **Il ne faut pas réessayer** : l'utilisateur doit reconnecter le service.
- Une erreur réseau ou une erreur 5xx remonte telle quelle : elle est temporaire, et on peut réessayer.

Connecteur Google (`Modules/Connectors/app/Google`) :

| Classe | Type | Entrée | Sortie |
|---|---|---|---|
| `WeekendMailReceived` | Action | `check($userId, $since)` | Liste de `{ id, occurred_at, data: { from, from_name, from_email, subject, snippet, thread_id, message_id, received_at } }`. `id` est l'id Gmail : il est unique et sert à la déduplication |
| `CreateGmailDraft` | REAction | `to`, `subject`, `body`, `thread_id?`, `in_reply_to?` | `{ draft_id }` |
| `BlockCalendarSlot` | REAction | `title`, `start?` (ISO 8601), `duration_minutes?` (30), `description?` | `{ event_id, link, start }`. Sans `start`, le créneau est mis au prochain jour ouvré à 9 h |

Les deux REActions implémentent `Modules\Engine\Contracts\Reaction` (ADR 2) : le moteur (`WorkflowRunner`) les appelle sans savoir que c'est Google. Le moteur passe tous les paramètres sous forme de texte, et les REActions les convertissent elles-mêmes (par exemple `"45"` → 45 minutes). `GoogleWorkflowTest` fait tourner le workflow de démo avec les vraies classes Google.

Le fuseau horaire utilisé (pour « le week-end » et « 9 h ») est `CONNECTORS_TIMEZONE`, par défaut `Europe/Paris`.

## Les secrets (SYS-SECRETS)

- Les vraies valeurs vont **uniquement** dans `backend/.env`, qui est ignoré par Git. `backend/.env.example` liste les mêmes variables, avec de fausses valeurs.
- Les clés ne s'envoient pas sur Discord ni par mail : on les partage par un gestionnaire de mots de passe.
- La CI (`.github/workflows/secrets.yml`) scanne tout l'historique avec gitleaks. Une PR qui contient un secret échoue.
- Si une clé a fuité : on la **régénère** chez le service. La supprimer du dépôt ne suffit pas, elle reste dans l'historique.

## Créer les apps OAuth (P01)

L'adresse de callback à déclarer chez chaque service est `{APP_URL}/api/v1/services/{service}/callback`, par exemple `http://localhost:8000/api/v1/services/google/callback`. Il faut en déclarer une par environnement (local, déployé).

### Google

1. Sur [console.cloud.google.com](https://console.cloud.google.com), créer un projet « AREA ».
2. Dans **APIs & Services › Library**, activer **Gmail API** et **Google Calendar API**.
3. Dans **OAuth consent screen** : choisir le type *External*, remplir le nom de l'app et l'e-mail de support, puis ajouter les scopes `openid`, `email`, `gmail.readonly`, `gmail.compose` et `calendar.events`.
4. Laisser l'app **en mode Test** et ajouter les comptes Gmail de l'équipe dans **Test users**. Les scopes Gmail sont « restreints » : publier l'app demanderait une vérification par Google. En mode Test, seuls les testeurs peuvent se connecter, et les refresh tokens expirent au bout de 7 jours (il suffit de reconnecter).
5. Dans **Credentials › Create credentials › OAuth client ID** : choisir le type *Web application*, puis ajouter la redirect URI ci-dessus.
6. Copier l'ID et le secret dans `backend/.env` : `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`.

### Les autres (P2 / P3)

| Service | Console | À savoir |
|---|---|---|
| Microsoft | portal.azure.com › Entra ID › App registrations | Choisir « comptes de n'importe quel annuaire + comptes personnels » (tenant `common`). Scope `offline_access` obligatoire pour avoir un refresh token |
| Spotify | developer.spotify.com/dashboard | Mode développement : ajouter les utilisateurs à la main. Lancer une musique demande un compte Premium et un appareil actif |
| GitHub | Settings › Developer settings › OAuth Apps | Une seule redirect URI par OAuth App : créer une app par environnement |
| Discord | discord.com/developers/applications | Lire et poster dans un salon demande un **bot** (`DISCORD_BOT_TOKEN`), pas l'OAuth de l'utilisateur |
