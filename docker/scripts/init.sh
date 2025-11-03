#!/usr/bin/env bash
set -euo pipefail

# -----------------------------------------------
# Détecter la racine Laravel
# -----------------------------------------------
HERE="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$HERE" || exit 1
source "${HERE}/docker/scripts/helpers.sh"

# Vérifier Laravel
if [ ! -f "artisan" ]; then
    error "Aucun fichier 'artisan' trouvé. Ce répertoire ne semble pas être un projet Laravel."
else
    log "artisan détecté ✅"
fi

# Setup .env
bash "${HERE}/docker/scripts/setup_env.sh"

# Charger variables depuis .env
export $(grep -E '^[A-Z0-9_]+=.*' .env | xargs || true)
APP_PORT=${APP_PORT:-8080}
PROJECT_NAME=${PROJECT_NAME:-laravel_app}
CONTAINER_SUFFIX=${CONTAINER_SUFFIX:-$(date +%s)}

log "Port choisi: $APP_PORT"
log "Nom du projet: $PROJECT_NAME"
log "Suffix container: $CONTAINER_SUFFIX"

# -----------------------------------------------
# Nettoyer automatiquement les conteneurs existants et orphelins
# -----------------------------------------------
log "Nettoyage des conteneurs existants et orphelins..."
DC_CMD="docker compose"
if command -v docker-compose >/dev/null 2>&1; then
    DC_CMD="docker-compose"
fi

# Down complet avec volumes et suppression orphelins
$DC_CMD down --remove-orphans --volumes || true

# Supprimer tout conteneur restant avec le préfixe du projet
EXISTING_CIDS=$(docker ps -a -q --filter "name=${PROJECT_NAME}_")
if [ -n "$EXISTING_CIDS" ]; then
    docker rm -f $EXISTING_CIDS
    log "Conteneurs existants supprimés ✅"
fi

# -----------------------------------------------
# Lancer Docker Compose
# -----------------------------------------------
log "Lancement des services via: $DC_CMD up -d --build"
$DC_CMD up -d --build

# -----------------------------------------------
# Fix permissions storage & bootstrap/cache
# -----------------------------------------------
APP_CID="$(docker ps -qf "name=${PROJECT_NAME}_${CONTAINER_SUFFIX}_app")"
if [ -n "$APP_CID" ]; then
    log "Fix permissions storage & bootstrap/cache"
    docker exec "$APP_CID" bash -lc "chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache"

    # Générer APP_KEY si absent
    if ! docker exec "$APP_CID" bash -lc "php artisan key:show >/dev/null 2>&1"; then
        log "Génération APP_KEY..."
        docker exec "$APP_CID" bash -lc "php artisan key:generate --force"
    else
        log "APP_KEY déjà présent ✅"
    fi
else
    warn "Impossible de trouver le conteneur app avec le nom ${PROJECT_NAME}_${CONTAINER_SUFFIX}_app"
fi

log "✅ Services démarrés. Application accessible sur http://localhost:${APP_PORT}"
