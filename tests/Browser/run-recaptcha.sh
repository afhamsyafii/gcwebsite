#!/usr/bin/env bash
set -euo pipefail

root="$(mktemp -d /tmp/gc-phase2b-browser-captcha-XXXXXX)"
export APP_ENV=testing APP_DEBUG=false MAIL_MAILER=array QUEUE_CONNECTION=database SESSION_DRIVER=file CACHE_STORE=array
export DB_CONNECTION=sqlite DB_DATABASE="$root/database.sqlite" APP_URL=http://127.0.0.1:8786
export CAPTCHA_BROWSER_URL="$APP_URL" CAPTCHA_BROWSER_EVIDENCE="$root/evidence"
unset DB_URL ASSET_URL
touch "$DB_DATABASE"
php artisan migrate --force > "$root/migrations.log"
php tests/Browser/recaptcha-fixture.php

(cd public && exec php -S 127.0.0.1:8786 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php > "$root/server.log" 2>&1) &
pid=$!
trap 'kill "$pid" 2>/dev/null || true' EXIT
for attempt in $(seq 1 40); do
    if curl --fail --silent "$APP_URL/contact-us" > /dev/null; then break; fi
    sleep .25
done
python tests/Browser/recaptcha-protection.py
