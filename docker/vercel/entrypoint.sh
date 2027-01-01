#!/bin/sh
set -eu
[ "${APP_ENV:-}" = "production" ] || { echo "APP_ENV must be production" >&2; exit 1; }
[ "${APP_DEBUG:-false}" = "false" ] || { echo "APP_DEBUG must be false" >&2; exit 1; }
[ "${PORTFOLIO_DEMO_MODE:-false}" = "false" ] || { echo "This container uses the full application, not read-only demo" >&2; exit 1; }
[ "${DB_CONNECTION:-}" = "mysql" ] || { echo "An external durable MySQL-compatible database is mandatory" >&2; exit 1; }
[ "${PAYMENT_ENABLED_METHODS:-cod}" = "cod" ] || { echo "Only test COD is approved on this noncommercial deployment" >&2; exit 1; }
[ "${PAYMENT_CONFIRM_ON_RETURN:-false}" = "false" ] || { echo "Payment return URLs must not confirm payments" >&2; exit 1; }
[ "${AI_ENABLED:-false}" = "false" ] || { echo "Configure and review AI providers separately" >&2; exit 1; }
: "${APP_KEY:?Set one stable application key in deployment variables}"
: "${APP_URL:?Set the external HTTPS application URL}"
case "$APP_URL" in https://*) ;; *) echo "APP_URL must use HTTPS" >&2; exit 1;; esac
: "${DB_HOST:?Set the dedicated external DB host}"
: "${DB_DATABASE:?Set the dedicated DB schema}"
: "${DB_USERNAME:?Set DB username}"
: "${DB_PASSWORD:?Set DB password}"
: "${MYSQL_ATTR_SSL_CA:?Use the provider trusted TLS CA file}"
[ -r "$MYSQL_ATTR_SSL_CA" ] || { echo "Database TLS CA unreadable" >&2; exit 1; }
# Container runtimes may reserve or override AWS_* variables. Prefer the
# app-specific namespace for S3-compatible storage; keep legacy env support.
export AWS_ACCESS_KEY_ID="${WC_S3_ACCESS_KEY_ID:-${AWS_ACCESS_KEY_ID:-}}"
export AWS_SECRET_ACCESS_KEY="${WC_S3_SECRET_ACCESS_KEY:-${AWS_SECRET_ACCESS_KEY:-}}"
export AWS_DEFAULT_REGION="${WC_S3_REGION:-${AWS_DEFAULT_REGION:-}}"
export AWS_BUCKET="${WC_S3_BUCKET:-${AWS_BUCKET:-}}"
export AWS_ENDPOINT="${WC_S3_ENDPOINT:-${AWS_ENDPOINT:-}}"
export AWS_USE_PATH_STYLE_ENDPOINT="${WC_S3_PATH_STYLE:-${AWS_USE_PATH_STYLE_ENDPOINT:-true}}"
# We do not silently replace writable public media with ephemeral disk.
[ "${PUBLIC_STORAGE_DRIVER:-}" = "s3" ] || { echo "Durable public-media S3-compatible storage must be configured" >&2; exit 1; }
: "${AWS_ACCESS_KEY_ID:?Set a scoped public-media bucket key ID}"
: "${AWS_SECRET_ACCESS_KEY:?Set the scoped bucket credential}"
: "${AWS_DEFAULT_REGION:?Set media provider region}"
: "${AWS_BUCKET:?Set dedicated public-media-only private bucket}"
: "${AWS_ENDPOINT:?Set S3-compatible HTTPS endpoint}"
case "$AWS_ENDPOINT" in https://*) ;; *) echo "AWS_ENDPOINT must use HTTPS" >&2; exit 1;; esac
case "${MAIL_MAILER:-}" in
  smtp) : "${MAIL_HOST:?Set mail host}"; : "${MAIL_USERNAME:?Set mail username}"; : "${MAIL_PASSWORD:?Set mail credential}"; : "${MAIL_FROM_ADDRESS:?Set verified sender}" ;;
  array) [ "${ALLOW_TEST_MAIL_SINK:-false}" = "true" ] || { echo "Mail sink requires explicit testing opt-in" >&2; exit 1; } ;;
  *) echo "Configure SMTP or explicitly opt into a private QA mail sink" >&2; exit 1;;
esac
export PORTFOLIO_DEMO_MODE=false PORTFOLIO_LEARNING_MODE=true PAYMENT_ENABLED_METHODS=cod PAYMENT_CONFIRM_ON_RETURN=false AI_ENABLED=false SESSION_DRIVER=database CACHE_STORE=database QUEUE_CONNECTION=sync REDIS_HOST=null SCOUT_DRIVER=database LOG_CHANNEL=stderr ASSET_URL="${ASSET_URL:-$APP_URL}" SESSION_SECURE_COOKIE=true TRUST_VERCEL_PROXY=true PUBLIC_STORAGE_DRIVER=s3 MEDIA_DISK=public
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/public bootstrap/cache
php artisan package:discover --no-interaction
# Database migrations and initial seeds are a separate authenticated release step, not cold-start work.
MIGRATION_STATUS="$(php artisan migrate:status --no-interaction --no-ansi)"
if printf '%s' "$MIGRATION_STATUS" | grep -qi 'pending'; then
  echo "Pending migrations; run the authenticated release step before starting" >&2
  exit 1
fi
php artisan config:cache
chown -R www-data:www-data storage bootstrap/cache
PORT="${PORT:-80}"
case "$PORT" in ''|*[!0-9]*) echo "Invalid PORT" >&2; exit 1;; esac
sed -ri "s/Listen 80$/Listen $PORT/" /etc/apache2/ports.conf
sed -ri "s/\*:80>/\*:$PORT>/" /etc/apache2/sites-available/000-default.conf
exec apache2-foreground
