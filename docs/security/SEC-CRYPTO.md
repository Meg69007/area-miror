# SEC-CRYPTO : chiffrement au repos

Fiche de preuve au format du sujet. Responsable : Gabriel. Le chiffrement est fait dans le modèle `ServiceConnection` du module Services.

## Feature

- **Identifiant :** SEC-CRYPTO
- **Ce qu'on démontre :** avec une copie de la base, un attaquant ne peut pas utiliser les tokens Google, Microsoft, Spotify, GitHub et Discord de nos utilisateurs.

Données sensibles de la base :

- les tokens des services (`service_connections`) : ils donnent accès aux comptes des utilisateurs, **chiffrés** ;
- les mots de passe (`users`) : hachés par Laravel ;
- les tokens de connexion à l'API (`personal_access_tokens`) : hachés par Sanctum ;
- les e-mails et le contenu des événements : en clair (voir Limites).

## Scénario d'attaque

L'attaquant récupère une copie de la base (une sauvegarde qui traîne, un dump oublié). Il cherche les tokens pour agir sur les comptes des utilisateurs, ou modifie un token en base pour tromper l'application.

Sans protection, les tokens sont lisibles dans le dump et utilisables tout de suite.

## Reproduction

Avec le projet lancé :

```sh
./scripts/sec-crypto.sh
```

Le script utilise un faux token et un utilisateur de démo qu'il supprime à la fin. Il :

1. écrit le token en clair, comme sans protection, et le cherche dans `pg_dump` ;
2. enregistre le token par l'application et le cherche à nouveau ;
3. modifie un caractère du token chiffré en SQL et essaie de le relire ;
4. change la clé et relit avec la nouvelle clé, puis avec l'ancienne ;
5. cherche le token dans les logs.

Les mêmes points sont testés dans `backend/tests/Feature/TokenEncryptionTest.php`.

## Preuve observée

Sortie du script le 15 décembre 2026 :

```
2. AVANT : le token est écrit en clair, comme sans protection
   Le token apparaît 1 fois dans le dump de la base

3. APRÈS : le token est enregistré par l'application
   Le token apparaît 0 fois dans le dump de la base
   La base contient : eyJpdiI6IlZDWHUvVEtSekgvSEhtbjdvZkM0MGc9PSIsInZhbH...
   Pour l'application, le token est lisible : faux-token-google-demo

4. Un attaquant modifie un caractère du token chiffré en base
   Pour l'application, le token est REFUSÉ : The payload is invalid.

5. Changement de clé
   Avec la nouvelle clé seule, le token est lisible : faux-token-google-demo
   Avec l'ancienne clé seule, le token est REFUSÉ : The MAC is invalid.

6. Logs
   Le token apparaît 0 fois dans les logs de tous les conteneurs
```

## Protection

- Les tokens sont chiffrés par le cast `encrypted` de Laravel dans `backend/Modules/Services/app/Models/ServiceConnection.php`.
- Chiffrement AES-256-CBC avec une signature HMAC : si le token est modifié, il est refusé (format cassé ou signature qui ne correspond plus).
- La clé est `APP_KEY`, seulement dans `.env` (ignoré par git), jamais dans le dépôt ni dans la base.
- Les tokens ne sont jamais renvoyés en JSON (`$hidden`).

Mettre la clé en place :

```sh
echo "base64:$(openssl rand -base64 32)"
```

Puis la coller dans `.env` à la ligne `APP_KEY=`.

Changer la clé :

1. Mettre l'ancienne clé dans `APP_PREVIOUS_KEYS` et la nouvelle dans `APP_KEY`, puis `docker compose up -d`.
2. Rechiffrer les tokens : `docker compose exec api php artisan tokens:reencrypt`.
3. Vider `APP_PREVIOUS_KEYS` et relancer.

Si la clé est perdue, les utilisateurs doivent rebrancher leurs services. Le reste n'est pas perdu.

## Vérification

On relance le script sur le produit protégé : le dump ne contient plus le token (0 au lieu de 1), un token modifié est refusé, l'ancienne clé ne lit plus les tokens rechiffrés, et les logs ne contiennent pas le token.

## Limites

- Ça protège une copie de la base, pas un serveur piraté : il a aussi la clé.
- La clé est dans `.env`, pas dans un coffre-fort à clés.
- La même clé sert à tout Laravel, pas seulement aux tokens.
- Seuls les tokens sont chiffrés, le contenu des événements est en clair.
