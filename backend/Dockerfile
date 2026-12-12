# syntax=docker/dockerfile:1
#
# Backend image: Symfony API served by FrankenPHP (Caddy + embedded PHP).
#
# Stages:
#   base  - shared runtime: PHP extensions, Composer, php.ini, entrypoint
#   dev   - sources are bind-mounted, Xdebug + PCOV (coverage), classic (non-worker) mode
#   prod  - immutable image: optimized autoloader, compiled env, worker mode, non-root user

# 8.5: latest PHP fully supported by the extension ecosystem (Xdebug, PCOV, APCu).
ARG PHP_VERSION=8.5
ARG FRANKENPHP_VERSION=1

# ---------------------------------------------------------------------------
FROM dunglas/frankenphp:${FRANKENPHP_VERSION}-php${PHP_VERSION} AS base

WORKDIR /app

# OPcache is compiled into PHP >= 8.5, no need to install it.
RUN set -eux; \
    install-php-extensions \
        @composer \
        apcu \
        intl \
        mongodb \
        zip \
    ;

# Load our ini files after the image defaults.
ENV PHP_INI_SCAN_DIR=":$PHP_INI_DIR/app.conf.d"
COPY --link docker/frankenphp/conf.d/10-app.ini $PHP_INI_DIR/app.conf.d/

# Listen on an unprivileged port, plain HTTP (TLS is terminated upstream in real deployments).
ENV SERVER_NAME=":8080"
EXPOSE 8080

COPY --link docker/frankenphp/Caddyfile /etc/frankenphp/Caddyfile

COPY --link --chmod=755 docker/frankenphp/docker-entrypoint.sh /usr/local/bin/docker-entrypoint

# Healthy = the API answers and can reach MongoDB.
HEALTHCHECK --interval=10s --timeout=3s --start-period=30s --retries=5 \
    CMD curl -fsS http://localhost:8080/api/health > /dev/null || exit 1

ENTRYPOINT ["docker-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]

# ---------------------------------------------------------------------------
FROM base AS dev

ENV APP_ENV=dev \
    XDEBUG_MODE=off \
    COMPOSER_ALLOW_SUPERUSER=1

RUN set -eux; \
    mv "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"; \
    install-php-extensions xdebug pcov;

COPY --link docker/frankenphp/conf.d/20-app.dev.ini $PHP_INI_DIR/app.conf.d/

# ---------------------------------------------------------------------------
FROM base AS prod

ENV APP_ENV=prod \
    # Boot the kernel once and keep it in memory between requests.
    FRANKENPHP_CONFIG="worker ./public/index.php"

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY --link docker/frankenphp/conf.d/20-app.prod.ini $PHP_INI_DIR/app.conf.d/

# Dependencies first, so this layer is cached as long as composer files do not change.
COPY --link composer.json composer.lock symfony.lock ./
RUN set -eux; \
    composer install --no-cache --prefer-dist --no-dev --no-autoloader --no-scripts --no-progress

COPY --link . ./

RUN set -eux; \
    rm -rf docker/ tests/; \
    mkdir -p var/cache var/log config/jwt; \
    composer dump-autoload --classmap-authoritative --no-dev; \
    composer dump-env prod; \
    composer run-script --no-dev post-install-cmd; \
    chmod +x bin/console; \
    sync

# Run as an unprivileged user.
RUN set -eux; \
    useradd --create-home --uid 1000 app; \
    chown -R app:app /app/var /app/config/jwt /data/caddy /config/caddy
USER app
