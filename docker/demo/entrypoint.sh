#!/bin/sh
set -eu
# This container is intentionally unusable as a real store.
[ "${PORTFOLIO_DEMO_MODE:-}" = "true" ] || { echo "Portfolio demo mode is required" >&2; exit 1; }
[ "${APP_DEBUG:-false}" = "false" ] || { echo "APP_DEBUG must be false" >&2; exit 1; }
[ "${AI_ENABLED:-false}" = "false" ] || { echo "AI providers must be disabled" >&2; exit 1; }
[ "${APP_ENV:-}" = "production" ] || { echo "APP_ENV must be production" >&2; exit 1; }
: "${APP_KEY:?Set a unique application key in hosting variables}"
export APP_URL="${APP_URL:-${RENDER_EXTERNAL_URL:-http://localhost:10000}}"
export ASSET_URL="${ASSET_URL:-$APP_URL}"
case "${DB_CONNECTION:-sqlite}" in
  sqlite)
    export DB_CONNECTION=sqlite DB_DATABASE=/var/www/html/storage/app/portfolio-demo.sqlite
    mkdir -p storage/app
    touch "$DB_DATABASE"
    ;;
  mysql)
    : "${DB_HOST:?Set dedicated demo MySQL host}"
    : "${DB_DATABASE:?Set a dedicated demo database}"
    : "${DB_USERNAME:?Set a demo database username}"
    : "${DB_PASSWORD:?Set a demo database password}"
    : "${MYSQL_ATTR_SSL_CA:?External demo database requires a trusted TLS CA file}"
    [ -r "$MYSQL_ATTR_SSL_CA" ] || { echo "MySQL TLS CA is unreadable" >&2; exit 1; }
    ;;
  *) echo "Unsupported demo database driver" >&2; exit 1;;
esac
export MAIL_MAILER=array SCOUT_DRIVER=database AI_AUTO_INDEX=false QUEUE_CONNECTION=sync REDIS_HOST=null
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/public bootstrap/cache
php artisan package:discover --no-interaction
php artisan migrate --force --no-interaction
php artisan db:seed --class=PortfolioDemoSeeder --force --no-interaction
[ -e public/storage ] || php artisan storage:link --no-interaction
php artisan config:cache
chown -R www-data:www-data storage bootstrap/cache
PORT="${PORT:-10000}"
case "$PORT" in ''|*[!0-9]*) echo "Invalid PORT" >&2; exit 1;; esac
sed -ri "s/Listen 80$/Listen $PORT/" /etc/apache2/ports.conf
sed -ri "s/\*:80>/\*:$PORT>/" /etc/apache2/sites-available/000-default.conf
exec apache2-foreground
