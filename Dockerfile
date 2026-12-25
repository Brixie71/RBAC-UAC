# syntax=docker/dockerfile:1

# ---------------------------------------------------------------------------
# Frontend assets: compile Tailwind CSS 4 / Vite bundle.
# ---------------------------------------------------------------------------
FROM node:22-bookworm-slim AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY vite.config.js ./
COPY resources ./resources
RUN mkdir -p public && npm run build

# ---------------------------------------------------------------------------
# PHP runtime shared by app, worker, and scheduler.
# ---------------------------------------------------------------------------
FROM php:8.4-fpm-bookworm AS php-base

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libpq5 supervisor unzip \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql pgsql opcache \
    && printf '\n\n\n\n' | pecl install redis \
    && docker-php-ext-enable redis \
    && apt-get purge -y --auto-remove libpq-dev \
    && rm -rf /var/lib/apt/lists/* /tmp/pear

# ---------------------------------------------------------------------------
# Composer dependencies (production only).
# ---------------------------------------------------------------------------
FROM php-base AS vendor

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-scripts \
    --no-progress \
    --prefer-dist \
    --optimize-autoloader

COPY . .
RUN composer dump-autoload --no-dev --no-interaction --no-scripts --optimize

# ---------------------------------------------------------------------------
# Application image (php-fpm): used by app, worker, and scheduler services.
# ---------------------------------------------------------------------------
FROM php-base AS app

WORKDIR /var/www/html

COPY --from=vendor /var/www/html ./
COPY --from=assets /app/public/build ./public/build

COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/zz-opcache.ini
COPY docker/php/custom.ini /usr/local/etc/php/conf.d/zz-custom.ini
COPY docker/php/zz-www.conf /usr/local/etc/php-fpm.d/zz-www.conf
COPY docker/entrypoint.sh /usr/local/bin/docker-entrypoint
COPY docker/supervisor/worker.conf /etc/supervisor/conf.d/worker.conf
COPY docker/supervisor/scheduler.conf /etc/supervisor/conf.d/scheduler.conf

RUN chmod +x /usr/local/bin/docker-entrypoint \
    && rm -rf public/storage public/hot \
    && mkdir -p \
        storage/app/public \
        storage/app/private \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        storage/oauth \
        bootstrap/cache \
    && ln -s ../storage/app/public public/storage \
    && ln -s oauth/oauth-private.key storage/oauth-private.key \
    && ln -s oauth/oauth-public.key storage/oauth-public.key \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 9000

ENTRYPOINT ["/usr/local/bin/docker-entrypoint"]
CMD ["php-fpm"]

# ---------------------------------------------------------------------------
# Nginx image: serves public/ and proxies PHP to the app service.
# ---------------------------------------------------------------------------
FROM nginx:1.27-alpine AS nginx

COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf

COPY public /var/www/html/public
COPY --from=assets /app/public/build /var/www/html/public/build

RUN rm -rf /var/www/html/public/storage \
    && mkdir -p /var/www/html/storage/app/public \
    && ln -s ../storage/app/public /var/www/html/public/storage

EXPOSE 80
