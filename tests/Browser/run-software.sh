#!/usr/bin/env bash
set -euo pipefail

export APP_ENV=testing DB_CONNECTION=sqlite MAIL_MAILER=array QUEUE_CONNECTION=database CACHE_STORE=array SESSION_DRIVER=file BCRYPT_ROUNDS=4
unset DB_URL ASSET_URL
fixture_dir=$(mktemp -d /tmp/gc-software-catalogue-XXXXXX)
port=${SOFTWARE_PORT:-8817}
export DB_DATABASE="$fixture_dir/catalogue.sqlite" APP_URL="http://127.0.0.1:$port"

if curl --silent --output /dev/null "$APP_URL/"; then
    echo "Local test port $port is already in use." >&2
    exit 1
fi

touch "$DB_DATABASE"
php artisan migrate --force > "$fixture_dir/migrate.log"
php tests/Browser/software-fixture.php
(cd public && exec php -S "127.0.0.1:$port" ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php > "$fixture_dir/server.log" 2>&1) &
server=$!
trap 'kill "$server" 2>/dev/null || true' EXIT
for _ in {1..40}; do
    if curl --fail --silent "$APP_URL/software-solutions" > /dev/null; then
        echo "Software fixture logs at $fixture_dir"
        python -u tests/Browser/software-catalogue.py
        exit
    fi
    sleep .25
done
cat "$fixture_dir/server.log" >&2
exit 1
