#!/usr/bin/env bash
set -e

cd /var/www/html

# Configure Apache port for Render (defaults to 80 locally, 10000 on Render)
PORT="${PORT:-80}"
sed -ri "s/^Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Automatically use Render's public URL when APP_URL is not explicitly set
if [ -n "${RENDER_EXTERNAL_URL:-}" ] && { [ -z "${APP_URL:-}" ] || [ "${APP_URL}" = "http://localhost" ]; }; then
    export APP_URL="${RENDER_EXTERNAL_URL}"
fi

# Ensure APP_KEY is a valid 32-byte Laravel key (handles Render generateValue secrets)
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
DB_CONNECTION="${DB_CONNECTION:-sqlite}"
export DB_CONNECTION

if [ "${DB_CONNECTION}" = "sqlite" ]; then
    DB_DATABASE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    export DB_DATABASE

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

# Fix permissions before caching & serving
chown -R www-data:www-data storage bootstrap/cache database
chmod -R ug+rwx storage bootstrap/cache database

# Cache configuration, routes, and views for fast production responses
php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction

exec apache2-foreground
