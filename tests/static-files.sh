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
