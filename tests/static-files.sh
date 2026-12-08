#!/bin/sh
set -eu

base=${1:?Pass the portal base URL}
check_status() {
    status=$(curl -sS -o /dev/null -w '%{http_code}' "$base/$1")
    if [ "$status" != "$2" ]; then
        echo "$1 returned $status, expected $2" >&2
        exit 1
    fi
}

for file in .env site.env.local cache.tmp cache.temp archive.BAK dump.sql.gz edit.swp edit.swo edit~ %23edit%23 .ftp-deploy-sync-state.json; do
    for prefix in '' 'Public/' 'js/'; do
        check_status "$prefix$file" 404
    done
done
check_status composer.json 404
check_status composer.lock 404
check_status robots.txt 200
check_status llms.txt 200

# Exercise the deployed rewrite rules with anonymous requests.
manifest=$(curl -fsS "$base/manifest.json")
printf '%s' "$manifest" | php -r '
    $m = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
    foreach (["id","name","short_name","description","lang","dir","start_url","scope","display","orientation","background_color","theme_color","icons","categories","prefer_related_applications"] as $field) {
        if (!array_key_exists($field, $m)) exit(1);
    }
    $scope = rtrim(parse_url($argv[1], PHP_URL_PATH) ?? "", "/") . "/";
    if ($m["id"] !== $scope || $m["scope"] !== $scope || $m["start_url"] !== $scope) exit(1);
    if ($m["display"] !== "standalone" || $m["prefer_related_applications"] !== false) exit(1);
' -- "$base"
for endpoint in manifest.json js/worker.js offline.html images/logo/icon-192.png images/logo/icon-512.png images/logo/icon-maskable-512.png images/logo/icon-180.png images/logo/icon.svg; do
    check_status "$endpoint" 200
done
curl -fsSI "$base/manifest.json" | grep -iq '^Content-Type: application/manifest+json'
curl -fsSI "$base/js/worker.js" | grep -iq '^Content-Type: text/javascript'
curl -fsSI "$base/js/worker.js" | grep -iq '^Cache-Control: no-cache'
curl -fsSI "$base/js/worker.js" | grep -Eiq '^Service-Worker-Allowed: \.\./[[:space:]]*$'
curl -fsSI "$base/offline.html" | grep -iq '^Cache-Control: public'
check_status .well-known/assetlinks.json 404
