# The PHP side of Iris. Each "FROM" is a stage; compose picks one with "target".

# ---- base: PHP with the extensions CodeIgniter needs -------------------------
FROM php:8.2-fpm-alpine AS base
RUN apk add --no-cache icu-libs icu-data-full \
 && apk add --no-cache --virtual .build icu-dev $PHPIZE_DEPS \
 && docker-php-ext-install -j"$(nproc)" intl mysqli \
 && apk del .build
COPY docker/backend/php.ini /usr/local/etc/php/conf.d/iris.ini
COPY docker/backend/entrypoint.sh /usr/local/bin/iris-entrypoint
# If Windows ever adds its own line endings to the script, take them out.
RUN sed -i 's/\r$//' /usr/local/bin/iris-entrypoint && chmod +x /usr/local/bin/iris-entrypoint
WORKDIR /app
ENTRYPOINT ["iris-entrypoint"]
CMD ["php-fpm"]

# ---- vendor: download the PHP packages ---------------------------------------
FROM composer:2 AS vendor
WORKDIR /app
COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --ignore-platform-req=ext-*
COPY backend/ ./
RUN composer dump-autoload --optimize --no-dev

FROM composer:2 AS vendor-dev
WORKDIR /app
COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-scripts --no-autoloader --ignore-platform-req=ext-*
COPY backend/ ./
RUN composer dump-autoload --optimize

# ---- dev: used by compose.dev.yml and compose.test.yml -----------------------
FROM base AS dev
COPY --from=vendor-dev --chown=www-data:www-data /app /app
USER www-data

# ---- prod: the normal one ----------------------------------------------------
FROM base AS prod
COPY docker/backend/php-prod.ini /usr/local/etc/php/conf.d/zz-prod.ini
COPY --from=vendor /app /app
# The app may write only here. The code itself stays read-only for it.
RUN chown -R www-data:www-data /app/writable
USER www-data
