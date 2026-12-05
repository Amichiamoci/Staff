DELIMITER //

DROP PROCEDURE IF EXISTS `ParishIssues` //
CREATE PROCEDURE `ParishIssues` (IN parrocchia_id INT, IN `year` YEAR)
BEGIN
    SELECT
        a.`id`,
        i.`edition_year`                                           AS "year",
        UPPER(a.`tax_code`)                                        AS "tax_code",
        CONCAT(a.`name`, ' ', a.`surname`)                         AS "full_name",
        `SexFromTaxCode`(a.`tax_code`)                             AS "sex",

        IF (TRIM(a.`document`) <> '', NULL, 'Mancante')             AS "document",
        IF(a.`document_expiry` < DATE(CONCAT(i.`edition_year`, '-09-01')),
            'Documento scaduto!', NULL)                            AS "document_expiry",

        IF (i.`medical_certificate` IS NOT NULL, NULL, 'Mancante') AS "certificate",
        `GuardianIssue` (a.`birth_date`, i.`guardian`)             AS "guardian",

        `AgeIssue` (a.`birth_date`)                                AS "age",

        `EmailIssue` (a.`email`)                                   AS "email",
        -- `EmailVerified` (a.`email`)                             AS "email_verify",
        `PhoneIssue` (a.`phone`)                                   AS "phone"
    FROM `event_participant` i
	    INNER JOIN `person` a     ON i.`person_id` = a.`id`
	    INNER JOIN `edition` e    ON i.`edition_year` = e.`year`
    WHERE i.`parish` = parrocchia_id AND e.`year` = `year`
    HAVING
        -- We show the row only if there are important errors
        `document` IS NOT NULL OR
        `document_expiry` IS NOT NULL OR
        `certificate` IS NOT NULL OR
        `guardian` IS NOT NULL OR
        `age` IS NOT NULL OR
        email IS NOT NULL
    ;
END ; //

DELIMITER ;
