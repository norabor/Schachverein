#!/bin/sh
# Start script of the app container (see compose.yaml). It lives in the
# mounted project folder, so changes here take effect on the next restart
# without recreating the container.
set -e

[ -f .env ] || cp .env.example .env

# vendor/ is a Podman volume, so a git pull does not update it. Install
# packages whenever composer.lock differs from the last install.
lock_hash=$(md5sum composer.lock | cut -d' ' -f1)
if [ ! -f vendor/autoload.php ] || [ "$(cat vendor/.composer-lock-hash 2>/dev/null)" != "$lock_hash" ]; then
    echo "composer.lock changed, installing PHP packages..."
    composer install --no-interaction --no-progress
    echo "$lock_hash" > vendor/.composer-lock-hash
fi

grep -q '^APP_KEY=base64' .env || php artisan key:generate --force

# Apply new database changes; safe to run on every start.
php artisan migrate --force

# --no-reload keeps the DB_* settings from compose.yaml; without it artisan
# serve drops them for web requests and falls back to the values in .env.
exec php artisan serve --host=0.0.0.0 --port=8000 --no-reload
