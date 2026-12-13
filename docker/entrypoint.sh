#!/bin/sh
set -eu

port="${PORT:-8080}"
sed -i "s/^Listen .*/Listen ${port}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]\+>/<VirtualHost *:${port}>/" /etc/apache2/sites-available/000-default.conf

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache || true

if [ ! -e public/storage ]; then
    php artisan storage:link --no-interaction || true
fi

if [ -n "${APP_KEY:-}" ]; then
    php artisan config:cache --no-interaction || true
    php artisan view:cache --no-interaction || true
fi

exec "$@"
