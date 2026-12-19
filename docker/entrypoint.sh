#!/bin/sh
set -eu

export PORT="${PORT:-8080}"
envsubst '${PORT}' < /etc/nginx/templates/default.conf.template > /etc/nginx/http.d/default.conf

DB_PATH="${DB_DATABASE:-/data/database.sqlite}"
DB_DIR="$(dirname "$DB_PATH")"
mkdir -p "$DB_DIR" /var/www/html/storage/framework/cache /var/www/html/storage/framework/sessions /var/www/html/storage/framework/views /var/www/html/storage/logs

if [ ! -f "$DB_PATH" ]; then
    touch "$DB_PATH"
fi

chown -R www-data:www-data "$DB_DIR" /var/www/html/storage /var/www/html/bootstrap/cache

su -s /bin/sh www-data -c "php artisan package:discover --ansi || true"
su -s /bin/sh www-data -c "php artisan migrate --force"
su -s /bin/sh www-data -c "php artisan config:cache && php artisan route:cache && php artisan view:cache"

exec "$@"
