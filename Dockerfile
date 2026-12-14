FROM php:8.3-cli

ENV DEBIAN_FRONTEND=noninteractive

# System dependencies for Composer and mbstring
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libonig-dev \
        libjpeg62-turbo-dev libpng-dev libwebp-dev libavif-dev \
    && rm -rf /var/lib/apt/lists/*

# WebP conversion for admin uploads.
RUN docker-php-ext-configure gd --with-jpeg --with-webp --with-avif \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring gd pcntl \
    && printf 'upload_max_filesize=4M\npost_max_size=45M\nmemory_limit=256M\n' > "$PHP_INI_DIR/conf.d/shop.ini"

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
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache public/images/products/uploads \
    && chown -R www-data:www-data storage bootstrap/cache public/images/products \
    && chmod -R ug+rwX storage bootstrap/cache public/images/products

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 8080

CMD ["/usr/local/bin/entrypoint.sh"]
