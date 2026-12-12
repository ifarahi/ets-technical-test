#!/bin/sh
# Container bootstrap: prepares the application before handing over to FrankenPHP.
# Every step is idempotent, so restarting the container is always safe.
set -e

if [ "$1" = 'frankenphp' ] || [ "$1" = 'php' ] || [ "$1" = 'bin/console' ]; then
    # Dev: sources are bind-mounted, vendor/ may not exist yet.
    if [ ! -f vendor/autoload_runtime.php ]; then
        composer install --prefer-dist --no-progress --no-interaction
    fi

    # JWT signing keys (persisted in a volume, generated once).
    php bin/console lexik:jwt:generate-keypair --skip-if-exists --no-interaction

    # Create/refresh MongoDB indexes declared on the documents.
    if [ "${MONGODB_SYNC_SCHEMA:-1}" = '1' ]; then
        php bin/console doctrine:mongodb:schema:update --no-interaction
    fi

    # Optional demo data, so the app can be tried right away.
    if [ "${APP_SEED_DEMO_DATA:-0}" = '1' ] && php bin/console list app 2>/dev/null | grep -q 'app:seed'; then
        php bin/console app:seed --no-interaction
    fi
fi

exec docker-php-entrypoint "$@"
