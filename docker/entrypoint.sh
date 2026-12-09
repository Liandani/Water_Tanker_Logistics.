#!/bin/sh
set -e

cd /var/www/html

if [ ! -f .env ] && [ -f .env.example ]; then
    cp .env.example .env
fi

mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs storage/app/public bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

if [ ! -L public/storage ]; then
    php artisan storage:link || true
fi

if [ "${DB_CONNECTION}" = "mysql" ] && [ -n "${DB_HOST}" ]; then
    echo "Waiting for MySQL at ${DB_HOST}:${DB_PORT:-3306}..."
    MAX_TRIES=30
    COUNT=0
    until mysqladmin ping -h"${DB_HOST}" -P"${DB_PORT:-3306}" -u"${DB_USERNAME}" -p"${DB_PASSWORD}" --silent >/dev/null 2>&1; do
        COUNT=$((COUNT + 1))
        if [ "${COUNT}" -ge "${MAX_TRIES}" ]; then
            echo "MySQL did not become ready in time."
            exit 1
        fi
        sleep 2
    done
    echo "MySQL is ready!"
fi

if [ -z "${APP_KEY}" ] || [ "${APP_KEY}" = "base64:" ]; then
    php artisan key:generate --force || true
fi

php artisan migrate --force || true

exec apache2-foreground
