#!/bin/sh
set -e

# Vérifie si APP_KEY est vide avant de la régénérer
if [ -z "$APP_KEY" ] || [ "$APP_KEY" = "SomeRandomString" ]; then
    echo "🔑 Génération automatique de la clé Laravel..."
    php artisan key:generate --force
fi

echo "🧹 Nettoyage du cache Laravel..."
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear

echo "🚀 Démarrage de PHP-FPM..."
exec "$@"
