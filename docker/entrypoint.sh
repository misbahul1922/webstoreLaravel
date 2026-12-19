#!/usr/bin/env bash
set -e

cd /var/www/html

# Ensure writable Apache temp dirs for non-root execution (Hugging Face Spaces UID 1000)
mkdir -p /tmp/apache2 /tmp/apache2/lock /tmp/apache2/log

# Configure Apache port (7860 default for Hugging Face Spaces; honors $PORT on other hosts)
PORT="${PORT:-7860}"
if [ "${PORT}" != "7860" ]; then
    if [ -w /etc/apache2/ports.conf ]; then
        tmp_ports="$(mktemp)"
        sed -r "s/^Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf > "${tmp_ports}"
        cat "${tmp_ports}" > /etc/apache2/ports.conf
        rm -f "${tmp_ports}"
    fi
    if [ -w /etc/apache2/sites-available/000-default.conf ]; then
        tmp_vhost="$(mktemp)"
        sed -r "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf > "${tmp_vhost}"
        cat "${tmp_vhost}" > /etc/apache2/sites-available/000-default.conf
        rm -f "${tmp_vhost}"
    fi
fi

# Sensible production defaults when platform doesn't inject env vars
export APP_NAME="${APP_NAME:-WebStore Laravel}"
export APP_ENV="${APP_ENV:-production}"
export APP_DEBUG="${APP_DEBUG:-false}"
export LOG_CHANNEL="${LOG_CHANNEL:-stderr}"
export LOG_LEVEL="${LOG_LEVEL:-warning}"
export DB_CONNECTION="${DB_CONNECTION:-sqlite}"
export DB_DATABASE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
export SESSION_DRIVER="${SESSION_DRIVER:-database}"
export CACHE_STORE="${CACHE_STORE:-database}"
export QUEUE_CONNECTION="${QUEUE_CONNECTION:-sync}"
export FILESYSTEM_DISK="${FILESYSTEM_DISK:-local}"
export MAIL_MAILER="${MAIL_MAILER:-log}"

# Automatically detect public HTTPS URL on Hugging Face Spaces or Render
if [ -z "${APP_URL:-}" ] || [ "${APP_URL}" = "http://localhost" ]; then
    if [ -n "${SPACE_HOST:-}" ]; then
        export APP_URL="https://${SPACE_HOST}"
    elif [ -n "${RENDER_EXTERNAL_URL:-}" ]; then
        export APP_URL="${RENDER_EXTERNAL_URL}"
    fi
fi

# Allow session/CSRF cookies inside Hugging Face Spaces cross-site iframe
if [ -n "${SPACE_HOST:-}" ]; then
    export SESSION_SECURE_COOKIE="${SESSION_SECURE_COOKIE:-true}"
    export SESSION_SAME_SITE="${SESSION_SAME_SITE:-none}"
fi

# Ensure APP_KEY is a valid 32-byte Laravel key
if [ -z "${APP_KEY:-}" ]; then
    export APP_KEY="$(php artisan key:generate --show --no-interaction)"
elif [[ "${APP_KEY}" != base64:* ]] && [ "${#APP_KEY}" -ne 32 ]; then
    export APP_KEY="$(php -r 'echo "base64:" . base64_encode(hash("sha256", getenv("APP_KEY"), true));')"
fi

# Ensure runtime directories exist
mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    database

# Restore pre-seeded demo SQLite DB & product media if using SQLite
if [ "${DB_CONNECTION}" = "sqlite" ]; then
    if [ ! -s "${DB_DATABASE}" ] && [ -f /opt/demo-seed/database.sqlite ]; then
        cp /opt/demo-seed/database.sqlite "${DB_DATABASE}"
    elif [ ! -f "${DB_DATABASE}" ]; then
        touch "${DB_DATABASE}"
    fi

    if [ -d /opt/demo-seed/public ] && [ -z "$(ls -A storage/app/public 2>/dev/null)" ]; then
        cp -a /opt/demo-seed/public/. storage/app/public/
    fi
fi

# Ensure storage symlink exists
php artisan storage:link --force --no-interaction || true

# Run any pending migrations
php artisan migrate --force --no-interaction

# Seed database if users table is empty (e.g., fresh external DB)
USER_COUNT="$(php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
echo App\Models\User::count();
' 2>/dev/null || echo "0")"

if [ "${USER_COUNT}" = "0" ]; then
    php artisan db:seed --force --no-interaction
fi

# Fix ownership only if running as root
if [ "$(id -u)" = "0" ]; then
    chown -R www-data:www-data storage bootstrap/cache database
fi

# Cache configuration, routes, and views for fast production responses
php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction

exec apache2-foreground
