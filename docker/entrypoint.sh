#!/bin/sh
set -e

if [ -z "$APP_KEY" ]; then
    echo "FATAL: APP_KEY is not set."
    echo "Render: Environment -> Add Variable -> APP_KEY"
    echo "Generate: php artisan key:generate --show"
    exit 1
fi

if [ -z "$DATABASE_URL" ] && [ -z "$DB_URL" ]; then
    echo "FATAL: DATABASE_URL (or DB_URL) is not set."
    exit 1
fi

echo "Booting app (APP_KEY=set, DB=${DB_CONNECTION:-?}, PORT=${PORT:-8080})"

php artisan optimize:clear --ansi
php artisan config:cache --ansi
php artisan route:cache --ansi
php artisan view:cache --ansi
php artisan migrate --force --ansi

if [ "$#" -gt 0 ]; then
    exec "$@"
fi

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"
