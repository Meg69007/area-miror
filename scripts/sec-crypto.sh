#!/bin/sh
set -e

TOKEN="faux-token-google-demo"
EMAIL="demo-sec-crypto@example.com"

sql() {
    docker compose exec -T postgres psql -U area -tAc "$1"
}

app() {
    docker compose exec -T "$@"
}

read_token() {
    app "$@" php artisan tinker --execute "try { echo 'lisible : ' . Modules\Services\Models\ServiceConnection::where('user_id', $USER_ID)->first()->access_token; } catch (Throwable \$e) { echo 'REFUSÉ : ' . \$e->getMessage(); }"
}

count_in_dump() {
    docker compose exec -T postgres pg_dump -U area area | grep -c "$TOKEN" || true
}

echo "1. Préparation"
sql "delete from users where email = '$EMAIL'" > /dev/null
USER_ID=$(sql "insert into users (name, email, password) values ('demo', '$EMAIL', 'x') returning id" | head -1)
echo "   Utilisateur de démo : $USER_ID"

echo
echo "2. AVANT : le token est écrit en clair, comme sans protection"
sql "insert into service_connections (user_id, provider, access_token, scopes) values ($USER_ID, 'google', '$TOKEN', '[]')" > /dev/null
echo "   Le token apparaît $(count_in_dump) fois dans le dump de la base"
sql "delete from service_connections where user_id = $USER_ID" > /dev/null

echo
echo "3. APRÈS : le token est enregistré par l'application"
app api php artisan tinker --execute "Modules\Services\Models\ServiceConnection::create(['user_id' => $USER_ID, 'provider' => 'google', 'access_token' => '$TOKEN', 'scopes' => []]);"
echo "   Le token apparaît $(count_in_dump) fois dans le dump de la base"
echo "   La base contient : $(sql "select left(access_token, 50) from service_connections where user_id = $USER_ID")..."
printf "   Pour l'application, le token est "
read_token api

echo
echo "4. Un attaquant modifie un caractère du token chiffré en base"
sql "update service_connections set access_token = substr(access_token, 1, 59) || '!' || substr(access_token, 61) where user_id = $USER_ID" > /dev/null
printf "   Pour l'application, le token est "
read_token api

echo
echo "5. Changement de clé"
sql "delete from service_connections where user_id = $USER_ID" > /dev/null
app api php artisan tinker --execute "Modules\Services\Models\ServiceConnection::create(['user_id' => $USER_ID, 'provider' => 'google', 'access_token' => '$TOKEN', 'scopes' => []]);"
OLD_KEY=$(grep '^APP_KEY=' .env | cut -d= -f2-)
NEW_KEY="base64:$(openssl rand -base64 32)"
printf "   "
app -e APP_KEY="$NEW_KEY" -e APP_PREVIOUS_KEYS="$OLD_KEY" api php artisan tokens:reencrypt
printf "   Avec la nouvelle clé seule, le token est "
read_token -e APP_KEY="$NEW_KEY" -e APP_PREVIOUS_KEYS= api
printf "   Avec l'ancienne clé seule, le token est "
read_token api

echo
echo "6. Logs"
echo "   Le token apparaît $(docker compose logs 2>&1 | grep -c "$TOKEN" || true) fois dans les logs de tous les conteneurs"

echo
echo "7. Nettoyage"
sql "delete from users where id = $USER_ID" > /dev/null
echo "   Utilisateur de démo supprimé"
