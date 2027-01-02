<p align="center">
    <img
        src="https://raw.githubusercontent.com/Amichiamoci/Loghi/main/banner/amichiamoci-banner.svg"
        alt="Amichiamoci"
        width="512"
        height="172"
    >
</p>

# Portale Staff Amichiamoci

<div align="center">

[![Non commercial license](https://img.shields.io/badge/License-non_commercial-azure)](#-license)
[![Latest version](https://img.shields.io/github/release/Amichiamoci/Staff.svg?style=flat-square)](https://github.com/Amichiamoci/Staff/releases)
[![PHP 8.4+](https://img.shields.io/badge/PHP-8.4%2B-777BB4?logo=php&logoColor=white)](composer.json)
[![MariaDB 12+](https://img.shields.io/badge/MariaDB-12%2B-003545?logo=mariadb&logoColor=white)](#common-setup-for-apache-and-nginx)
[![MySQL 8+](https://img.shields.io/badge/MySQL-8%2B-4479A1?logo=mysql&logoColor=white)](#common-setup-for-apache-and-nginx)

[![Website](https://img.shields.io/website?url=https%3A%2F%2Fwww.amichiamoci.it%2Fadmin)](https://www.amichiamoci.it "Visit the event website")
[![Docker release](https://github.com/Amichiamoci/Staff/actions/workflows/docker.yml/badge.svg)](https://github.com/Amichiamoci/Staff/actions/workflows/docker.yml)
[![Deploy FTP](https://github.com/Amichiamoci/Staff/actions/workflows/ftp-deploy.yml/badge.svg)](https://github.com/Amichiamoci/Staff/actions/workflows/ftp-deploy.yml)

</div>

This repository holds the source code of the **Staff Portal**, the control panel of [Amichiamoci](https://www.amichiamoci.it), a diocesan event held every year in Livorno, Italy.
The portal's interface is in Italian, so this document quotes its labels as they appear on screen.

## ✨ Features

- Management of editions, parishes, personal records and registrations, with identity documents, medical certificates and the data for CSI membership.
- Staff organization with accounts, committee roles and parish contacts.
- Management of teams, tournaments, schedules, fields, results and standings.
- Email sending with the built-in Quill editor, a view of the latest 500 emails and the full history for each recipient.
- File storage on the local disk or on Google Drive, with source encryption and downloads subject to the portal's permissions.
- Google Calendar invitations to events, sent to the edition's Google Group, and to matches, sent to the players.
- Optional API for integrations and periodic tasks run by cron.

![Home dashboard](./.github/screenshots/00.png)

<details>
<summary>More screenshots</summary>

<img src="./.github/screenshots/01.png" alt="Participants" title="Participants list"      width="48%" style="width: 48%">
<img src="./.github/screenshots/02.png" alt="Matches"      title="Match list"             width="48%" style="width: 48%">
<img src="./.github/screenshots/03.png" alt="Scoreboard"   title="Scoreboard example"     width="48%" style="width: 48%">
<img src="./.github/screenshots/04.png" alt="Statistics"   title="More of the statistics" width="48%" style="width: 48%">

</details>

## 🏗️ Architecture

```mermaid
flowchart LR
    accTitle: Architecture of the Staff Portal
    accDescr: Apache or Nginx serves the static files and forwards requests to the Staff Portal. Cron starts the periodic tasks of the same portal, which uses the database, the file storage and the SMTP server.

    browser["🌐 Browser"]
    webserver["🖥️ Apache/Nginx"]
    app["`🐘 **Staff Portal**`"]
    public["📂 Public/"]
    db[("🐬 MySQL/MariaDB")]
    local["📁 Local storage<br />(staff:///)"]
    drive["☁️ Google Drive<br />(drive:///)"]
    smtp["✉️ SMTP server"]

    browser --> webserver
    webserver -->|Static files| public
    webserver -->|Dynamic requests| app
    cron["⏱️ Cron"] -->|Periodic tasks| app

    app -->|Portal data| db
    app -->|Documents| local
    app -.->|🔐 Encryption| drive
    app -->|Email sending| smtp
```

## ⚙️ Installation

<h3>
    <img src="./.github/icons/docker.svg" alt="Docker" title="Docker" height="20" style="display: inline" />
    Docker
</h3>

Prepare an empty `utf8mb4` database on MariaDB 12 or later or MySQL 8 or later, and a user allowed to create tables, views and routines.
If the database server runs in another container, connect both containers to the same Docker network and use the service name as `MYSQL_HOST`.

Set up a `.env` file with the variables described below and restrict access to it with `chmod 600 .env`.
If the database has no users, the initialization creates a demo administrator.
Change the initial password at the first login.

```text
Email: carlo.acutis@demo.amichiamoci.it
Password: amichiamoci
```

```sh
docker pull amichiamoci/staff:latest
docker run -d --name amichiamoci-staff --network amichiamoci \
  --env-file .env --publish 127.0.0.1:8080:8080 \
  --volume amichiamoci-data:/amichiamoci/data amichiamoci/staff:latest
```

The container runs the NGINX web server and PHP-FPM as the unprivileged user `amichiamoci` (UID and GID 82).
The application never runs scripts from the `/amichiamoci/data` volume, so we suggest mounting it with the `noexec,nosuid,nodev` options.

A cron script runs every 30 minutes through [Supercronic](https://github.com/aptible/supercronic).
Its logs are in `/amichiamoci/data/log/schedule.log`.
It uses the time from `/etc/localtime` by default, which you can override with the `TZ` environment variable (e.g. `TZ=Europe/Rome`).

In production, use an HTTPS reverse proxy that preserves the public host and set `SESSION_COOKIE_SECURE=1`.
Before updating an existing installation, back up the database and the data volume.

### Common setup for Apache and NGINX

Clone the repository with `git clone --recurse-submodules https://github.com/Amichiamoci/Staff.git`, because the banner and the partner logos come from the [Loghi](https://github.com/Amichiamoci/Loghi) submodule in `Public/images/loghi`.
In an existing clone, run `git submodule update --init` after every `git pull` and before building the Docker image.
The source archives attached to GitHub releases do not include the submodule.

Install PHP-FPM 8.4 or later with `mysqli`, `gd`, `mbstring`, `fileinfo` and `sodium`, Composer 2 and the `mariadb` client.
Install the dependencies with `composer install --no-interaction --prefer-dist --optimize-autoloader` and check the environment with `composer check-platform-reqs`.

Run `php script/pwa-setup.php` at every release to generate the service worker and the offline page.

Prepare an empty `utf8mb4` database on MariaDB 12 or later or MySQL 8 or later, and set up the `.env` file, including the credentials of the first administrator.
Create the `data/documenti`, `data/certificati`, `data/tmp/cron` and `data/log` directories and make them writable by the PHP user.
Run `php script/build-database.php` and schedule `php /srv/amichiamoci/script/cron.php` every 30 minutes in the system cron as the PHP user.

The examples use a local host on port 8080 and assume that the project is in `/srv/amichiamoci`.
Replace the socket path with the one of your PHP-FPM pool.
For a public installation, set up HTTPS on the server or on the reverse proxy and set `DOMAIN` and `SESSION_COOKIE_SECURE=1`.

<h3>
    <img src="./.github/icons/apache.svg" alt="Apache" title="Apache" height="20" style="display: inline" />
    Apache
</h3>

Install Apache HTTP Server and enable the rewrite, headers, proxy and proxy_fcgi modules.

Copy `docker/apache.htaccess` to `.htaccess` in the project root and enable the virtual host.
Check the configuration with `apachectl configtest`, then reload Apache.
See the [Apache documentation for PHP-FPM](https://httpd.apache.org/docs/2.4/mod/mod_proxy_fcgi.html).

<details>
    <summary>Example Apache configuration</summary>

```apache
Listen 127.0.0.1:8080

<VirtualHost 127.0.0.1:8080>
    ServerName localhost
    DocumentRoot "/srv/amichiamoci"

    <Directory "/srv/amichiamoci">
        Options FollowSymLinks
        AllowOverride FileInfo Options=Indexes,MultiViews
        Require all granted

        <Files "index.php">
            SetHandler "proxy:unix:/run/php/php8.5-fpm.sock|fcgi://localhost/"
        </Files>
    </Directory>

    CustomLog "/var/log/apache2/amichiamoci-access.log" "%h %t %m %U %>s"
</VirtualHost>
```

</details>

<h3>
    <img src="./.github/icons/nginx.svg" alt="Nginx" title="Nginx" height="20" style="display: inline" />
    NGINX
</h3>

Install NGINX and start the PHP-FPM service.

Add a file for the portal to the NGINX HTTP configuration, for example `/etc/nginx/conf.d/amichiamoci.conf`.
Check the configuration with `nginx -t`, then reload NGINX.
See the [NGINX documentation for FastCGI](https://nginx.org/en/docs/http/ngx_http_fastcgi_module.html).

<details>
    <summary>Example NGINX configuration</summary>

```nginx
log_format amichiamoci '$remote_addr [$time_local] "$request_method $uri" $status';

server {
    listen 127.0.0.1:8080;
    server_name localhost;
    root /srv/amichiamoci;
    access_log /var/log/nginx/amichiamoci-access.log amichiamoci;

    if ($uri ~* "^/composer\\.(json|lock)$") {
        return 404;
    }

    if ($uri ~* "(^|/)\\.|\\.(php[0-9]*|phtml|phar|env|tmp|temp|bak|sql|sw[op])([./]|$)|(~|(^|/)#[^/]*#)(/|$)") {
        return 404;
    }

    location ~ ^/(?:(?:css|js|images|quill)/|(?:robots|llms)\.txt|manifest\.json|offline\.html$) {
        rewrite ^ /Public$uri last;
    }

    location ~ ^/Public/ {
        try_files $uri =404;
    }

    location / {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root/index.php;
        fastcgi_pass unix:/run/php/php8.5-fpm.sock;
    }
}
```

</details>

## Test data

Generate the synthetic data and import it into a MariaDB test server.

```sh
php script/mock-database.php > /tmp/portale-mock.sql
mariadb --host=127.0.0.1 --user=test_user --password < /tmp/portale-mock.sql
```

The script generates a new `amichiamoci` database and prints the database name and the test credentials in the terminal.
To choose another name, set `MYSQL_DATABASE` (or `MYSQL_DATABASE_FILE`) or pass it to the script as an argument, and use the same value in the test portal.

## 🔐 Environment variables

The portal reads the variables from the process environment and from the `.env` file in the project root.
Values already in the environment take precedence.
For every portal variable you can also use the `_FILE` suffix to name a file that holds the value, such as `MYSQL_PASSWORD_FILE=/run/secrets/mysql_password`.
The direct variable, when set, takes precedence over its `_FILE` variant.
Keep credentials and keys in a secret manager or in a protected file.

### 🗄️ Database

| Variable | Use |
| --- | --- |
| `MYSQL_HOST` | Host or service name of MariaDB, `localhost` by default. |
| `MYSQL_PORT` | MariaDB port, `3306` by default. |
| `MYSQL_USER` | MariaDB user, `amichiamoci` by default. |
| `MYSQL_PASSWORD` | Password of the MariaDB user. |
| `MYSQL_DATABASE` | Name of the portal's database. |

### 🩺 Site, login and diagnostics

| Variable | Use |
| --- | --- |
| `SITE_NAME` | Name shown in the portal and in emails, `Amichiamoci` by default. |
| `ANDROID_PACKAGE` | Identifier of the Android package published on Google Play. |
| `PLAY_URL` | URL of the Google Play listing, included in the manifest when `ANDROID_PACKAGE` is also set. |
| `MAIN_SITE_URL` | Address of the public site, `https://www.amichiamoci.it` by default. |
| `DOMAIN` | Public host of the portal, used in recovery and tracking links, falling back to the request host, or to `localhost` from the CLI. |
| `SESSION_COOKIE_SECURE` | Set to `1` to mark session cookies as secure even when HTTPS ends at the reverse proxy. |
| `OIDC_USE_HTTP` | Set to `true` to use HTTP callbacks in local development (default: HTTPS). |
| `OIDC_GOOGLE_CLIENT_ID` / `OIDC_GOOGLE_CLIENT_SECRET` | OAuth credentials of the Google web client. |
| `OIDC_FACEBOOK_CLIENT_ID` / `OIDC_FACEBOOK_CLIENT_SECRET` | ID and secret of the Facebook Login app. |
| `OIDC_GITHUB_CLIENT_ID` / `OIDC_GITHUB_CLIENT_SECRET` | ID and secret of the GitHub OAuth App. |
| `RECAPTCHA_PUBLIC_KEY` | Public reCAPTCHA key, which enables the check in the login and password recovery forms. |
| `RECAPTCHA_SECRET_KEY` | Private key for the server-side reCAPTCHA check when it is enabled. |
| `LOG_ROTATING_MAX_FILES` | Number of daily files to keep for the request log, `14` by default. |

Each provider appears on the login page when both of its credentials are set.
For each app, register a callback with the same protocol configured in the portal, the public domain set in `DOMAIN`, the installation path if there is one, and the suffix `/login/callback/google`, `/login/callback/facebook` or `/login/callback/github`.
The portal accepts verified Gmail or Google Workspace addresses, addresses returned with Facebook's `email` permission and primary addresses verified by GitHub.
The address must match an active account that already exists in the portal.
Administrators can see the enabled providers and their client IDs in the **Configurazione generale** panel.

Internal errors are recorded in `data/log/errors.log` and in the PHP log, which in Docker also appears in the container output.

### General configuration

Changes to the switches in **Configurazione generale** are saved one by one and automatically.

### 📧 Email

Administrators can turn open tracking for new emails on or off in **Configurazione generale**.
Tracking is on by default, and unsigned tracking links that were already sent keep working.

| Variable | Use |
| --- | --- |
| `MAIL_OUTPUT_ADDRESS` | Sender address of the emails, required for sending. |
| `SMTP_HOST` | Name of the SMTP server, falling back to `localhost`. |
| `SMTP_PORT` | Port of the server set in `SMTP_HOST`, `25` by default, with implicit TLS on port `465`. |
| `SMTP_USER` | User name for authentication on the `SMTP_HOST` server, with STARTTLS on ports other than `465`. |
| `SMTP_PASSWORD` | Password for SMTP authentication. |
| `CRON_CAPTURE_OUTGOING_ADDRESS` | Test address that replaces the recipient of the birthday emails and of the event and match invitations sent by the cron. |

### 📅 Event invitations

The cron creates an entry in the primary calendar of a Google account and invites the edition's Google Group to every event that starts within two days.
Each event is invited only once, with an indicative duration of two hours.
Google always shows the reply buttons, so the description of events with registration links to the form in the app.
Changes and removals made after the invitation must be copied to Google Calendar by hand.

| Variable | Use |
| --- | --- |
| `APP_URL` | Address of the public app for registration links, `https://app.amichiamoci.it` by default, also published by [`/status`](#-public-status). |
| `GOOGLE_CALENDAR_CLIENT_ID` | OAuth client ID, which can be the same as the one for Google Drive. |
| `GOOGLE_CALENDAR_CLIENT_SECRET` | OAuth client secret. |
| `GOOGLE_CALENDAR_REFRESH_TOKEN` | OAuth token with offline access and the `https://www.googleapis.com/auth/calendar.events` permission. |

1. Enable the Google Calendar API in the Google Cloud project.
2. Authorize the Google account that owns the group and save the token.
   If the OAuth consent screen is in the "Testing" state, the token expires after seven days.
3. From the **Liste** menu open **Indirizzi email**, create the group and paste the lists.
   Allow only managers to see the members and to post.
4. Save the group's address in the edition.
   Invitations start at the next cron run and stop when the field is emptied.

### ⚽ Match invitations

The cron invites the players of both teams to every match with a date and time that starts within two days.
Guests do not see the other addresses, and anyone without a valid email does not receive the invitation.
At every run, the cron updates the entries when the date, time, field or players change.
Entries are cancelled for matches that are deleted, lose their date or time, or are forfeited before they start.
Each run creates at most nine new entries, to spread the invitations over the day.
If Google rejects a request because of its limits, the cron stops and resumes at the next run.

Invitations use the same `GOOGLE_CALENDAR_*` variables as events, but not the Google Group.
An administrator turns them on in **Configurazione generale**, where they are off by default.
With `CRON_CAPTURE_OUTGOING_ADDRESS`, every invitation reaches only the test address and the entries already sent to players stay unchanged.

### Migration from v2 to v3

To upgrade an installation with existing data, follow the [migration guide](MIGRATION.md).

### 📁 Storage and Google Drive

| Variable | Use |
| --- | --- |
| `FILE_MAX_SIZE` | Application limit in bytes for each uploaded file, `10485760` (10 MiB) by default. |
| `VFS_DRIVE_FOLDER` | Name of the Google Drive folder. |
| `VFS_DRIVE_CLIENT_ID` | OAuth client ID for the Google Drive API. |
| `VFS_DRIVE_CLIENT_SECRET` | OAuth client secret. |
| `VFS_DRIVE_REFRESH_TOKEN` | OAuth token with offline read and write access to the folder. |
| `VFS_DRIVE_BASE_KEY` | Encryption key for the whole Drive source, base64-encoded from 32 random bytes. |

The portal always mounts `staff:///` on the `data/` directory.
When all five Drive variables are set, new files are saved in the encrypted `drive:///` source.
Generate the key only once with `base64_encode(random_bytes(32))` and keep it, because it is needed to read the files again.
Before updating from a version that encrypted files per person, decrypt them with the previous version and rewrite them with the source key, keeping their URIs.

### ⚽ CSI export

The system can export the current participants to an Excel file supported by [Centro Sportivo Italiano](https://www.centrosportivoitaliano.it "Visit their website"), our insurance provider.

| Variable | Use |
| --- | --- |
| `LEGAL_ADDRESS` | Legal address in the export, as street, number, municipality, postal code and province, empty by default. |
| `CODICE_COMITATO_CSI` | Committee code to include in the CSI export. |
| `CODICE_SOCIETA_CSI` | Club code to include in the CSI export. |

### 🛠️ Docker build

| Argument | Use |
| --- | --- |
| `PHP_VERSION` | PHP runtime series in the image, `8.5` by default. |
| `DEBUG_APP` | Set to `1` during the build to include Xdebug and the development dependencies. |

## 📦 Available Docker images

The application is available as `amichiamoci/staff` on Docker Hub and as `ghcr.io/amichiamoci/staff` on GitHub Container Registry.

- [Docker Hub](https://hub.docker.com/r/amichiamoci/staff/tags)
- [GitHub Container Registry](https://github.com/orgs/Amichiamoci/packages/container/package/staff)

| Tag | Content |
| --- | --- |
| `:latest` | Image of the most recent published release. |
| `:v1.2.3` | Image of a specific release, identified by its version number. |
| `:nightly` | Development image with the latest changes, suitable for testing. |

## 📱 Installable application (PWA)

The portal can be opened in the browser or installed as a standalone application on smartphones, tablets and desktops.
Login, permissions and session expiry follow the same rules as the site.
After login, the portal offers the installation on the home page in compatible browsers.
If you dismiss the offer, you can reopen it from the footer with **Installa come app**.

- **Android, Chrome and Samsung Internet.** Tap **Installa come app** and follow the browser's prompt or the instructions to add the portal to the home screen.
- **iPhone and iPad.** Open the portal in Safari, tap **Share**, choose **Add to Home Screen** and confirm.
  If available, turn on **Open as Web App**.
- **Chrome and Edge on desktop.** Use **Installa come app** or the install command in the address bar.
- **Safari on macOS.** In compatible versions, use **File → Add to Dock**.
  Availability depends on the version of Safari and of the system.

## 📣 Public status

`GET /status` returns a public JSON object about the current year's edition, without login.
It contains the `year`, the `motto`, an Italian `status` message based on the open registrations and the number of participants, and the `app_url`.
`motto` is `null` when it is missing, and `app_url` only when `APP_URL` is set to an empty string.

```json
{
  "year": 2027,
  "motto": "motto here",
  "status": "Le iscrizioni sono aperte!",
  "app_url": "https://app.amichiamoci.it"
}
```

## 📜 License

The original code of the _Portale Staff Amichiamoci_ is distributed under the [PolyForm Noncommercial License 1.0.0](LICENSE.md).
The license allows you to use, modify and redistribute the code for noncommercial purposes under the conditions set out in its text.
Third-party components and external services remain subject to their own licenses and terms of use.

For the list of licenses of the third-party components and packages included in this project, see the `extra` section of `composer.json` or the `/credits` page of the portal itself.
