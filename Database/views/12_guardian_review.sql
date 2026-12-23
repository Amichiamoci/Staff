CREATE OR REPLACE VIEW `guardian_review` AS
SELECT
    p.`edition_year`,
    p.`person_id`,
    p.`guardian`,
    a.`name`,
    a.`surname`,
    a.`email`,
    TIMESTAMPDIFF(YEAR, a.`birth_date`, CURRENT_DATE) AS "age",
    c.`name`                                          AS "parish",
    g.`id`                                            AS "guardian_id",
    CONCAT(g.`name`, ' ', g.`surname`)                AS "guardian_name",
    g.`email`                                         AS "guardian_email"
FROM `participant` p
	INNER JOIN `person` a      ON a.`id` = p.`person_id`
	INNER JOIN `parish` c      ON c.`id` = p.`parish`
	LEFT OUTER JOIN (
		SELECT
			`email`,
			MAX(`id`) AS "guardian_id"
		FROM `person`
		WHERE `email` IS NOT NULL AND `birth_date` <= CURRENT_DATE - INTERVAL 25 YEAR
		GROUP BY `email`
	) family                   ON family.`email` = a.`email`
	LEFT OUTER JOIN (
		SELECT
			`person_id`,
			MAX(`guardian`) AS "guardian_id"
		FROM `participant`
		WHERE `guardian` IS NOT NULL
		GROUP BY `person_id`
	) history                  ON history.`person_id` = p.`person_id`
	LEFT OUTER JOIN `person` g ON g.`id` = COALESCE(
		p.`guardian`,
		IF(a.`birth_date` > CURRENT_DATE - INTERVAL 18 YEAR, COALESCE(family.`guardian_id`, history.`guardian_id`), NULL)
	)
		AND g.`id` <> a.`id`
		AND g.`birth_date` <= CURRENT_DATE - INTERVAL 18 YEAR
WHERE p.`edition_year` = YEAR(CURRENT_DATE);
