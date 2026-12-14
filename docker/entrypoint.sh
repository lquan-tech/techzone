#!/bin/bash
set -e

cd /var/www/html

echo "==> Discovering packages..."
php artisan package:discover --ansi

echo "==> Running migrations (catalog and inventory are managed separately)..."
attempt=1
while ! php artisan migrate --force --no-interaction; do
    if [ "$attempt" -ge 30 ]; then
        echo "Database migration failed after 30 attempts."
        exit 1
    fi
    echo "Database is not ready (attempt $attempt/30), retrying in 2s..."
    attempt=$((attempt + 1))
    sleep 2
done

echo "==> Caching config, routes and views..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data storage bootstrap/cache public/images/products 2>/dev/null || true

PORT="${PORT:-8080}"
echo "==> Starting Laravel on port ${PORT}..."
php artisan serve --host=0.0.0.0 --port="${PORT}" &
web=$!
php artisan schedule:work &
scheduler=$!
php artisan queue:work --sleep=3 --tries=3 --timeout=60 &
worker=$!
trap 'kill "$web" "$scheduler" "$worker" 2>/dev/null || true' EXIT
trap 'exit 0' TERM INT
# Restart the container if any of the required processes stops.
wait -n "$web" "$scheduler" "$worker" || exit 1
exit 1
