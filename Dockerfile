# syntax=docker/dockerfile:1

# =========================================================================
# Stage 1 — build frontend assets (Vite + Tailwind)
# =========================================================================
FROM node:22-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY resources ./resources
COPY vite.config.js ./
RUN npm run build

# =========================================================================
# Stage 2 — application runtime (FrankenPHP, PHP 8.4)
# =========================================================================
# PHP 8.4: composer.lock pins Symfony 8 components that require php >=8.4.1.
FROM dunglas/frankenphp:1-php8.4 AS runtime

# Runtime tools only. `install-php-extensions` pulls the shared libraries each
# extension needs and removes its own build deps, so no -dev packages here.
#   curl       — healthcheck
#   gosu       — drop from root to the app user in the entrypoint
#   supervisor — self-healing web+queue+scheduler in single-container mode
RUN apt-get update && apt-get install -y --no-install-recommends \
        curl gosu supervisor ca-certificates \
    && rm -rf /var/lib/apt/lists/*

RUN install-php-extensions \
        pdo_pgsql pdo_mysql redis intl zip gd bcmath opcache pcntl exif

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/app/opcache.ini "$PHP_INI_DIR/conf.d/zz-opcache.ini"

# Unprivileged runtime user (the server processes run as this, via gosu).
RUN useradd --uid 1000 --create-home --shell /bin/bash app

WORKDIR /app

# PHP dependencies first for better layer caching.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist

COPY . .
COPY --from=assets /app/public/build ./public/build

RUN composer dump-autoload --optimize --no-dev --no-scripts \
    && php artisan package:discover --ansi || true \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views \
               storage/logs storage/app/public bootstrap/cache \
    # Public storage symlink (public/storage -> storage/app/public). Created at
    # build time as root because the app user can't write to the root-owned
    # public/ dir at runtime, so `artisan storage:link` silently no-ops there.
    && ln -sfn /app/storage/app/public /app/public/storage \
    # Only the writable paths need app ownership; the code is world-readable from
    # COPY, so avoid chowning all of /app (that would duplicate the whole layer).
    && chown -R app:app storage bootstrap/cache

COPY docker/app/Caddyfile /etc/caddy/Caddyfile
COPY docker/app/supervisord.conf /etc/supervisor/supervisord.conf
COPY docker/app/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

# Default to plain HTTP on :80 (shared mode). Dedicated mode overrides this with
# a domain so Caddy provisions TLS and also listens on :443.
ENV SERVER_NAME=:80

EXPOSE 80 443

# Starts as root (fix perms) then drops to `app`; see the entrypoint.
ENTRYPOINT ["entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
