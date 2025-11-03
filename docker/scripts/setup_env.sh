#!/usr/bin/env bash
set -euo pipefail

# -----------------------------------------------
# Toujours utiliser la racine Laravel absolue
# -----------------------------------------------
HERE="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$HERE" || exit 1

source "${HERE}/docker/scripts/helpers.sh"

# -----------------------------------------------
# Vérifier la présence d'un projet Laravel
# -----------------------------------------------
if [ ! -f "artisan" ]; then
    error "Aucun fichier 'artisan' trouvé. Ce répertoire ne semble pas être un projet Laravel."
else
    log "artisan détecté ✅"
fi

# -----------------------------------------------
# Créer .env si absent
# -----------------------------------------------
if [ ! -f ".env" ]; then
    log ".env manquant -- création depuis .env.example si disponible"
    if [ -f ".env.example" ]; then
        cp .env.example .env
    else
        touch .env
    fi
fi

# -----------------------------------------------
# Set PROJECT_NAME si absent
# -----------------------------------------------
if ! grep -q "^PROJECT_NAME=" .env 2>/dev/null; then
    env_put PROJECT_NAME "$(basename "$PWD")"
fi

# Charger PROJECT_NAME depuis .env
export $(grep -E '^PROJECT_NAME=' .env | xargs)

# -----------------------------------------------
# Detect and persist APP_PORT
# -----------------------------------------------
if ! grep -q "^APP_PORT=" .env 2>/dev/null; then
    PORT=$(bash ./docker/scripts/detect_free_port.sh 8080 8180)
    env_put APP_PORT "$PORT"
    log "Port configuré: $PORT"
else
    PORT=$(grep '^APP_PORT=' .env | cut -d= -f2)
fi

# -----------------------------------------------
# Variables DB par défaut
# -----------------------------------------------
env_put DB_CONNECTION "pgsql"
env_put DB_HOST "db"
env_put DB_PORT "5432"
env_put DB_DATABASE "${DB_DATABASE:-laravel}"
env_put DB_USERNAME "${DB_USERNAME:-laravel}"
env_put DB_PASSWORD "${DB_PASSWORD:-secret}"

# -----------------------------------------------
# Générer suffixe unique tant qu'il existe déjà
# -----------------------------------------------
# Générer suffixe unique basé sur timestamp + petit hash
SUFFIX=$(date +"%Y%m%d%H%M%S")_$(head /dev/urandom | tr -dc a-f0-9 | head -c4)
env_put CONTAINER_SUFFIX "$SUFFIX"
export CONTAINER_SUFFIX=$SUFFIX
log "Suffix container généré: $SUFFIX"


# -----------------------------------------------
# Exporter pour usage dans init.sh
# -----------------------------------------------
export APP_PORT="$PORT"
export CONTAINER_SUFFIX="$SUFFIX"
export PROJECT_NAME

log ".env prêt ✅"
