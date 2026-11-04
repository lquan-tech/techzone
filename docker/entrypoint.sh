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

echo "==> Caching config, routes and views..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data storage bootstrap/cache public/images/products 2>/dev/null || true

# Railway injects PORT; make Apache listen on it (default 8080).
PORT="${PORT:-8080}"
sed -ri "s/^Listen 8080$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \\*:8080>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# mod_php only works with prefork; make sure no other MPM is enabled.
echo "==> Ensuring only the prefork MPM is enabled..."
a2dismod mpm_event mpm_worker >/dev/null 2>&1 || true
a2enmod mpm_prefork >/dev/null 2>&1 || true
apache2ctl -M 2>/dev/null | grep -E 'mpm_' || true

echo "==> Starting Apache on port ${PORT}..."
exec apache2-foreground
