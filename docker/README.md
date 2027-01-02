![Amichiamoci](https://raw.githubusercontent.com/Amichiamoci/Loghi/main/banner/amichiamoci-banner.png)

# Portale Staff Amichiamoci

The **Staff Portal** is the control panel of [Amichiamoci](https://www.amichiamoci.it), a diocesan event held every year in Livorno, Italy.
It manages editions, registrations, staff, teams, tournaments and results, and provides the API used by the [participants' app](https://hub.docker.com/r/amichiamoci/app).
The portal's interface is in Italian.

The image contains NGINX, PHP-FPM and the scheduler of the periodic tasks.
It answers over HTTP on port **80**, runs as an unprivileged user and needs a separate MariaDB or MySQL database.

## Tags

| Tag | Content |
| --- | --- |
| `latest` | The most recent [release](https://github.com/Amichiamoci/Staff/releases). |
| `vX.Y.Z` | The release with the same name. |
| `nighly` | The latest changes on the main branch, for testing only. The tag is spelled this way. |

The same images are on GitHub Container Registry as `ghcr.io/amichiamoci/staff`.

```sh
docker pull amichiamoci/staff:latest
```

## Quick start

In an empty directory, create a `.env` file with a random database password.
Use only letters and digits in this password, because the portal passes it to a shell command when it creates the tables.

```sh
echo "MYSQL_PASSWORD=$(openssl rand -hex 32)" > .env
chmod 600 .env
```

Save this file as `docker-compose.yml` in the same directory:

```yaml
services:
  staff:
    image: amichiamoci/staff:latest
    restart: unless-stopped
    env_file: .env
    environment:
      MYSQL_HOST: mariadb
      MYSQL_USER: amichiamoci
      MYSQL_DATABASE: amichiamoci
      TZ: Europe/Rome
    ports:
      - 127.0.0.1:8080:80
    volumes:
      - staff_data:/amichiamoci/data
    depends_on:
      mariadb:
        condition: service_healthy

  mariadb:
    image: mariadb:12
    restart: unless-stopped
    environment:
      MARIADB_DATABASE: amichiamoci
      MARIADB_USER: amichiamoci
      MARIADB_PASSWORD: ${MYSQL_PASSWORD:?Set MYSQL_PASSWORD in the .env file}
      MARIADB_RANDOM_ROOT_PASSWORD: "1"
    volumes:
      - mariadb_data:/var/lib/mysql
    healthcheck:
      test: ["CMD", "healthcheck.sh", "--connect", "--innodb_initialized"]
      interval: 5s
      timeout: 5s
      retries: 24

volumes:
  staff_data:
  mariadb_data:
```

Start the containers and wait until they are ready:

```sh
docker compose up -d --wait
```

The first start creates the tables and, if there are no users, a demo administrator.
Open <http://127.0.0.1:8080> and sign in:

```text
Email: carlo.acutis@demo.amichiamoci.it
Password: amichiamoci
```

**Change this password before making the portal reachable by others.**

### With an existing database

Prepare an empty `utf8mb4` database on MariaDB 12 or later or MySQL 8 or later, and a user allowed to create tables, views and routines.
Put the `MYSQL_*` variables in `.env`, then start only the portal.
Replace `my-network` with a Docker network from which the database can be reached.

```sh
docker run -d --name amichiamoci-staff --restart unless-stopped \
  --network my-network --env-file .env \
  --publish 127.0.0.1:8080:80 \
  --volume staff_data:/amichiamoci/data \
  amichiamoci/staff:latest
```

`docker run` keeps quotes in `--env-file` values as part of the value, so write them without quotes.

### In production

Put an HTTPS reverse proxy in front of the portal, make it preserve the public host, and add these lines to `.env`:

```sh
DOMAIN=staff.example.org
SESSION_COOKIE_SECURE=1
```

After changing `.env`, run `docker compose up -d` again to apply it.

## Data, logs and updates

| Path | Content |
| --- | --- |
| `/amichiamoci/data` | Uploaded documents and certificates, temporary files and logs. Keep it in a volume and back it up. |
| `/amichiamoci/data/log/errors.log` | Internal errors, also shown by `docker compose logs staff`. |
| `/amichiamoci/data/log/schedule.log` | Output of the periodic tasks, which run every 30 minutes. |

If you mount a host directory instead of a named volume, make it writable by UID and GID `82`.
The portal never runs scripts from this volume, so you can mount it with the `noexec,nosuid,nodev` options.

Before an update, back up the database and the data volume, and read the [release notes](https://github.com/Amichiamoci/Staff/releases).

```sh
docker compose pull
docker compose up -d --wait
```

To upgrade from v2, follow the [migration guide](https://github.com/Amichiamoci/Staff/blob/main/MIGRATION.md) first.

## Configuration variables

Only the database connection is required.
For every variable except `TZ`, you can add the `_FILE` suffix to read the value from a file, such as `MYSQL_PASSWORD_FILE=/run/secrets/mysql_password`.
The file must be readable by UID `82` and must not end with a newline, which would become part of the value.
If both are set, the variable without the suffix wins, even when it is empty.

### Database

| Variable | Use | Default |
| --- | --- | --- |
| `MYSQL_HOST` | Host or service name of the database. | `localhost` |
| `MYSQL_PORT` | Port of the database. | `3306` |
| `MYSQL_USER` | Database user. | `amichiamoci` |
| `MYSQL_PASSWORD` | Password of the database user, with only letters and digits. | None |
| `MYSQL_DATABASE` | Name of the database. Always set it, because the first start needs it to create the tables. | None |

### Site

| Variable | Use | Default |
| --- | --- | --- |
| `DOMAIN` | Public host of the portal, without `https://`, used in links and login callbacks. | Host of the request |
| `SESSION_COOKIE_SECURE` | Set to `1` when visitors use HTTPS, even if it ends at the reverse proxy. | Off |
| `SITE_NAME` | Name shown in the portal and in emails. | `Amichiamoci` |
| `MAIN_SITE_URL` | Address of the public site. | `https://www.amichiamoci.it` |
| `APP_URL` | Address of the participants' app, used in the registration links of event invitations. | `https://app.amichiamoci.it` |
| `ANDROID_PACKAGE`, `PLAY_URL` | Android package and its Google Play address, added to the web manifest when both are set. | None |
| `LOG_ROTATING_MAX_FILES` | Number of daily request logs to keep. | `14` |
| `TZ` | Time zone of the scheduler, such as `Europe/Rome`. | UTC |

### Login

Each provider appears on the login page when both of its credentials are set.
Register `https://<DOMAIN>/login/callback/google`, `/facebook` or `/github` as the callback address.
Only people who already have an active account with the same email address can sign in.

| Variable | Use |
| --- | --- |
| `OIDC_GOOGLE_CLIENT_ID`, `OIDC_GOOGLE_CLIENT_SECRET` | Credentials for Google. |
| `OIDC_FACEBOOK_CLIENT_ID`, `OIDC_FACEBOOK_CLIENT_SECRET` | Credentials for Facebook. |
| `OIDC_GITHUB_CLIENT_ID`, `OIDC_GITHUB_CLIENT_SECRET` | Credentials for GitHub. |
| `OIDC_USE_HTTP` | Set to `true` to use HTTP callbacks, for local development only. |
| `RECAPTCHA_PUBLIC_KEY`, `RECAPTCHA_SECRET_KEY` | reCAPTCHA v3 keys, which protect login and password recovery. Set both or neither. |

### Email

The image has no mail server, so the portal needs an external one to send emails.

| Variable | Use | Default |
| --- | --- | --- |
| `MAIL_OUTPUT_ADDRESS` | Sender address, required to send emails. | None |
| `SMTP_HOST` | SMTP server. | `localhost` |
| `SMTP_PORT` | Port of the SMTP server. Port `465` uses implicit TLS. | `25` |
| `SMTP_USER`, `SMTP_PASSWORD` | SMTP credentials. With a user, ports other than `465` use STARTTLS. | None |
| `CRON_CAPTURE_OUTGOING_ADDRESS` | Test address that receives the birthday emails and the calendar invitations instead of the real recipients. | None |

### Google Calendar invitations

The periodic tasks can invite the edition's Google Group to events, and players to their matches.
The [main README](https://github.com/Amichiamoci/Staff#-event-invitations) explains how to authorize the account and turn the invitations on.

| Variable | Use |
| --- | --- |
| `GOOGLE_CALENDAR_CLIENT_ID`, `GOOGLE_CALENDAR_CLIENT_SECRET` | OAuth credentials, which can be the same as those for Google Drive. |
| `GOOGLE_CALENDAR_REFRESH_TOKEN` | Token with offline access and the `https://www.googleapis.com/auth/calendar.events` permission. |

### Files and Google Drive

Files are saved in the data volume, or on Google Drive when its credentials are set.

| Variable | Use | Default |
| --- | --- | --- |
| `FILE_MAX_SIZE` | Largest size of each uploaded file, in bytes. PHP's own limits also apply, as explained below. | `10485760` (10 MiB) |
| `VFS_DRIVE_CLIENT_ID`, `VFS_DRIVE_CLIENT_SECRET` | OAuth credentials for the Google Drive API. | None |
| `VFS_DRIVE_REFRESH_TOKEN` | Token with offline read and write access to the folder. | None |
| `VFS_DRIVE_FOLDER` | Name of the Drive folder. | `/` |
| `VFS_DRIVE_BASE_KEY` | Encryption key of the files on Drive: 32 random bytes in Base64. Without it, files are not encrypted. | None |

Generate the encryption key once with `openssl rand -base64 32` and keep a copy: without it, the files cannot be read again.

PHP in this image accepts at most 2 MiB per file and 8 MiB per request.
To accept larger files, save these lines as `uploads.ini`:

```ini
upload_max_filesize = 10M
post_max_size = 40M
```

Then add the file to the volumes of the `staff` service:

```yaml
      - ./uploads.ini:/usr/local/etc/php/conf.d/uploads.ini:ro
```

### CSI export

These values fill the Excel file for [Centro Sportivo Italiano](https://www.centrosportivoitaliano.it).

| Variable | Use |
| --- | --- |
| `LEGAL_ADDRESS` | Legal address as street, number, municipality, postal code and province, separated by commas. |
| `CODICE_COMITATO_CSI` | Committee code. |
| `CODICE_SOCIETA_CSI` | Club code. |

## More information

The [README on GitHub](https://github.com/Amichiamoci/Staff#readme) describes the features and the installation without Docker.
Report problems in the [issues](https://github.com/Amichiamoci/Staff/issues).
The project uses the [PolyForm Noncommercial License 1.0.0](https://github.com/Amichiamoci/Staff/blob/main/LICENSE.md).
