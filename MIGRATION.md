# Migrating from v2 to v3

This procedure upgrades an installation based on [version 2](https://github.com/Amichiamoci/Staff/tree/v2) of the *Staff Portal* to version 3.
It always creates the database schema of the v3 code it runs from, so a v2 database reaches the current release in one step.
It does not cover updates from one v3 release to another.

The script reads the database named by `MYSQL_DATABASE` (or `MYSQL_DATABASE_FILE`) and creates a database with the `_v3` suffix on the same server.
For example, from `amichiamoci` it creates `amichiamoci_v3`.
The source database and the local files stay available for recovery.
Plan a maintenance window that covers the SQL copy, the upload to Drive, the checks and the version switch.

## 1. Prepare the installation

1. Keep the v2 image or revision and the configuration needed to start it again.
   Get the v3 code and Docker Compose ready without starting the v3 web service.
2. Stop the v2 portal, its cron and any other process that could change the database or the files.
   Leave the database service running.
   Make a restorable backup of the complete v2 database and of `data/`, including the files in `documenti/` and `certificati/`.
   Keep v2 writes stopped during any later attempts too.
3. In the v3 root, make the original `data/` directory available to the Compose mount `../data:/amichiamoci/data`.
   In `.env`, set `MYSQL_DATABASE` to the name of the **v2** database, then check `MYSQL_HOST`, `MYSQL_PORT`, `MYSQL_USER` and `MYSQL_PASSWORD`.
   In the included Compose file the default host is `mariadb`.
   The account must be able to read v2 and to create and manage the destination, including indexes, views, triggers and routines.
   The name with the suffix must be free at the first run.
4. Set `VFS_DRIVE_CLIENT_ID`, `VFS_DRIVE_CLIENT_SECRET`, `VFS_DRIVE_REFRESH_TOKEN`, `VFS_DRIVE_FOLDER` and `VFS_DRIVE_BASE_KEY` as described in the [README](README.md).
   The token must allow reading and writing in the chosen folder, and the key must represent 32 bytes in base64.
   Keep a safe copy of the key and use the same configuration for the migration, later attempts and the v3 portal.
   Reserve the Drive folder for the migration for the whole copy.

## 2. Run the copy

Run the commands from the root of the v3 project.
Compose builds the image from the current code, starts MariaDB if needed, waits until it is ready and runs the migration in a temporary container.

```sh
docker compose --env-file .env -f .vscode/docker-compose.yml run --build --rm staff php script/migrate-v2.php
```

Keep the output in the private records of the upgrade.
Warnings identify users and files by their record IDs.
Before the copy, the destination widens the `token.requesting_browser` column to 256 characters to keep historical data whole.
The SQL copy uses a transaction and the v3 constraints.
An error during the transfer rolls back the whole copy of the rows.
The file phase starts after the commit.

### How the data maps

| v2 tables | v3 destination and conversion |
| --- | --- |
| `tipi_documento`, `anagrafiche` | `document_type`, `person`, with original IDs, expiry dates, file references and timestamps |
| `commissioni`, `parrocchie` | `committee`, `parish`, with original IDs |
| `edizioni`, `punteggio_parrocchia` | `edition`, `parish_score`, with the year in place of the edition ID |
| `iscritti`, `squadre_iscritti` | `participant`, `team_participant`, keyed by year and person, with guardian, certificate, shirt and team membership |
| `sport`, `squadre`, `campi` | `sport`, `team`, `field`, with normalized sport areas and original coordinates |
| `tipi_torneo`, `tornei`, `partecipaz_squad_torneo` | `tournament_type`, `tournament`, `tournament_team` |
| `partite`, `punteggi` | `match`, `score`, including forfeits |
| `utenti`, `staffisti` | `user`, with user ID, password hash, status, privileges, parish and person |
| `ruoli_staff`, `partecipaz_staff_ediz` | `user_role`, `user_participation`, linked to the user and the year |
| `sessioni`, `token` | `login_session`, `token` for the migrated users |
| `email` | `email`, with recipient, content, dates and tracking status |
| `api_token`, `api_usage`, `cron` | Tables with the same names, with original keys, counters and schedules |

The migration keeps historical attributes in columns of the imported rows: `document_type.regex`, `person.document_code`, `person.self_generated`, `edition.legacy_id`, `edition.image_path`, `edition.logo_author`, `participant.legacy_id`, `sport.original_area` and `user_participation.is_referente`.
The `tournament.successor` foreign key keeps the relationship between tournaments, even when the successor has a higher ID.
The copy also enforces foreign keys while it converts edition and registration IDs.
Tables and columns that exist only in v3 receive the initial values of the v3 schema.

Test teams and staff participations that point to a missing edition are left out of the copy.
For those teams, their links to participants and tournaments, the matches they played and the related scores are left out too.
If an excluded team appears only as the winner of a forfeit, the match is kept with that reference set to null.
The original records stay in the v2 database.

### Reported users and files

The login address comes from `utenti → staffisti → anagrafiche.email`, trimmed and converted to lowercase.
The script reports and skips users without a unique link, or whose email is missing, invalid or shared, together with the records that need that account.
The person's record and registrations are still transferred.
For duplicate staff roles or participations, it keeps the record with the lowest ID and reports the others.

Each reference that starts with `staff:///` in `person.document` and `participant.medical_certificate` is looked up under `data/`.
For example, `staff:///documenti/esempio.pdf` corresponds to `data/documenti/esempio.pdf`.
The script writes through the encrypted VirtualFS, reads the decrypted bytes back and updates the record to `drive:///documenti/esempio.pdf` only if the contents match.
A missing local file keeps its original reference and the copy continues.
A file that is already on Drive with identical content can be reused.
Different content stops the migration and keeps both versions.

## 3. Read the result and resume

| Exit code | Meaning | Action |
| --- | --- | --- |
| `0` | Copy completed with no missing local files | Review the warnings about users and check the destination |
| `2` | Copy completed with missing local files | Find the originals by the reported IDs, restore them in `data/` and repeat the command |
| `1` | Configuration, SQL, storage or verification error | Fix the cause before switching to v3 |

To resume, leave `MYSQL_DATABASE` on the **source** database and repeat the `run` command from section 2.
A single control table, `v2_migration`, records the source and the completed SQL phases so that the migration can resume.
After the SQL commit, the script resumes from the references that are still local and checks any interrupted uploads before updating the rows.
If a file fails, the message gives the record, the operation and the available filesystem or Drive codes.
For a temporary request limit (HTTP 429 or the `rateLimitExceeded` reason), wait before resuming from section 2.
For a conflict on Drive, check the folder, the key and the contents with the person in charge before moving or replacing a file.
If an SQL constraint rejects historical data, find the table in the last `Copying` line and fix the incompatibility on a verified working copy of v2.
If the destination already exists without a valid marker, the script stops.
Keep that database and check where it came from before trying again.

## 4. Switch to v3

1. Set `MYSQL_DATABASE` to the destination database, for example `amichiamoci_v3`, and keep the same Drive configuration.
2. Start the v3 portal, sign in with a migrated account and check people, registrations, matches and a few documents.
3. Keep the v2 database and the backup until you have finished checking.
