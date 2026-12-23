#!/bin/sh

set -eo pipefail

APP_PATH=/amichiamoci

APP_DATA=$APP_PATH/data
DOCUMENTS_DIR=$APP_DATA/documenti
CERTIFICATES_DIR=$APP_DATA/certificati
UPLOAD_TMP_DIR=$APP_DATA/tmp
LOG_DIR=$APP_DATA/log

if [ ! -w "$APP_DATA" ]; then
    echo "The amichiamoci user (82:82) needs write access to $APP_DATA" >&2
    exit 1
fi

mkdir -p \
    $DOCUMENTS_DIR \
    $CERTIFICATES_DIR \
    $UPLOAD_TMP_DIR \
    $UPLOAD_TMP_DIR/cron \
    $LOG_DIR \
    $LOG_DIR/nginx

php "$APP_PATH/script/pwa-setup.php"

until php "$APP_PATH/script/build-database.php"; do
    echo -e "Retrying in 1 second...\n\n"
    sleep 1
done

php-fpm -y /usr/local/etc/amichiamoci-fpm.conf -D

supercronic -no-reap /etc/amichiamoci.crontab >> "$LOG_DIR/schedule.log" 2>&1 &

exec nginx -g "daemon off;"
