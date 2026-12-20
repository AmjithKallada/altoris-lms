
#!/bin/sh

set -e

cd /var/www/html

echo "Starting Laravel application..."

# Create required Laravel directories
mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

# Set permissions
chown -R www-data:www-data storage bootstrap/cache

# Run migrations only when enabled
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then

    echo "Running Laravel database migrations..."

    su -s /bin/sh www-data -c \
        'php artisan migrate --force'

fi

# Clear old configuration cache
php artisan config:clear

# Cache production configuration
php artisan config:cache

echo "Laravel initialization completed."

# Start Apache
exec docker-php-entrypoint "$@"
