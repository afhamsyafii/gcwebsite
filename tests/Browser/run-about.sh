#!/usr/bin/env bash
set -euo pipefail

export APP_ENV=testing DB_CONNECTION=sqlite MAIL_MAILER=array QUEUE_CONNECTION=database CACHE_STORE=array SESSION_DRIVER=file BCRYPT_ROUNDS=4
unset DB_URL ASSET_URL
fixtures=$(mktemp -d /tmp/gc-phase2b-browser-about-XXXXXX)
port=${ABOUT_PORT:-8820}
pids=()
trap 'for pid in "${pids[@]}"; do kill "$pid" 2>/dev/null || true; done' EXIT
echo "About fixture logs at $fixtures"

start_site() {
    local variant=$1 site_port=$2
    export DB_DATABASE="$fixtures/$variant.sqlite" APP_URL="http://127.0.0.1:$site_port"
    if curl --silent --output /dev/null "$APP_URL/"; then
        echo "Local fixture port $site_port is already in use." >&2
        return 1
    fi
    touch "$DB_DATABASE"
    php artisan migrate --force > "$fixtures/$variant-migration.log"
    php tests/Browser/staff-fixture.php
    php tests/Browser/about-fixture.php "$variant"
    (cd public && exec php -S "127.0.0.1:$site_port" ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php > "$fixtures/$variant-server.log" 2>&1) &
    pids+=("$!")
    for _ in {1..40}; do
        if curl --silent --fail "$APP_URL/about-us" > /dev/null; then return; fi
        sleep .25
    done
    cat "$fixtures/$variant-server.log" >&2
    return 1
}

start_site complete "$port"
start_site sparse "$((port + 1))"
start_site empty "$((port + 2))"
start_site video "$((port + 3))"
start_site large "$((port + 4))"
export ABOUT_PORT="$port"
python -u tests/Browser/about-profile.py
