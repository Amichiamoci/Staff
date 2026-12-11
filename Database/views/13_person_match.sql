CREATE OR REPLACE VIEW `person_match` AS
SELECT r.`person_id`, m.`id` AS "match_id"
FROM `team_participant` r
	INNER JOIN `match` m ON m.`home_team` = r.`team`
WHERE m.`date` IS NOT NULL AND m.`time` IS NOT NULL
UNION
SELECT r.`person_id`, m.`id` AS "match_id"
FROM `team_participant` r
	INNER JOIN `match` m ON m.`away_team` = r.`team`
WHERE m.`date` IS NOT NULL AND m.`time` IS NOT NULL;

CREATE OR REPLACE VIEW `person_match_fixture` AS
SELECT
	pm.`person_id`,
	m.`id`,
	m.`edition_year`,
	m.`sport_area`,
	m.`sport_name`,
	m.`field_name`,
	f.`location`,
	TIMESTAMP(m.`date`, m.`time`)      AS "start_at",
	CONCAT(m.`home`, ' - ', m.`away`) AS "teams"
FROM `person_match` pm
	INNER JOIN `match_extended` m ON m.`id` = pm.`match_id`
	LEFT OUTER JOIN `field` f     ON f.`id` = m.`field_id`;

CREATE OR REPLACE VIEW `parish_match_pair` AS
SELECT
	r.`parish`,
	r.`edition_year`,
	p.`id`                                          AS "person_id",
	p.`surname`,
	p.`name`,
	CONCAT(p.`surname`, ' ', p.`name`)              AS "person",
	a.`id`                                          AS "first_id",
	b.`id`                                          AS "second_id",
	a.`teams`                                       AS "first_teams",
	b.`teams`                                       AS "second_teams",
	a.`sport_area`                                  AS "first_sport_area",
	b.`sport_area`                                  AS "second_sport_area",
	a.`sport_name`                                  AS "first_sport",
	b.`sport_name`                                  AS "second_sport",
	a.`field_name`                                  AS "first_field",
	b.`field_name`                                  AS "second_field",
	a.`start_at`                                    AS "first_start",
	b.`start_at`                                    AS "second_start",
	ST_Distance_Sphere(a.`location`, b.`location`) AS "meters"
FROM (
	SELECT DISTINCT t.`parish`, tp.`edition_year`, tp.`person_id`
	FROM `team_participant` tp
		INNER JOIN `team` t ON t.`id` = tp.`team`
) r
	INNER JOIN `person` p               ON p.`id` = r.`person_id`
	INNER JOIN `person_match_fixture` a ON a.`person_id` = p.`id` AND a.`edition_year` = r.`edition_year`
	INNER JOIN `person_match_fixture` b ON b.`person_id` = p.`id` AND b.`edition_year` = r.`edition_year`
		AND (b.`start_at`, b.`id`) > (a.`start_at`, a.`id`);
