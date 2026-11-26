#!/usr/bin/env bash
set -euo pipefail

export APP_ENV=testing DB_CONNECTION=sqlite MAIL_MAILER=array QUEUE_CONNECTION=database CACHE_STORE=array SESSION_DRIVER=file BCRYPT_ROUNDS=4
unset DB_URL ASSET_URL
fixture_dir=$(mktemp -d /tmp/gc-phase2b-browser-homepage-XXXXXX)
base_port=${HOMEPAGE_BASE_PORT:-8811}
pids=()
trap 'for pid in "${pids[@]}"; do kill "$pid" 2>/dev/null || true; done' EXIT

start_site() {
    local variant=$1 mode=$2 port=$3
    export DB_DATABASE="$fixture_dir/$variant.sqlite" APP_URL="http://127.0.0.1:$port" HOMEPAGE_HERO_MODE="$mode"
    if [[ ! -f "$DB_DATABASE" ]]; then
        touch "$DB_DATABASE"
        php artisan migrate --force > "$fixture_dir/$variant-migration.log"
        php tests/Browser/homepage-fixture.php "$variant"
    fi
    if curl --silent --output /dev/null "$APP_URL/"; then
        echo "Local test port $port is already in use." >&2
        return 1
    fi
    (cd public && exec php -S "127.0.0.1:$port" ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php > "$fixture_dir/$variant-$mode-server.log" 2>&1) &
    pids+=("$!")
    for _ in {1..40}; do
        if curl --fail --silent "$APP_URL/" > /dev/null; then return; fi
        sleep .25
    done
    cat "$fixture_dir/$variant-$mode-server.log" >&2
    return 1
}

echo "Homepage fixture logs at $fixture_dir"
start_site large video "$base_port"
start_site large image "$((base_port + 1))"
start_site small video "$((base_port + 2))"
start_site threshold video "$((base_port + 3))"
start_site empty image "$((base_port + 4))"
export HOMEPAGE_BASE_PORT="$base_port"
python -u tests/Browser/homepage-verification.py
