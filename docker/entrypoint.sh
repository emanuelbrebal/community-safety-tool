#!/bin/sh
# Boot do contêiner: migrações, dados de referência e, na demonstração, dados demo.
set -e
php artisan config:cache
php artisan migrate --force
php artisan db:seed --class=ReferenceSeeder --force
if [ "$APP_DEMO" = "true" ]; then
    php artisan demo:reset
fi
chown -R www-data:www-data storage bootstrap/cache
exec "$@"
