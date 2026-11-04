FROM php:8.3-apache

ENV DEBIAN_FRONTEND=noninteractive

# System dependencies for Composer and mbstring
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libonig-dev \
    && rm -rf /var/lib/apt/lists/*

# Core PHP extensions required by Laravel.
# GD/WebP is intentionally not compiled here to keep the Railway build reliable.
# Static catalog images still display normally; admin image upload can be added later.
RUN docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring

RUN a2enmod rewrite headers

# mod_php requires the prefork MPM. Make sure only one MPM is enabled,
# otherwise Apache fails with "More than one MPM loaded".
RUN a2dismod mpm_event mpm_worker || true
RUN a2enmod mpm_prefork

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /var/www/html

# Install dependencies first so Docker can cache this layer
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --no-scripts \
    --no-autoloader

# Application source
COPY . .

RUN composer dump-autoload --optimize --no-dev --no-scripts \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache public/images/products \
    && chmod -R ug+rwX storage bootstrap/cache public/images/products

# Apache: serve /public on port 8080
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
RUN sed -ri 's/^Listen 80$/Listen 8080/' /etc/apache2/ports.conf

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 8080

CMD ["/usr/local/bin/entrypoint.sh"]
