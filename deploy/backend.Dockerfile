# UniCircle API: PHP-FPM with the Laravel app inside. Build context: backend/
FROM composer:2 AS composer

FROM php:8.3-fpm-alpine AS base
RUN docker-php-ext-install pdo_mysql opcache
COPY --from=composer /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY composer.json composer.lock ./

# The real server: no test tools, no demo data generator.
FROM base AS production-vendor
RUN composer install --no-dev --no-interaction --no-progress --no-scripts --no-autoloader

# The throwaway copy that "./unicircle check" tests: it needs the demo data generator.
FROM base AS check-vendor
RUN composer install --no-interaction --no-progress --no-scripts --no-autoloader

FROM production-vendor AS production
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts && chown -R www-data:www-data storage bootstrap/cache
ENTRYPOINT ["app-start"]
CMD ["php-fpm"]

FROM check-vendor AS check
COPY . .
RUN composer dump-autoload --optimize --no-scripts && chown -R www-data:www-data storage bootstrap/cache
ENTRYPOINT ["app-start"]
CMD ["php-fpm"]
