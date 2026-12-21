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
