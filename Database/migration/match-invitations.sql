-- Run from the repository root against an existing v3 database before updating the portal.
-- Run event-invitations.sql first.
-- In phpMyAdmin, where SOURCE is not available, run the contents of the file it names instead.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_520_ci;

-- There is no foreign key to `match`, because the calendar entry of a deleted match still has to be cancelled.
CREATE TABLE `match_invitation` (
  `match_id`    INT NOT NULL PRIMARY KEY,
  `calendar_id` VARCHAR(64) NOT NULL,
  `starts_at`   DATETIME NOT NULL,
  `fingerprint` CHAR(64) DEFAULT NULL,
  `is_test`     BOOLEAN NOT NULL DEFAULT FALSE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

INSERT INTO `settings` (`name`, `enabled`)
VALUES ('match_invitations_enabled', FALSE);

SOURCE Database/views/15_match_invitation.sql
