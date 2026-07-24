#!/usr/bin/env bash
set -euo pipefail

role="${CONTAINER_ROLE:-app}"

# Ensure writable dirs exist (bind-mounted storage may start empty)
mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache
mkdir -p storage/app/private/{videos,audio,clips,thumbnails,subtitles}

# Keep every process (web + workers) using the same uid so media created by the
# queue is readable/deletable by the web (and vice-versa). The named volume can
# start root-owned, so fix it on each boot.
chown -R www-data:www-data storage bootstrap/cache

if [ ! -f .env ]; then
    cp .env.example .env
fi

# Generate an app key if missing
if ! grep -q "^APP_KEY=base64:" .env; then
    php artisan key:generate --force || true
fi

wait_for_db() {
    echo "Waiting for database at ${DB_HOST}:${DB_PORT}..."
    until php -r "exit(@fsockopen(getenv('DB_HOST'), (int) getenv('DB_PORT')) ? 0 : 1);" 2>/dev/null; do
        sleep 2
    done
    echo "Database is up."
}

case "$role" in
    app)
        wait_for_db
        php artisan migrate --force --seed
        php artisan storage:link || true
        php artisan config:cache
        php artisan route:cache
        # Re-apply ownership after root wrote caches; php-fpm workers run as www-data.
        chown -R www-data:www-data storage bootstrap/cache
        exec php-fpm
        ;;
    horizon)
        wait_for_db
        exec gosu www-data php artisan horizon
        ;;
    scheduler)
        wait_for_db
        exec gosu www-data php artisan schedule:work
        ;;
    *)
        exec "$@"
        ;;
esac
