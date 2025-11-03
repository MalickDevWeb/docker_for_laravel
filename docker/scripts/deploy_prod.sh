#!/usr/bin/env bash
set -euo pipefail

# -----------------------------------------------
# Toujours à la racine Laravel
# -----------------------------------------------
HERE="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$HERE" || exit 1

source "${HERE}/docker/scripts/helpers.sh"

# -----------------------------------------------
# Vérifier artisan
# -----------------------------------------------
if [ ! -f "artisan" ]; then
    error "Aucun fichier 'artisan' trouvé. Ce répertoire n'est pas un projet Laravel."
else
    log "artisan détecté ✅"
fi

# -----------------------------------------------
# Vérifier ou créer .env.production
# -----------------------------------------------
PROD_ENV=".env.production"
if [ ! -f "$PROD_ENV" ]; then
    log "$PROD_ENV absent. Création interactive..."
    touch "$PROD_ENV"

    read -rp "Nom de la base production (DB_DATABASE): " PROD_DB
    read -rp "Utilisateur DB production (DB_USERNAME): " PROD_USER
    read -rsp "Mot de passe DB production (DB_PASSWORD): " PROD_PASS
    echo
    read -rp "Hôte DB production (DB_HOST, ex: prod-db-host): " PROD_HOST
    read -rp "Port DB production (DB_PORT, default 5432): " PROD_PORT
    PROD_PORT=${PROD_PORT:-5432}

    cat > "$PROD_ENV" <<EOL
APP_ENV=production
APP_DEBUG=false
APP_KEY=

DB_CONNECTION=pgsql
DB_HOST=$PROD_HOST
DB_PORT=$PROD_PORT
DB_DATABASE=$PROD_DB
DB_USERNAME=$PROD_USER
DB_PASSWORD=$PROD_PASS
EOL

    log "$PROD_ENV créé ✅"
else
    log "$PROD_ENV trouvé, on l'utilise ✅"
fi

# -----------------------------------------------
# Exporter les variables prod
# -----------------------------------------------
export $(grep -E '^[A-Z0-9_]+=.*' "$PROD_ENV" | xargs || true)
log "Variables production exportées ✅"

# -----------------------------------------------
# Demander confirmation avant de pousser
# -----------------------------------------------
echo
log "⚠️ Attention : cette opération va écraser la base production !"
read -rp "Confirmez-vous le push de votre base locale vers la prod ? (oui/non) : " CONFIRM
if [[ "$CONFIRM" != "oui" ]]; then
    log "Opération annulée"
    exit 0
fi

# -----------------------------------------------
# Déterminer conteneur local DB
# -----------------------------------------------
LOCAL_DB_CID=$(docker ps -qf "name=${PROJECT_NAME}_.*_db")
if [ -z "$LOCAL_DB_CID" ]; then
    error "Impossible de trouver le conteneur local DB."
fi
log "Conteneur local DB : $LOCAL_DB_CID"

# -----------------------------------------------
# Dump DB locale et push vers prod
# -----------------------------------------------
TMP_DUMP="/tmp/${PROJECT_NAME}_local_dump.sql"

log "Dump de la base locale..."
docker exec "$LOCAL_DB_CID" pg_dump -U "${DB_USERNAME}" -Fc "${DB_DATABASE}" > "$TMP_DUMP"

log "Connexion à la base prod et restauration..."
PGPASSWORD=$DB_PASSWORD pg_restore --host="$DB_HOST" --port="$DB_PORT" --username="$DB_USERNAME" --dbname="$DB_DATABASE" --clean --no-owner "$TMP_DUMP"

log "✅ Base locale poussée vers production avec succès !"

# -----------------------------------------------
# Nettoyer dump temporaire
# -----------------------------------------------
rm -f "$TMP_DUMP"
log "Dump temporaire supprimé ✅"
