SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
-- Stored routines inherit the database defaults when they are created.
ALTER DATABASE CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_520_ci;
START TRANSACTION;
SET TIME_zone = "+00:00";


/*!40101 SET foreign_key_checks = 0 */;

--
-- Area DOCUMENTI
--

DROP TABLE IF EXISTS `document_type`;
CREATE TABLE `document_type` (
  `id`    INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
  `label` VARCHAR(64) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

INSERT INTO `document_type` (`label`)
VALUES
('Carta d''Identità'),
('Patente di guida'),
('Passaporto'),
('Patente nautica'),
('Tessera universitaria'),
('Documento generico');

DROP TABLE IF EXISTS  `person`;
CREATE TABLE `person` (
  `id`              INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
  `name`            VARCHAR(128) NOT NULL,
  `surname`         VARCHAR(256) NOT NULL,
  `birth_date`      DATE NOT NULL,
  `birth_place`     VARCHAR(256) NOT NULL,
  `phone`           VARCHAR(16) DEFAULT NULL,
  `email`           VARCHAR(128) DEFAULT NULL,
  `tax_code`        VARCHAR(64) NOT NULL,
  `document_type`   INT NOT NULL,
  `document_expiry` DATE DEFAULT NULL,
  `document`        VARCHAR(4096) NOT NULL,
  `creation_ts`     TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `update_ts`       TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,

  UNIQUE KEY `tax_code` (`tax_code`) USING BTREE,
  KEY `person_email` (`email`),
  FOREIGN KEY (`document_type`) REFERENCES `document_type` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;


--
-- Area STAFF
--

DROP TABLE IF EXISTS `committee`;
CREATE TABLE `committee` (
  `id`   INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
  `name` VARCHAR(256) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

DROP TABLE IF EXISTS `parish`;
CREATE TABLE `parish` (
  `id`      INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
  `name`    VARCHAR(256) NOT NULL,
  `address` VARCHAR(256) DEFAULT NULL,
  `website` VARCHAR(128) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

INSERT INTO `parish` (`name`)
VALUES ('Diocesi (parrocchia generica)');

--
-- Area PARTITE
--

DROP TABLE IF EXISTS `sport`;
CREATE TABLE `sport` (
  `id`   INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
  `name` VARCHAR(256) NOT NULL,
  `area` VARCHAR(16) NOT NULL,

  CONSTRAINT `sport_area_allowed` CHECK (CAST(`area` AS BINARY) IN ('Calcio', 'Pallavolo', 'Basket'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

DROP TABLE IF EXISTS `team`;
CREATE TABLE `team` (
  `id`           INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
  `name`         VARCHAR(128) NOT NULL,
  `parish`       INT NOT NULL,
  `sport`        INT NOT NULL,
  `edition_year` YEAR(4) NOT NULL,
  `contacts`     VARCHAR(2048) DEFAULT NULL,

  UNIQUE KEY `team_edition` (`id`, `edition_year`),
  FOREIGN KEY (`parish`)       REFERENCES `parish` (`id`),
  FOREIGN KEY (`sport`)        REFERENCES `sport` (`id`),
  FOREIGN KEY (`edition_year`) REFERENCES `edition` (`year`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

DROP TABLE IF EXISTS `tournament_type`;
CREATE TABLE `tournament_type` (
  `id`   INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(64) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

INSERT INTO `tournament_type` (`id`, `name`)
VALUES
(1, 'Italiana (girone)'),
(2, 'Eliminazione Diretta');

DROP TABLE IF EXISTS `tournament`;
CREATE TABLE `tournament` (
  `id`              INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
  `edition_year`    YEAR(4) NOT NULL,
  `name`            VARCHAR(128) NOT NULL,
  `sport`           INT NOT NULL,
  `tournament_type` INT NOT NULL,

  FOREIGN KEY (`sport`)           REFERENCES `sport` (`id`),
  FOREIGN KEY (`tournament_type`) REFERENCES `tournament_type` (`id`),
  FOREIGN KEY (`edition_year`)    REFERENCES `edition` (`year`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

DROP TABLE IF EXISTS `team_participant`;
CREATE TABLE `team_participant` (
  `team`         INT NOT NULL,
  `edition_year` YEAR(4) NOT NULL,
  `person_id`    INT NOT NULL,

  PRIMARY KEY (`team`, `person_id`),
  FOREIGN KEY (`team`, `edition_year`)      REFERENCES `team` (`id`, `edition_year`)                     ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`edition_year`, `person_id`) REFERENCES `participant` (`edition_year`, `person_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;


DROP TABLE IF EXISTS `field`;
CREATE TABLE `field` (
  `id`          INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
  `name`        VARCHAR(128) NOT NULL,
  `address`     VARCHAR(256) NOT NULL,
  `location`    POINT DEFAULT NULL,
  `hourly_cost` DECIMAL(9,2) DEFAULT NULL CHECK (`hourly_cost` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

DROP TABLE IF EXISTS `match`;
CREATE TABLE `match` (
  `id`                  INT PRIMARY KEY NOT NULL AUTO_INCREMENT,
  `tournament`          INT NOT NULL,
  `date`                DATE DEFAULT NULL,
  `time`                TIME DEFAULT NULL,
  `field`               INT DEFAULT NULL,
  `home_team`           INT NOT NULL,
  `away_team`           INT NOT NULL,
  `forfeit_winner_team` INT DEFAULT NULL,

  FOREIGN KEY (`field`)               REFERENCES `field` (`id`)      ON DELETE SET NULL ON UPDATE CASCADE,
  FOREIGN KEY (`home_team`)           REFERENCES `team` (`id`)       ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`away_team`)           REFERENCES `team` (`id`)       ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`tournament`)          REFERENCES `tournament` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`forfeit_winner_team`) REFERENCES `team` (`id`)       ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

DROP TABLE IF EXISTS `score`;
CREATE TABLE `score` (
  `id`    INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
  `match` INT NOT NULL,
  `home`  VARCHAR(8) NOT NULL,
  `guest` VARCHAR(8) NOT NULL,

  FOREIGN KEY (`match`) REFERENCES `match` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

-- There is no foreign key to `match`, because the calendar entry of a deleted match still has to be cancelled.
DROP TABLE IF EXISTS `match_invitation`;
CREATE TABLE `match_invitation` (
  `match_id`    INT NOT NULL PRIMARY KEY,
  `calendar_id` VARCHAR(64) NOT NULL,
  `starts_at`   DATETIME NOT NULL,
  `fingerprint` CHAR(64) DEFAULT NULL,
  `is_test`     BOOLEAN NOT NULL DEFAULT FALSE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

DROP TABLE IF EXISTS `tournament_team`;
CREATE TABLE `tournament_team` (
  `tournament` INT NOT NULL,
  `team`       INT NOT NULL,

  PRIMARY KEY (`tournament`,`team`),
  FOREIGN KEY (`team`)       REFERENCES `team` (`id`)       ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`tournament`) REFERENCES `tournament` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;


--
-- Area Sistema
--

DROP TABLE IF EXISTS `user`;
CREATE TABLE `user` (
  `id`         INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
  `email`      VARCHAR(64) NOT NULL UNIQUE,
  `password`   VARCHAR(256) NOT NULL,
  `is_admin`   BOOLEAN NOT NULL DEFAULT FALSE,
  `is_blocked` BOOLEAN NOT NULL DEFAULT FALSE,
  `person_id`  INT NOT NULL UNIQUE,
  `parish`     INT NOT NULL,

  CONSTRAINT `user_email_lowercase` CHECK (BINARY `email` = BINARY LOWER(`email`)),
  FOREIGN KEY (`person_id`) REFERENCES `person` (`id`),
  FOREIGN KEY (`parish`)    REFERENCES `parish` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

DROP TABLE IF EXISTS `user_role`;
CREATE TABLE `user_role` (
  `id`                INT NOT NULL AUTO_INCREMENT,
  `committee`         INT NOT NULL,
  `user_id`           INT NOT NULL,
  `edition_year`      YEAR(4) NOT NULL,

  PRIMARY KEY (`id`),
  UNIQUE KEY `user_role_user_edition_committee` (`user_id`, `edition_year`, `committee`),
  FOREIGN KEY (`committee`)                         REFERENCES `committee` (`id`),
  FOREIGN KEY (`user_id`)                           REFERENCES `user` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`edition_year`)                      REFERENCES `edition` (`year`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;



DROP TABLE IF EXISTS `login_session`;
CREATE TABLE `login_session` (
  `id`         INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
  `user_id`    INT NOT NULL,
  `user_flag`  VARCHAR(64) NOT NULL,
  `device_ip`  VARCHAR(32) DEFAULT NULL,
  `time_log`   TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `time_start` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

  FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

DROP TABLE IF EXISTS `email`;
CREATE TABLE `email` (
  `id`               INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
  `recipient`        VARCHAR(64) NOT NULL,
  `subject`          VARCHAR(128) DEFAULT NULL,
  `body`             TEXT,
  `sent`             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `opened`           TIMESTAMP NULL DEFAULT NULL,
  `tracking_enabled` BOOLEAN NOT NULL DEFAULT TRUE,

  KEY `email_recipient` (`recipient`),
  KEY `email_sent` (`sent`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

DROP TABLE IF EXISTS `token`;
CREATE TABLE `token` (
  `value`              VARCHAR(64) PRIMARY KEY NOT NULL,
  `secret`             VARCHAR(8) NOT NULL,
  `generation_date`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expiration_date`    DATETIME NOT NULL,
  `usage_date`         DATETIME DEFAULT NULL,
  `user_id`            INT NOT NULL,
  `email`              VARCHAR(64) NOT NULL,
  `requesting_ip`      VARCHAR(15) DEFAULT NULL,
  `requesting_browser` VARCHAR(128) DEFAULT NULL,

  FOREIGN KEY (`user_id`) REFERENCES `user` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

--
-- Area Iscrizioni
--

DROP TABLE IF EXISTS `edition`;
CREATE TABLE `edition` (
  `year`         YEAR(4) NOT NULL PRIMARY KEY,
  `motto`        VARCHAR(256) DEFAULT NULL,
  `google_group` VARCHAR(254) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

INSERT INTO `edition` (`year`)
VALUES (YEAR(CURRENT_DATE));

DROP TABLE IF EXISTS `event`;
CREATE TABLE `event` (
  `id`   INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
  `name` VARCHAR(256) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

DROP TABLE IF EXISTS `edition_event`;
CREATE TABLE `edition_event` (
  `event_id`           INT NOT NULL,
  `edition_year`       YEAR NOT NULL,
  `parish`             INT NOT NULL,
  `starts_at`          DATETIME NOT NULL,
  `description`        TEXT,
  `registration_label` VARCHAR(32) CHECK (`registration_label` IN ('Segnala partecipazione', 'Iscrivi la tua squadra')),
  `show_food_needs`    BOOLEAN NOT NULL DEFAULT TRUE,
  `invited_at`         DATETIME DEFAULT NULL,

  PRIMARY KEY (`event_id`, `edition_year`),
  FOREIGN KEY (`event_id`)     REFERENCES `event` (`id`),
  FOREIGN KEY (`edition_year`) REFERENCES `edition` (`year`),
  FOREIGN KEY (`parish`)       REFERENCES `parish` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

DROP TABLE IF EXISTS `event_registration`;
CREATE TABLE `event_registration` (
  `event_id`     INT NOT NULL,
  `edition_year` YEAR NOT NULL,
  `person_id`    INT NOT NULL,
  `attendees`    INT NOT NULL DEFAULT 1 CHECK (`attendees` >= 1),
  `food_needs`   TEXT,
  `created_at`   TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),

  PRIMARY KEY (`event_id`, `edition_year`, `person_id`),
  FOREIGN KEY (`event_id`, `edition_year`) REFERENCES `edition_event` (`event_id`, `edition_year`),
  FOREIGN KEY (`person_id`)                REFERENCES `person` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

DROP TABLE IF EXISTS `shirt_size`;
CREATE TABLE `shirt_size` (
  `size` VARCHAR(8) NOT NULL PRIMARY KEY
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

INSERT INTO `shirt_size` (`size`)
VALUES ('XXS'), ('XS'), ('S'), ('M'), ('L'), ('XL'), ('XXL'), ('3XL');

DROP TABLE IF EXISTS `parish_score`;
CREATE TABLE `parish_score` (
  `parish`       INT NOT NULL,
  `edition_year` YEAR(4) NOT NULL,
  `score`        VARCHAR(8) NOT NULL DEFAULT '0',

  PRIMARY KEY (`parish`, `edition_year`),
  FOREIGN KEY (`edition_year`) REFERENCES `edition` (`year`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`parish`)       REFERENCES `parish` (`id`)    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

DROP TABLE IF EXISTS `participant`;
CREATE TABLE `participant` (
  `person_id`           INT NOT NULL,
  `edition_year`        YEAR(4) NOT NULL,
  `guardian`            INT DEFAULT NULL,
  `medical_certificate` VARCHAR(2048) DEFAULT NULL,
  `parish`              INT NOT NULL,
  `shirt_size`          VARCHAR(8) NOT NULL,

  PRIMARY KEY (`edition_year`, `person_id`),
  FOREIGN KEY (`person_id`)    REFERENCES `person` (`id`)    ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`guardian`)     REFERENCES `person` (`id`)    ON DELETE SET NULL ON UPDATE CASCADE,
  FOREIGN KEY (`parish`)       REFERENCES `parish` (`id`)    ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`edition_year`) REFERENCES `edition` (`year`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`shirt_size`)   REFERENCES `shirt_size` (`size`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;


DROP TABLE IF EXISTS `user_participation`;
CREATE TABLE `user_participation` (
  `id`               INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
  `user_id`          INT NOT NULL,
  `edition_year`     YEAR(4) NOT NULL,
  `shirt_size`       VARCHAR(8) DEFAULT NULL,

  UNIQUE KEY `user_participation_user_edition` (`user_id`, `edition_year`),
  FOREIGN KEY (`user_id`)                         REFERENCES `user` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`edition_year`)                    REFERENCES `edition` (`year`) ON UPDATE CASCADE,
  FOREIGN KEY (`shirt_size`)                      REFERENCES `shirt_size` (`size`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

DROP TABLE IF EXISTS `api_token`;
CREATE TABLE `api_token` (
  `id`   INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
  `name` VARCHAR(256) NOT NULL,
  `key`  VARCHAR(128) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

DROP TABLE IF EXISTS `api_usage`;
CREATE TABLE `api_usage` (
  `token_id`   INT NOT NULL,
  `ip_address` VARCHAR(15) NOT NULL,
  `last_usage` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `hits`       INT NOT NULL DEFAULT 0,

  PRIMARY KEY (`token_id`, `ip_address`),
  FOREIGN KEY (`token_id`) REFERENCES `api_token`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

CREATE TABLE IF NOT EXISTS `web_app_user` (
  `email`          VARCHAR(128) NOT NULL PRIMARY KEY,
  `password`       VARCHAR(255) NOT NULL,
  `email_verified` BOOLEAN NOT NULL DEFAULT FALSE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

CREATE TABLE IF NOT EXISTS `web_app_verification_token` (
  `token_hash` BINARY(32) NOT NULL PRIMARY KEY,
  `email`      VARCHAR(128) NOT NULL,
  `token_id`   INT NOT NULL,
  `purpose`    ENUM('register', 'recover') NOT NULL,
  `issued_at`  TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `used_at`    TIMESTAMP(6) NULL,
  `revoked_at` TIMESTAMP(6) NULL,

  KEY `verification_email` (`email`, `issued_at`),
  KEY `verification_app` (`token_id`),
  FOREIGN KEY (`email`)    REFERENCES `web_app_user` (`email`) ON DELETE CASCADE,
  FOREIGN KEY (`token_id`) REFERENCES `api_token` (`id`)       ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

CREATE TABLE IF NOT EXISTS `web_app_login` (
  `revoked_at`   TIMESTAMP(6) NULL,
  `session_hash` BINARY(32) NOT NULL,
  `logged_at`    TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `email`        VARCHAR(128) NOT NULL,
  `token_id`     INT NOT NULL,
  `ip_address`   VARCHAR(45) NOT NULL,

  PRIMARY KEY (`session_hash`),
  FOREIGN KEY (`token_id`) REFERENCES `api_token` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  KEY `web_app_login_logged_at` (`logged_at`),
  KEY `web_app_login_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

DROP TABLE IF EXISTS `cron`;
CREATE TABLE `cron` (
  `name`           VARCHAR(256) NOT NULL PRIMARY KEY,
  `function_name`  VARCHAR(256) NOT NULL,
  `last_run`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `interval_hours` INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

-- System configuration
CREATE TABLE IF NOT EXISTS `settings` (
  `name`    VARCHAR(64) NOT NULL PRIMARY KEY,
  `enabled` BOOLEAN NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

INSERT INTO `settings` (`name`, `enabled`)
VALUES
  ('participants_enabled', TRUE),
  ('teams_enabled', TRUE),
  ('tournaments_enabled', TRUE),
  ('api_enabled', TRUE),
  ('email_tracking_enabled', FALSE),
  ('cron_enable_http', FALSE),
  ('match_invitations_enabled', FALSE)
ON DUPLICATE KEY UPDATE `name` =
VALUES(`name`);

COMMIT;

/*!40101 SET foreign_key_checks = 1 */;
