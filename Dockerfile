# syntax=docker/dockerfile:1

FROM node:24-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci
COPY vite.config.ts tsconfig.json ./
COPY resources ./resources
RUN npm run build

FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY . .
RUN rm -rf tests phpunit.xml phpstan.neon resources/js resources/css \
    && composer dump-autoload --no-dev --classmap-authoritative --no-scripts

# Used by "docker compose run --rm tests" only.
FROM serversideup/php:8.5-fpm-nginx AS test
COPY --chown=www-data:www-data . .
RUN composer install --prefer-dist --no-interaction --no-scripts && php artisan package:discover
CMD ["php", "artisan", "test"]

# PHP-FPM and nginx in one unprivileged container, with pdo_pgsql and OPcache included.
FROM serversideup/php:8.5-fpm-nginx AS app
COPY --chown=www-data:www-data --from=vendor /app ./
COPY --chown=www-data:www-data --from=assets /app/public/build ./public/build
COPY --chmod=755 docker/60-seed-demo-data.sh /etc/entrypoint.d/60-seed-demo-data.sh
RUN php artisan package:discover
