#!/bin/sh
set -e

if [ -z "$APP_KEY" ]; then
    echo "FATAL: APP_KEY is not set."
    echo "Render: Environment -> Add Variable -> APP_KEY"
    echo "Generate: php artisan key:generate --show"
    exit 1
fi

if [ -z "$DATABASE_URL" ] && [ -z "$DB_URL" ]; then
    echo "FATAL: DATABASE_URL is not set."
    echo ""
    echo "Render — вариант 1 (Blueprint):"
    echo "  Dashboard -> Blueprints -> Sync Blueprint (render.yaml)"
    echo "  Убедитесь, что база называется ai-genpost-db"
    echo ""
    echo "Render — вариант 2 (вручную):"
    echo "  1. Откройте Postgres -> Connect -> Internal Database URL"
    echo "  2. Web-сервис ai-genpost -> Environment -> Add Variable"
    echo "  3. Key: DATABASE_URL, Value: скопированный URL"
    echo "  4. Manual Deploy"
    exit 1
fi

if [ -z "$DB_URL" ]; then
    export DB_URL="$DATABASE_URL"
fi

echo "Booting app (APP_KEY=set, DB=${DB_CONNECTION:-?}, PORT=${PORT:-8080})"

php artisan migrate --force --ansi
php artisan optimize:clear --ansi
php artisan config:cache --ansi
php artisan route:cache --ansi
php artisan view:cache --ansi

if [ "$#" -gt 0 ]; then
    exec "$@"
fi

case "${QUEUE_CONNECTION}" in
    database|redis)
        echo "Starting queue worker in background..."
        php artisan queue:work --sleep=3 --tries=3 --max-time=3600 &
        ;;
esac

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"
