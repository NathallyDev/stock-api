#!/bin/sh
# Prepara o projeto na primeira subida do container e depois inicia o PHP-FPM.
set -e

cd /var/www/html

[ -f .env ] || cp .env.example .env
[ -d vendor ] || composer install --no-interaction --prefer-dist

grep -q '^APP_KEY=base64:' .env || php artisan key:generate --force

echo "Aguardando o MySQL em ${DB_HOST}:${DB_PORT}..."
until mysqladmin ping -h"$DB_HOST" -P"$DB_PORT" -u"$DB_USERNAME" -p"$DB_PASSWORD" --silent 2>/dev/null; do
  sleep 2
done

php artisan migrate --force

if [ "$SEED_DEMO" = "true" ]; then
  php artisan db:seed --force
fi

chown -R www-data:www-data storage bootstrap/cache

exec "$@"
