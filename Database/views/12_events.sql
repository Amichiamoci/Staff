CREATE OR REPLACE VIEW `scheduled_events` AS
SELECT
    s.`event_id`                                                                  AS "id",
    e.`name`                                                                      AS "name",
    s.`edition_year`                                                              AS "edition_year",
    s.`parish`                                                                    AS "parish",
    p.`name`                                                                      AS "place",
    s.`starts_at`                                                                 AS "starts_at",
    (s.`registration_label` IS NOT NULL AND s.`starts_at` > CURRENT_TIMESTAMP(6)) AS "registration",
    s.`registration_label`                                                        AS "registration_label",
    s.`show_food_needs`                                                           AS "show_food_needs",
    s.`description`                                                               AS "description"
FROM `edition_event` s
	INNER JOIN `event` e  ON e.`id` = s.`event_id`
	INNER JOIN `parish` p ON p.`id` = s.`parish`;

CREATE OR REPLACE VIEW `event_registration_list` AS
SELECT
    r.*,
    p.`name`    AS "name",
    p.`surname` AS "surname",
    a.`id`      AS "parish_id",
    a.`name`    AS "parish_name"
FROM `event_registration` r
	INNER JOIN `person` p                 ON p.`id` = r.`person_id`
	LEFT OUTER JOIN `event_participant` t ON t.`person_id` = r.`person_id` AND t.`edition_year` = r.`edition_year`
	LEFT OUTER JOIN `parish` a            ON a.`id` = t.`parish`;
