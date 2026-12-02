CREATE OR REPLACE VIEW `person_extended` AS
SELECT
    a.*,
    `SexFromTaxCode` (a.`tax_code`)                                                      AS "sex",
    `Age` (a.`birth_date`)                                                               AS "age",
    DATE_FORMAT(a.`birth_date`, '%d/%m/%Y')                                              AS "birth_date_display",

    IF (DATE_FORMAT(a.`birth_date`, "%d/%m") = DATE_FORMAT(CURRENT_DATE, "%d/%m"), 1, 0) AS "is_birthday",
    t.`label`                                                                            AS "document_type_name"
FROM `person` AS a
	INNER JOIN `document_type` t ON a.`document_type` = t.`id`
GROUP BY a.`id`;

CREATE OR REPLACE VIEW `today_birthday` AS
SELECT DISTINCT
    DATE_FORMAT(a.`birth_date`, "%d/%m") AS "birthday",
    a.`name`,
    a.`surname`,
    a.`age`,
    a.`email`
FROM `person_extended` AS a
WHERE a.`is_birthday` = 1;

CREATE OR REPLACE VIEW `birth_statistics` AS
SELECT
    UPPER(a.`birth_place`) AS "place",
    COUNT(a.`id`)          AS "births"
FROM `person` a
GROUP BY UPPER(a.`birth_place`)
ORDER BY COUNT(a.`id`) DESC;

CREATE OR REPLACE VIEW `email_duplicate` AS
SELECT
	LOWER(TRIM(a.`email`))                                          AS "email",
	COUNT(a.`id`)                                                   AS "total",
    GROUP_CONCAT(a.`id` SEPARATOR ', ')                             AS "person_ids",
    GROUP_CONCAT(CONCAT(a.`name`, ' ', a.`surname`) SEPARATOR ', ') AS "person_names"
FROM `person` a
WHERE a.`email` IS NOT NULL
GROUP BY LOWER(TRIM(a.`email`))
HAVING COUNT(a.`id`) > 1
ORDER BY COUNT(a.`id`) DESC;

CREATE OR REPLACE VIEW `person_without_email` AS
SELECT
    a.`id`,
    CONCAT(a.`name`, ' ', a.`surname`) AS "full_name",
    `SexFromTaxCode` (a.`tax_code`)    AS "sex",
    `Age` (a.`birth_date`)             AS "age"
FROM `person` a
WHERE a.`email` IS NULL OR TRIM(a.`email`) = ''
ORDER BY a.`surname`, a.`name`;

CREATE OR REPLACE VIEW `email_statistics` AS
WITH `unique_email` AS (
    SELECT DISTINCT a.`email`
    FROM `person` a
    WHERE a.`email` IS NOT NULL
), `email_providers` AS (
    SELECT
        `EmailDomain`(e.`email`) AS "provider",
        COUNT(*)                 AS "email"
    FROM `unique_email` e
    GROUP BY `EmailDomain`(e.`email`)
    ORDER BY COUNT(*) DESC
), `total_person_without_email` AS (
	SELECT
        'Nessuna email!'       AS "provider",
        COUNT(DISTINCT a.`id`) AS "email"
    FROM `person_without_email` a
)
    SELECT e.*
    FROM `email_providers` e
UNION ALL
    SELECT a.*
    FROM `total_person_without_email` a;
