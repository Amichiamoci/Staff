CREATE OR REPLACE VIEW `csi_participant` AS
SELECT
	a.`surname`,
    a.`name`,
    a.`sex`,
    a.`birth_place`,
    a.`birth_date_display` AS "birth_date",
    a.`birth_date`         AS "birth_date_iso",
    IFNULL (a.`phone`, '') AS "phone",
    a.`tax_code`,
    IFNULL (a.`email`, '') AS "email"
FROM `event_participant` i
	INNER JOIN `person_extended` a    ON a.`id` = i.`person_id`
	INNER JOIN `edition` e            ON e.`year` = i.`edition_year`
WHERE e.`year` = YEAR(CURRENT_DATE)
ORDER BY i.`parish`;

CREATE OR REPLACE VIEW `unenrolled` AS
SELECT a.*, e.`year`
FROM `person_extended` a
	CROSS JOIN `edition` e
WHERE NOT EXISTS (
    SELECT *
    FROM `event_participant` i
    WHERE i.`person_id` = a.`id` AND i.`edition_year` = e.`year`)
ORDER BY e.`year` ASC, a.`age` DESC, a.`surname` ASC;

CREATE OR REPLACE VIEW `team_roster` AS
SELECT
    -- Filtering fields
    s.`team`                                                                      AS "team_id",
    -- Fields
    a.`id`,
    i.`edition_year`                                                              AS "year",
    UPPER(a.`tax_code`)                                                           AS "tax_code",
    CONCAT(a.`name`, ' ', a.`surname`)                                            AS "full_name",
    `SexFromTaxCode`(a.`tax_code`)                                                AS "sex",
    -- Problems
    IF (TRIM(a.`document`) <> '', NULL, 'Documento mancante')                      AS "document_problem",
    `ExpiryWarning`(a.`document_expiry`, 1)                                       AS "expiry_problem",
    IF (i.`medical_certificate` IS NOT NULL, NULL, 'Certificato medico mancante') AS "certificate_problem",
    `GuardianIssue` (a.`birth_date`, i.`guardian`)                                AS "guardian_problem"
FROM `event_participant` i
	INNER JOIN `person` a           ON i.`person_id` = a.`id`
	INNER JOIN `edition` e          ON i.`edition_year` = e.`year`
	INNER JOIN `team_participant` s ON s.`person_id` = i.`person_id` AND s.`edition_year` = i.`edition_year`
WHERE e.`year` = YEAR(CURRENT_DATE);


CREATE OR REPLACE VIEW `person_with_current_participation` AS
SELECT
    a.*,

    `ExpiryWarning`(a.`document_expiry`, 62)       AS "expiry_problem",

    -- Parrocchia
    p.`name`                                       AS "parish",
    p.`id`                                         AS "parish_id",

    -- Iscrizione
    IF (i.`person_id` IS NOT NULL,
        CONCAT('Codice iscrizione ', e.`year`, ': ', LPAD(HEX(i.`person_id`), 8, '0')),
        CONCAT('Non iscritto per il ', e.`year`) ) AS "participant_code",
    i.`person_id`                                  AS "participant_person_id",
    IF (i.`medical_certificate` IS NULL OR TRIM(i.`medical_certificate`) = '',
        'Mancante', 'Presente')                    AS "certificate_status",
    i.`medical_certificate`,
    i.`shirt_size`                                 AS "shirt_size",
    e.`year`,

    -- Tutore
    CONCAT(a2.`name`, ' ', a2.`surname`)           AS "guardian_name",
    a2.`email`                                     AS "guardian_email",
    a2.`id`                                        AS "guardian_id"

FROM `person_extended` AS a
	INNER JOIN `document_type` t              ON a.`document_type` = t.`id`
	CROSS JOIN `edition` e                    ON e.`year` = YEAR(CURRENT_DATE)
	LEFT OUTER JOIN `event_participant` i     ON i.`edition_year` = e.`year` AND i.`person_id` = a.`id`
	LEFT OUTER JOIN `parish` p                ON i.`parish` = p.`id`
	LEFT OUTER JOIN `person` a2               ON i.`guardian` = a2.`id`
GROUP BY a.`id`, i.`person_id`, e.`year`
ORDER BY YEAR(a.`birth_date`) ASC, a.`surname` ASC, a.`name` ASC;

CREATE OR REPLACE VIEW `parish_shirt_year` AS
SELECT e.`year`, i.`shirt_size` AS "size", i.`parish`, COUNT(DISTINCT i.`person_id`) AS "number"
FROM `event_participant` i
	INNER JOIN `edition` e ON e.`year` = i.`edition_year`
GROUP BY e.`year`, i.`parish`, i.`shirt_size`
ORDER BY e.`year` DESC, COUNT(DISTINCT i.`person_id`) DESC;

CREATE OR REPLACE VIEW `participant_age_by_edition` AS
SELECT
	e.`year`,
	a.`age` + CAST(e.`year` AS SIGNED INT) - YEAR(CURRENT_DATE) AS "age",
    COUNT(DISTINCT a.`id`)                                      AS "participants"
FROM `event_participant` i
	INNER JOIN `person_extended` a    ON a.`id` = i.`person_id`
	INNER JOIN `edition` e            ON e.`year` = i.`edition_year`
GROUP BY e.`year`, a.`age` + CAST(e.`year` AS SIGNED INT) - YEAR(CURRENT_DATE)
ORDER BY e.`year` DESC, COUNT(DISTINCT a.`id`) DESC;

CREATE OR REPLACE VIEW `participant_without_guardian` AS
SELECT a.*
FROM `person_with_current_participation` a
WHERE a.`age` < 18 AND a.`participant_person_id` IS NOT NULL and a.`guardian_id` IS NULL;

