CREATE OR REPLACE VIEW `parish_standing` AS
SELECT p.*, r.`score`, (COUNT(DISTINCT r2.`parish`) + 1) AS "rank"
FROM `parish_score` r
	INNER JOIN `edition` e                   ON e.`year` = r.`edition_year`
	INNER JOIN `parish` p                    ON p.`id` = r.`parish`
	LEFT OUTER JOIN `parish_score` r2 ON
        r2.`edition_year` = r.`edition_year` AND
        r2.`parish` <> r.`parish` AND
        CAST(r2.`score` AS UNSIGNED) > CAST(r.`score` AS UNSIGNED)
WHERE e.`year` = YEAR(CURRENT_DATE)
GROUP BY r.`parish`, r.`score`
ORDER BY CAST(r.`score` AS UNSIGNED) DESC;


CREATE OR REPLACE VIEW `participating_parish` AS
SELECT
    p.*,
	COUNT(DISTINCT i.`person_id`)                   AS "event_participant",
    COUNT(DISTINCT s.`id`)                          AS "team",
    COUNT(DISTINCT `user`.`id`)                     AS "staff",
    GROUP_CONCAT(DISTINCT sp.`name` SEPARATOR ', ') AS "sport",
    e.`year`,
    e.`year`                                        AS "edition_year"
FROM `parish` p
	INNER JOIN `event_participant` i     ON i.`parish` = p.`id`
	INNER JOIN `edition` e               ON e.`year` = i.`edition_year`
	LEFT OUTER JOIN `team` s             ON s.`parish` = p.`id` AND s.`edition_year` = e.`year`
	LEFT OUTER JOIN `sport` sp           ON s.`sport` = sp.`id`
	LEFT OUTER JOIN `user`               ON `user`.`parish` = p.`id`
GROUP BY e.`year`, p.`id`
ORDER BY e.`year` DESC, COUNT(DISTINCT i.`person_id`) DESC; -- Non rimpiazzare con "iscritti"

CREATE OR REPLACE VIEW `parish_score_by_edition` AS
SELECT
    l.`id`,
    l.`name`,
    l.`edition_year`,
    l.`year`,
    p.`score` AS "points"
FROM `participating_parish` l
	LEFT OUTER JOIN `parish_score` p ON p.`parish` = l.`id` AND p.`edition_year` = l.`edition_year`;
