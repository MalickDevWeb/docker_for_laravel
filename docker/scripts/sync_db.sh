#!/usr/bin/env bash
set -euo pipefail


# Script sûr pour synchroniser DB. Propose sauvegarde distante avant écrasement.
source "$(dirname "$0")/helpers.sh"


if [ ! -f "artisan" ]; then
error "Ce script doit être lancé depuis la racine du projet Laravel (contenant 'artisan')."
fi


read -p "Action (push=local->remote / pull=remote->local): " ACTION
if [[ "$ACTION" != "push" && "$ACTION" != "pull" ]]; then
error "Action invalide. Utilise 'push' ou 'pull'."
fi


read -p "Hôte distant (ex: example.com): " HOST
read -p "Utilisateur SSH distant: " USER
read -p "Nom DB distante: " DB_REMOTE
read -s -p "Mot de passe Postgres distant: " PGPASS
echo


LOCAL_DUMP="/tmp/local_dump_$(date +%s).sql"
REMOTE_DUMP="/tmp/remote_dump_$(date +%s).sql"


if [ "$ACTION" == "push" ]; then
log "Dump de la base locale via conteneur db..."
# dump local DB (dockerized)
docker exec -i $(docker ps -qf "name=${PROJECT_NAME:-laravel_db}_${CONTAINER_SUFFIX}") pg_dump -U ${DB_USERNAME:-laravel} ${DB_DATABASE:-laravel} > "$LOCAL_DUMP"


log "Sauvegarde de la base distante (optionnelle)..."
read -p "Souhaitez-vous sauvegarder la DB distante avant écrasement ? (y/n): " confirm
if [ "$confirm" = "y" ]; then
ssh "$USER@$HOST" "pg_dump -U $USER $DB_REMOTE > $REMOTE_DUMP"
log "Sauvegarde distante enregistrée sous $REMOTE_DUMP"
fi


log "Transfert du dump vers $HOST"
scp "$LOCAL_DUMP" "$USER@$HOST:/tmp/"


log "Restauration distante..."
# utilise PGPASSFILE pour sécurité
ssh "$USER@$HOST" "echo '$HOST:5432:$DB_REMOTE:$DB_USERNAME:$PGPASS' > /tmp/.pgpass && chmod 600 /tmp/.pgpass && PGPASSFILE=/tmp/.pgpass psql -h localhost -U $DB_USERNAME -d $DB_REMOTE -f /tmp/$(basename "$LOCAL_DUMP")"


log "Nettoyage..."
rm -f "$LOCAL_DUMP"
log "Push terminé."
fi


if [ "$ACTION" == "pull" ]; then
log "Dump de la base distante..."
ssh "$USER@$HOST" "pg_dump -U $DB_USERNAME $DB_REMOTE > $REMOTE_DUMP"
scp "$USER@$HOST:$REMOTE_DUMP" "/tmp/"


log "Restauration locale (dockerized)..."
docker exec -i $(docker ps -qf "name=${PROJECT_NAME:-laravel_db}_${CONTAINER_SUFFIX}") psql -U ${DB_USERNAME:-laravel} -d ${DB_DATABASE:-laravel} -f /dev/