CREATE OR REPLACE VIEW `dashboard_enrollment_counts` AS
SELECT
    e.`year`,
    p.`id`,
    p.`name`,
    COUNT(*) AS "enrolled"
FROM `event_participant` i
	INNER JOIN `edition` e   ON e.`year` = i.`edition_year`
	INNER JOIN `parish` p    ON p.`id` = i.`parish`
GROUP BY e.`year`, p.`id`, p.`name`;

CREATE OR REPLACE VIEW `dashboard_first_enrollment` AS
SELECT
    i.`person_id`,
    MIN(e.`year`) AS "first_year"
FROM `event_participant` i
	INNER JOIN `edition` e ON e.`year` = i.`edition_year`
GROUP BY i.`person_id`;

CREATE OR REPLACE VIEW `dashboard_participation` AS
SELECT
    e.`year`,
    COUNT(DISTINCT i.`person_id`)                                              AS "total",
    COUNT(DISTINCT CASE WHEN f.`first_year` = e.`year` THEN i.`person_id` END) AS "first_time"
FROM `edition` e
	LEFT OUTER JOIN `event_participant` i                   ON i.`edition_year` = e.`year`
	LEFT OUTER JOIN `dashboard_first_enrollment` f          ON f.`person_id` = i.`person_id`
GROUP BY e.`year`;

CREATE OR REPLACE VIEW `dashboard_shirt_counts` AS
SELECT
    i.`edition_year`,
    i.`parish`,
    i.`shirt_size` AS "size",
    COUNT(*)       AS "quantity",
    0              AS "staff"
FROM `event_participant` i
GROUP BY i.`edition_year`, i.`parish`, i.`shirt_size`
UNION ALL
SELECT
    p.`edition_year`,
    s.`parish`,
    p.`shirt_size` AS "size",
    COUNT(*)       AS "quantity",
    1              AS "staff"
FROM `user_participation` p
	INNER JOIN `user` s ON s.`id` = p.`user_id`
GROUP BY p.`edition_year`, s.`parish`, p.`shirt_size`;

CREATE OR REPLACE VIEW `tournament_match_status` AS
SELECT
    t.`id`,
    t.`name`,
    t.`edition_year`,
    s.`area`,
    CASE
        WHEN p.`id` IS NULL THEN 'no_matches'
        WHEN p.`forfeit_winner_team` IS NOT NULL OR EXISTS (
            SELECT 1
            FROM `score` r
            WHERE r.`match` = p.`id`
        ) THEN 'result'
        WHEN p.`date` IS NULL OR p.`time` IS NULL OR p.`field` IS NULL THEN 'incomplete'
        ELSE 'scheduled'
    END AS "status"
FROM `tournament` t
	INNER JOIN `sport` s        ON s.`id` = t.`sport`
	LEFT OUTER JOIN `match` p   ON p.`tournament` = t.`id`;

CREATE OR REPLACE VIEW `dashboard_tournament_readiness` AS
SELECT
    m.`id`,
    m.`name`,
    m.`edition_year`,
    m.`area`,
    SUM(m.`status` = 'incomplete') AS "incomplete",
    SUM(m.`status` = 'scheduled')  AS "scheduled",
    SUM(m.`status` = 'result')     AS "result"
FROM `tournament_match_status` m
GROUP BY m.`id`, m.`name`, m.`edition_year`, m.`area`;
