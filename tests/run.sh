#!/bin/sh
set -eu

php_series=$(php -r 'echo PHP_MAJOR_VERSION, ".", PHP_MINOR_VERSION;')
if [ "$php_series" = "8.6" ]; then
    echo "Skipping PHP 8.6 tests until dependencies support this version."
    exit 0
fi

composer validate --no-check-publish
composer check-platform-reqs
find Api Controllers Models Utils Views script tests -name '*.php' -exec php -l {} +
php -l config.php
php -l index.php
php tests/contact-card.php
php tests/file-paths.php
php tests/logos.php
php tests/routing.php
php -d zend.assertions=1 tests/planning.php
php -d zend.assertions=1 tests/pwa.php
php tests/oauth.php
php tests/reset-token.php
php tests/welcome-email.php
php tests/file-access.php "${1:?Pass the disposable MariaDB port}"
php tests/login.php "$1"
php tests/user-management.php "$1"
php tests/error-log.php
php tests/email-history.php "$1"

php tests/settings.php "$1"
php tests/status.php "$1"
php tests/dashboard.php "$1"
php tests/guardians.php "$1"
php tests/event-invitations.php "$1"
php tests/match-invitations.php "$1"
php tests/api.php "$1"

php tests/directories.php "$1"
php tests/directories.php "$1" --non-admin parrocchie
php tests/directories.php "$1" --non-admin commissioni
php tests/directories.php "$1" --non-admin duplicate_emails

php -d zend.assertions=1 tests/schema.php "$1"
