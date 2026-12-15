
FROM php:8.4-cli-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates libicu-dev libzip-dev libsqlite3-dev unzip \
    && docker-php-ext-install -j"$(nproc)" intl zip bcmath pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-scripts \
    --no-autoloader \
    --prefer-dist \
    --no-interaction

COPY . .

RUN rm -f bootstrap/cache/*.php \
    && composer dump-autoload --optimize --no-dev --no-scripts \
    && php artisan package:discover --ansi \
    && mkdir -p storage/framework/cache/data \
       storage/framework/sessions \
       storage/framework/views \
       storage/logs \
       bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache \
    && chmod +x Docker/entrypoint.sh

ENV APP_ENV=production \
    APP_DEBUG=false \
    SESSION_DRIVER=file \
    LOG_CHANNEL=stderr

EXPOSE 10000

ENTRYPOINT ["Docker/entrypoint.sh"]
