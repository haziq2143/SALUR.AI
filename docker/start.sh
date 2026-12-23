#!/bin/sh
set -eu

PORT="${PORT:-10000}"

# Bind Apache to the port assigned by Render
sed -ri "s/Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Default APP_URL to Render's public HTTPS URL when not explicitly configured
if [ -z "${APP_URL:-}" ] && [ -n "${RENDER_EXTERNAL_URL:-}" ]; then
    export APP_URL="${RENDER_EXTERNAL_URL}"
fi

# Render's generateValue creates a random string without Laravel's "base64:" prefix.
# Normalize it deterministically to a 32-byte AES-256 key so deployments work out of the box.
if [ -n "${APP_KEY:-}" ]; then
    case "${APP_KEY}" in
        base64:*) ;;
        *)
            export APP_KEY="base64:$(php -r 'echo base64_encode(hash("sha256", getenv("APP_KEY"), true));')"
            ;;
    esac
fi

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Retry migrations briefly in case the free-tier database is still waking up
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    attempt=1
    until php artisan migrate --force --no-interaction; do
        if [ "${attempt}" -ge 5 ]; then
            echo "Database migration failed after ${attempt} attempts." >&2
            exit 1
        fi
        echo "Migration attempt ${attempt} failed, retrying in 3s..." >&2
        attempt=$((attempt + 1))
        sleep 3
    done
fi

php artisan optimize --no-interaction
chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
