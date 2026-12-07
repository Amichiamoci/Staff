-- Run from the repository root against an existing v3 database during maintenance.
RENAME TABLE `event_participant` TO `participant`;

SET SESSION sql_mode = 'NO_AUTO_VALUE_ON_ZERO';
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_520_ci;

SOURCE Database/functions/person.sql
SOURCE Database/procedures/parish_issues.sql
SOURCE Database/procedures/participant.sql
SOURCE Database/procedures/team.sql
SOURCE Database/views/01_participant.sql
SOURCE Database/views/04_match.sql
SOURCE Database/views/05_parish.sql
SOURCE Database/views/10_dashboard.sql
SOURCE Database/views/11_api.sql
SOURCE Database/views/12_events.sql
