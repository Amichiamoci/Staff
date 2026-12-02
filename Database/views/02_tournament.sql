CREATE OR REPLACE VIEW `tournament_sport` AS
SELECT
    t.`id`,
	t.`name`,

    e.`year`                 AS "edition_year",
    e.`year`,

    t.`sport`                AS "sport_id",
    s.`name`                 AS "sport_name",
    s.`area`                 AS "sport_area",

    `tournament_type`.`name` AS "type_name",
    `tournament_type`.`id`   AS "type_id"
FROM `tournament` t
	INNER JOIN `edition` e       ON e.`year` = t.`edition_year`
	INNER JOIN `sport` s         ON s.`id` = t.`sport`
	INNER JOIN `tournament_type` ON `tournament_type`.`id` = t.`tournament_type`;

CREATE OR REPLACE VIEW `tournament_extended` AS
SELECT
    t.*,
    GROUP_CONCAT(DISTINCT s.`name` SEPARATOR ', ')     AS "team_names",
    COUNT(DISTINCT s.`id`)                             AS "team_count",
    GROUP_CONCAT(DISTINCT s.`id` SEPARATOR ', ')       AS "team_ids",

    GROUP_CONCAT(DISTINCT `match`.`id` SEPARATOR ', ') AS "match_ids",
    COUNT(DISTINCT `match`.`id`)                       AS "match_count"
FROM `tournament_sport` t
	LEFT OUTER JOIN `tournament_team` p       ON t.`id` = p.`tournament`
	LEFT OUTER JOIN `team` s                  ON p.`team` = s.`id`
	LEFT OUTER JOIN `match`                   ON `match`.`tournament` = t.`id`
GROUP BY t.`id`;

CREATE OR REPLACE VIEW `active_tournament` AS
SELECT t.*
FROM `tournament_extended` t
WHERE t.`year` = YEAR(CURRENT_DATE);


--
-- Classifica torneo
--

CREATE OR REPLACE VIEW `tournament_standing` AS
SELECT
    s.`name`    AS "team_name",
    s.`id`      AS "team_id",

    s.`sport`   AS "sport_id",
    sp.`name`   AS "sport_name",

    s.`parish`  AS "parish_id",
    p.`name`    AS "parish_name",

    t.`name`    AS "tournament_name",
    t.`id`      AS "tournament_id",

    SPLIT_STR(
        `TournamentScore`(t.`id`, t.`tournament_type`, s.`id`),
        ' ', 1) AS "planned_matches",
    SPLIT_STR(
        `TournamentScore`(t.`id`, t.`tournament_type`, s.`id`),
        ' ', 2) AS "pending_match",
    SPLIT_STR(
        `TournamentScore`(t.`id`, t.`tournament_type`, s.`id`),
        ' ', 3) AS "score"
FROM `team` s

	INNER JOIN `sport` sp                   ON sp.`id` = s.`sport`
	INNER JOIN `parish` p                   ON p.`id` = s.`parish`

	INNER JOIN `tournament_team` pt             ON pt.`team` = s.`id`
	INNER JOIN `tournament` t                   ON t.`id` = pt.`tournament`
ORDER BY CAST(`score` AS SIGNED) DESC;
