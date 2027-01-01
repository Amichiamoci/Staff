CREATE OR REPLACE VIEW `pending_event_invitation` AS
SELECT
    s.`event_id`                           AS "id",
    s.`edition_year`                       AS "edition_year",
    e.`name`                               AS "name",
    s.`starts_at`                          AS "starts_at",
    s.`description`                        AS "description",
    s.`registration_label`                 AS "registration_label",
    CONCAT_WS(', ', p.`name`, p.`address`) AS "location",
    y.`google_group`                       AS "google_group"
FROM `edition_event` s
	INNER JOIN `event` e   ON e.`id` = s.`event_id`
	INNER JOIN `parish` p  ON p.`id` = s.`parish`
	INNER JOIN `edition` y ON y.`year` = s.`edition_year`
WHERE y.`google_group` IS NOT NULL
    AND s.`invited_at` IS NULL
    AND s.`starts_at` > CURRENT_TIMESTAMP
    AND s.`starts_at` <= CURRENT_TIMESTAMP + INTERVAL 2 DAY;

CREATE OR REPLACE VIEW `edition_recipient` AS
SELECT
    i.`edition_year`,
    LOWER(TRIM(a.`email`)) AS "email"
FROM `participant` i
	INNER JOIN `person` a ON a.`id` = i.`person_id`
UNION
SELECT
    i.`edition_year`,
    LOWER(TRIM(g.`email`)) AS "email"
FROM `participant` i
	INNER JOIN `person` g ON g.`id` = i.`guardian`;
