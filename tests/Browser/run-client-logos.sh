#!/usr/bin/env bash
set -euo pipefail

export APP_ENV=testing DB_CONNECTION=sqlite MAIL_MAILER=array QUEUE_CONNECTION=database CACHE_STORE=array SESSION_DRIVER=file BCRYPT_ROUNDS=4
unset DB_URL ASSET_URL
fixture=$(mktemp -d /tmp/gc-phase2b-browser-client-XXXXXX)
port=${CLIENT_PORT:-8836}
export DB_DATABASE="$fixture/site.sqlite" APP_URL="http://127.0.0.1:$port"
export CLIENT_BROWSER_STORAGE="$fixture/storage/app/client-private"
export LARAVEL_STORAGE_PATH="$fixture/storage"
mkdir -p "$LARAVEL_STORAGE_PATH"/{logs,framework/{cache,sessions,views}}
if curl --silent --output /dev/null "$APP_URL/"; then
    echo "Local test port $port is already in use." >&2
    exit 1
fi
touch "$DB_DATABASE"
php artisan migrate --force > "$fixture/migrate.log"
php tests/Browser/staff-fixture.php
php tests/Browser/client-logos-fixture.php
(cd public && exec php -S "127.0.0.1:$port" ../tests/Browser/client-logos-server.php > "$fixture/server.log" 2>&1) &
server=$!
trap 'kill "$server" 2>/dev/null || true' EXIT
for _ in {1..40}; do
    if curl --silent --fail "$APP_URL/services" > "$fixture/catalogue.html"; then
        if ! grep -q 'Who we have served.' "$fixture/catalogue.html"; then
            echo "The web fixture did not render the seeded Client logos." >&2
            tail -50 "$fixture/server.log" >&2
            exit 1
        fi
        echo "Client logo fixture logs at $fixture"
        python -u tests/Browser/client-logos.py
        exit
    fi
    sleep .25
done
tail -80 "$fixture/server.log" >&2
exit 1
