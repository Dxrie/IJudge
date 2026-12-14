#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

export PORT="${PORT:-80}"

if [ ! -f .env ] && [ -f .env.example ]; then
    cp .env.example .env
fi

if [ -z "${APP_KEY:-}" ]; then
    if ! grep -qE '^APP_KEY=base64:.+' .env 2>/dev/null; then
        php artisan key:generate --force --no-interaction
    fi
fi

mkdir -p \
    storage/app/judge \
    storage/app/private \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache
if [ -f .env ]; then
    chown www-data:www-data .env
fi

envsubst '${PORT}' < /etc/nginx/templates/default.conf.template > /etc/nginx/sites-available/default
ln -sf /etc/nginx/sites-available/default /etc/nginx/sites-enabled/default

if [ "${WAIT_FOR_DB:-true}" = "true" ] && [ "${DB_CONNECTION:-mariadb}" != "sqlite" ]; then
    echo "Waiting for MariaDB at ${DB_HOST:-host.docker.internal}:${DB_PORT:-3306}..."
    for i in $(seq 1 30); do
        if php -r '
            $host = getenv("DB_HOST") ?: "host.docker.internal";
            $port = getenv("DB_PORT") ?: "3306";
            $db = getenv("DB_DATABASE") ?: "codejudge";
            $user = getenv("DB_USERNAME") ?: "codejudge";
            $pass = getenv("DB_PASSWORD") ?: "";
            try {
                new PDO("mysql:host={$host};port={$port};dbname={$db}", $user, $pass, [PDO::ATTR_TIMEOUT => 2]);
                exit(0);
            } catch (Throwable $e) {
                exit(1);
            }
        '; then
            echo "MariaDB connection ready."
            break
        fi
        sleep 1
    done
fi

if [ "${AUTO_MIGRATE:-true}" = "true" ]; then
    php artisan migrate --force --no-interaction
fi

if [ "${AUTO_SEED:-true}" = "true" ]; then
    php artisan db:seed --force --no-interaction
fi

php artisan config:clear --no-interaction
php artisan view:cache --no-interaction

chown -R www-data:www-data storage bootstrap/cache
if [ -f .env ]; then
    chown www-data:www-data .env
fi

exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
