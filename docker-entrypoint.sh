#!/bin/sh
set -e

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    su -s /bin/sh www-data -c 'php artisan migrate --force'
fi

exec docker-php-entrypoint "$@"
