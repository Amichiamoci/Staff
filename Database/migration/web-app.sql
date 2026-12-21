-- Select the existing portal database before running this file.
-- Back up the database including routines and pause writes during the upgrade.
-- DDL commits implicitly. Restore the backup to roll back the upgrade.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_520_ci;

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

ALTER TABLE `person`
  MODIFY COLUMN `email` VARCHAR(128) DEFAULT NULL;

ALTER TABLE `web_app_login`
  MODIFY COLUMN `email` VARCHAR(128) NOT NULL;

SET @add_revoked_at = IF(
    EXISTS (
        SELECT 1
        FROM `information_schema`.`COLUMNS`
        WHERE `TABLE_SCHEMA` = DATABASE()
            AND `TABLE_NAME` = 'web_app_login'
            AND `COLUMN_NAME` = 'revoked_at'
    ),
    'DO 0',
    'ALTER TABLE `web_app_login` ADD COLUMN `revoked_at` TIMESTAMP(6) NULL FIRST'
);
PREPARE upgrade_login FROM @add_revoked_at;
EXECUTE upgrade_login;
DEALLOCATE PREPARE upgrade_login;

DELIMITER //

DROP PROCEDURE IF EXISTS `CreatePerson` //
CREATE PROCEDURE `CreatePerson` (
    IN `name` VARCHAR(128),
    IN `surname` VARCHAR(256),
    IN `birthday` DATE,
    IN provenienza VARCHAR(256),
    IN `phone` VARCHAR(16),
    IN email VARCHAR(128),
    IN `tax_code` VARCHAR(64),
    IN doc_type INT,
    IN doc_expires DATE,
    IN doc_addr VARCHAR(4096),
    IN abort_if_existing BOOLEAN)
crea_anagrafica_body:BEGIN
    DECLARE id INT DEFAULT 0;
    DECLARE is_existing BOOLEAN DEFAULT FALSE;

    SELECT a.`id`
    INTO id
    FROM `person` AS a
    WHERE LOWER(a.`tax_code`) = TRIM(LOWER(`tax_code`));

    IF id <> 0 AND abort_if_existing = 1 THEN
        SELECT 0 AS "id", is_existing;
        LEAVE crea_anagrafica_body;
    END IF;

    IF id <> 0 THEN
        /* User already exists, we just update info */
        UPDATE `person`
        SET `person`.`name` = CASE
            WHEN `name` IS NOT NULL AND `name` != '' THEN TRIM(`name`)
            ELSE `person`.`name` END,
        `person`.`surname` = CASE
            WHEN `surname` IS NOT NULL AND `surname` != '' THEN TRIM(`surname`)
            ELSE `person`.`surname` END,
        `person`.`birth_date` = CASE
            WHEN `birthday` IS NOT NULL THEN `birthday`
            ELSE `person`.`birth_date` END,
        `person`.`birth_place` = CASE
            WHEN provenienza IS NOT NULL AND provenienza != '' THEN TRIM(provenienza)
            ELSE `person`.`birth_place` END,
        `person`.`phone` = CASE
            WHEN `phone` IS NOT NULL AND `phone` != '' THEN REPLACE(`phone`, ' ', '')
            ELSE `person`.`phone` END,
        `person`.`email` = CASE
            WHEN email IS NOT NULL AND email != '' THEN REPLACE(email, ' ', '')
            ELSE `person`.`email` END,
        `person`.`document_type` = CASE
            WHEN doc_type IS NOT NULL THEN doc_type
            ELSE `person`.`document_type` END,
        `person`.`document_expiry` = CASE
            WHEN doc_expires IS NOT NULL THEN doc_expires
            ELSE `person`.`document_expiry` END,
        `person`.`document` = CASE
            WHEN doc_addr IS NOT NULL AND doc_addr != '' THEN doc_addr
            ELSE `person`.`document` END
        WHERE `person`.`id` = id;
        SET is_existing = TRUE;
    ELSE
        /* Create the record */
        INSERT INTO `person` (
            `name`,
            `surname`,
            `birth_date`,
            `birth_place`,
            `phone`,
            `email`,
            `tax_code`,
            `document_type`,
            `document_expiry`,
            `document`
        )
        VALUES (
            TRIM(`name`),
            TRIM(`surname`),
            `birthday`,
            TRIM(provenienza),
            REPLACE(`phone`, ' ', ''),
            REPLACE(email, ' ', ''),
            REPLACE(UPPER(`tax_code`), ' ', ''),
            doc_type,
            doc_expires,
            doc_addr
        );
        SET id = LAST_INSERT_ID();
    END IF;

    SELECT id, is_existing;

END; //

DELIMITER ;

DELIMITER //

DROP FUNCTION IF EXISTS `EmailIssue` //
CREATE FUNCTION `EmailIssue`(email VARCHAR(128))
RETURNS VARCHAR(160)
DETERMINISTIC
BEGIN

    IF email IS NULL OR TRIM(email) = '' THEN
        RETURN 'Mancante!';
    END IF;

    SET @email_regex = '[a-z0-9]{1,}[\.\-\_a-z0-9]{0,}[a-z0-9]@[a-z]{1}[\.\-\_a-z0-9]{0,}\.[a-z]{1,10}';

    IF NOT TRIM(LOWER(email)) REGEXP @email_regex THEN
        RETURN CONCAT('Email "', email, '" non valida!');
    END IF;

    RETURN NULL;
END ; //

DROP FUNCTION IF EXISTS `EmailVerified` //
CREATE FUNCTION `EmailVerified` (_email VARCHAR(128))
RETURNS VARCHAR(128)
NOT DETERMINISTIC
READS SQL DATA
BEGIN
    IF _email IS NULL THEN
        RETURN NULL;
    END IF;

    IF EXISTS(
        SELECT *
        FROM `email` e
        WHERE e.`recipient` = _email AND e.`tracking_enabled` AND e.`opened` IS NOT NULL) THEN
        -- Esiste una mail almeno aperta dalla persona, esco direttamente
        RETURN NULL;
    END IF;

    IF NOT EXISTS(
        SELECT *
        FROM `email` e
        WHERE e.`recipient` = _email) THEN
        -- Non e' stata inviata nessuna email
        RETURN 'Email non ancora verificata';
    END IF;

    IF NOT EXISTS(
        SELECT *
        FROM `email` e
        WHERE e.`recipient` = _email AND e.`tracking_enabled`) THEN
        -- Esiste una mail non ricevuta, ma ne esistono di inviate
        RETURN 'Sembra non sia MAI stata ricevuta nessuna email';
    END IF;

    RETURN 'Email di verifica ricevuta, ma non aperta';
END ; //

DELIMITER ;

CREATE OR REPLACE VIEW `user_directory` AS
SELECT
    p.*,
    u.`email` AS "account_email",
    u.`is_admin`,
    u.`is_blocked`,
    u.`last_login_time`
FROM `users_extended` u
	INNER JOIN `current_user_profile` p ON p.`user_id` = u.`id`;

CREATE OR REPLACE VIEW `user_sessions` AS
SELECT
    u.*,
    s.`id` AS "session_id",
    s.`time_start`,
    s.`time_log`,
    s.`user_flag`,
    s.`device_ip`
FROM `login_session` s
	INNER JOIN `user_directory` u ON u.`user_id` = s.`user_id`;
