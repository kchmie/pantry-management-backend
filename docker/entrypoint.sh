#!/bin/sh
set -eu

if [ "${APP_ENV:-local}" = "production" ]; then
    php artisan config:cache
    php artisan route:cache
    php artisan event:cache
fi

exec docker-php-entrypoint "$@"
