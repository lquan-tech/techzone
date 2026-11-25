#!/bin/sh
set -e

cd /var/www/html

echo "==> Discovering packages..."
php artisan package:discover --ansi

echo "==> Running migrations and seeding..."
attempt=1
while ! php artisan migrate --force --seed --no-interaction; do
    if [ "$attempt" -ge 30 ]; then
        echo "Database migration failed after 30 attempts."
        exit 1
    fi
    echo "Database is not ready (attempt $attempt/30), retrying in 2s..."
    attempt=$((attempt + 1))
    sleep 2
done

echo "==> Syncing catalog with CatalogSeeder..."
php artisan db:seed --class=CatalogSeeder --force --no-interaction || true

echo "==> Importing full catalog if needed..."
php artisan catalog:import-sql

echo "==> Restoring all real product images and homepage balance..."
php artisan catalog:restore-images

echo "==> Syncing real MobileCity & PhongVu catalog snapshots..."
php artisan catalog:sync-external

echo "==> Generating missing product images..."
php artisan products:missing-images

echo "==> Caching config, routes and views..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data storage bootstrap/cache public/images/products 2>/dev/null || true

PORT="${PORT:-8080}"
echo "==> Starting Laravel on port ${PORT}..."
exec php artisan serve --host=0.0.0.0 --port="${PORT}"
