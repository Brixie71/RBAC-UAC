#!/bin/sh
set -eu

cd /var/www/html

mkdir -p \
    storage/app/public \
    storage/app/private \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    storage/oauth \
    bootstrap/cache

if [ ! -L public/storage ]; then
    ln -s ../storage/app/public public/storage
fi

if [ "${UAC_RUN_MIGRATIONS:-false}" = "true" ]; then
    attempt=1
    until php artisan migrate --force --no-interaction; do
        if [ "$attempt" -ge 10 ]; then
            echo "Migration failed after $attempt attempts." >&2
            exit 1
        fi
        echo "Migration attempt $attempt failed. Retrying in 3 seconds." >&2
        attempt=$((attempt + 1))
        sleep 3
    done
fi

if [ "${UAC_ENSURE_OAUTH_KEYS:-false}" = "true" ]; then
    if [ ! -s storage/oauth/oauth-private.key ] || [ ! -s storage/oauth/oauth-public.key ]; then
        php artisan passport:keys --force --no-interaction
        chmod 600 storage/oauth/oauth-private.key
        chmod 660 storage/oauth/oauth-public.key
    fi
fi

chown -R www-data:www-data storage bootstrap/cache

exec "$@"
