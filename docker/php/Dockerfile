# ===========================================================
# 1️⃣ Version PHP configurable
# ===========================================================
ARG PHP_VERSION=8.3
FROM php:${PHP_VERSION}-fpm

# ===========================================================
# 2️⃣ Variables utilisateur pour permissions
# ===========================================================
ARG WWWUSER=www-data
ARG WWWGROUP=www-data

# ===========================================================
# 3️⃣ Installation des dépendances système
# ===========================================================
RUN apt-get update && apt-get install -y \
    git curl zip unzip libpq-dev libpng-dev libonig-dev libxml2-dev \
    gnupg2 procps lsof libzip-dev \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# ===========================================================
# 4️⃣ Extensions PHP nécessaires à Laravel
# ===========================================================
RUN docker-php-ext-install pdo pdo_pgsql bcmath gd sockets zip

# ===========================================================
# 5️⃣ Installer Composer depuis image officielle
# ===========================================================
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# ===========================================================
# 6️⃣ Définir le répertoire de travail
# ===========================================================
WORKDIR /var/www/html

# ===========================================================
# 7️⃣ Copier tous les fichiers du projet
# ===========================================================
COPY . /var/www/html

# ===========================================================
# 8️⃣ Installer les dépendances Laravel
# ===========================================================
RUN composer install --no-interaction --prefer-dist --no-dev --optimize-autoloader || true

# ===========================================================
# 9️⃣ Génération automatique de la clé APP_KEY au build
# ===========================================================
RUN php artisan key:generate --force && \
    php artisan config:clear && \
    php artisan cache:clear && \
    php artisan route:clear && \
    php artisan view:clear || true

# ===========================================================
# 🔟 Permissions sur storage et cache
# ===========================================================
RUN chown -R ${WWWUSER}:${WWWGROUP} /var/www/html/storage /var/www/html/bootstrap/cache || true
RUN chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache || true

# ===========================================================
# 11️⃣ Expose PHP-FPM
# ===========================================================
EXPOSE 9000

# ===========================================================
# 12️⃣ Utiliser ton entrypoint existant
# ===========================================================
# On copie ton script déjà présent dans docker/scripts/
COPY docker/scripts/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh
ENTRYPOINT ["entrypoint.sh"]

# ===========================================================
# 13️⃣ Commande par défaut
# ===========================================================
CMD ["php-fpm"]
