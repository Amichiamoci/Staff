-- Run from the repository root against an existing v3 database before updating the portal.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_520_ci;

ALTER TABLE `edition`
    ADD COLUMN `google_group` VARCHAR(254) DEFAULT NULL;

ALTER TABLE `edition_event`
    ADD COLUMN `invited_at` DATETIME DEFAULT NULL;

SOURCE Database/views/14_event_invitation.sql
