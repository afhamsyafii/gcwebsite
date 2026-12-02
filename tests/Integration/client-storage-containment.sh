#!/usr/bin/env bash
set -euo pipefail
repo_root=$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)
apache=${CLIENT_APACHE_BIN:-/usr/sbin/apache2}
modules=${CLIENT_APACHE_MODULES:-/usr/lib/apache2/modules}
fixture=$(mktemp -d /tmp/gc-client-apache-XXXXXX)
server=
trap 'if [[ -n "$server" ]]; then kill "$server" 2>/dev/null || true; wait "$server" 2>/dev/null || true; fi; rm -rf -- "$fixture"' EXIT
chmod 0755 "$fixture"
mkdir -p "$fixture/public" "$fixture/files"/{clients_files,sample,institutions_files,institution_images}
printf '%s\n' 'Synthetic legacy must remain inaccessible' > "$fixture/files/clients_files/legacy.pdf"
printf '%s\n' 'Synthetic unrelated public asset' > "$fixture/files/sample/allowed.txt"
printf '%s\n' 'Institution front controller marker' > "$fixture/public/index.php"
for directory in institutions_files institution_images; do
    printf '%s\n' 'Synthetic historical content' > "$fixture/files/$directory/historical.pdf"
    printf '%s\n' 'Synthetic non-image content' > "$fixture/files/$directory/mismatched.png"
    cp "$repo_root/public/img/default-logo.png" "$fixture/files/$directory/legitimate.png"
done
ln -s "$fixture/files" "$fixture/public/storage"
cp "$repo_root/public/.htaccess" "$fixture/public/.htaccess"
port=$(python3 -c 'import socket; s=socket.socket(); s.bind(("127.0.0.1",0)); print(s.getsockname()[1]); s.close()')
cat > "$fixture/httpd.conf" <<EOF
ServerRoot "$fixture"
ServerName localhost
Listen 127.0.0.1:$port
PidFile "$fixture/httpd.pid"
ErrorLog "$fixture/err.log"
LoadModule mpm_event_module "$modules/mod_mpm_event.so"
LoadModule authz_core_module "$modules/mod_authz_core.so"
LoadModule rewrite_module "$modules/mod_rewrite.so"
User $(id -un)
Group $(id -gn)
DocumentRoot "$fixture/public"
<Directory "$fixture/public">
  Require all granted
  Options FollowSymLinks
  AllowOverride FileInfo Options
</Directory>
EOF
"$apache" -f "$fixture/httpd.conf" -DFOREGROUND &
server=$!
url="http://127.0.0.1:$port"
for _ in {1..40}; do
    if curl -fsS "$url/storage/sample/allowed.txt" > "$fixture/control"; then break; fi
    kill -0 "$server" || { cat "$fixture/err.log"; exit 1; }
    sleep 0.2
done
grep -qx 'Synthetic unrelated public asset' "$fixture/control"
for path in clients_files/legacy.pdf '%63lients_files/legacy.pdf' clients_files/; do
    result=$(curl -sS -o "$fixture/denial" -w '%{http_code}' "$url/storage/$path")
    test "$result" = 403
    if grep -q 'Synthetic legacy must remain inaccessible' "$fixture/denial"; then exit 1; fi
done
test -f "$fixture/files/clients_files/legacy.pdf"
echo 'PASS Apache: three legacy URLs denied with actual bytes behind public/storage; unrelated asset returned 200.'

for directory in institutions_files institution_images; do
    for name in historical.pdf mismatched.png legitimate.png; do
        curl -fsS "$url/storage/$directory/$name" > "$fixture/routed"
        grep -qx 'Institution front controller marker' "$fixture/routed"
        test -f "$fixture/files/$directory/$name"
    done
done
echo 'PASS Apache: both legacy Institution directories intercept real static files before delivery to the validating front controller.'
