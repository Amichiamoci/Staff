--
-- Matches complete
--

CREATE OR REPLACE VIEW `match_extended` AS
SELECT
	p.`id`,

    t.`id`             AS "tournament_id",
    t.`name`           AS "tournament_name",
    t.`sport_name`,
    t.`sport_area`,
    t.`sport_id`,
    t.`year`,
    t.`edition_year`,

    p.`date`,
    p.`time`,
    p.`forfeit_winner_team`,

    s1.`name`          AS "home",
    s1.`id`            AS "home_id",
    s1.`parish`        AS "home_parish_id",

    s2.`name`          AS "away",
    s2.`id`            AS "away_id",
    s2.`parish`        AS "away_parish_id",

    p.`field`          AS "field_id",
    c.`name`           AS "field_name",
    c.`address`        AS "field_address",
    ST_Y(c.`location`) AS "field_latitude",
    ST_X(c.`location`) AS "field_longitude"
FROM `match` p
	INNER JOIN `tournament_sport` t ON t.`id` = p.`tournament`
	INNER JOIN `team` s1            ON p.`home_team` = s1.`id`
	INNER JOIN `team` s2            ON p.`away_team` = s2.`id`
	LEFT OUTER JOIN `field` c       ON p.`field` = c.`id`
;

CREATE OR REPLACE VIEW `match_complete` AS
SELECT
    p.*,

    p1.`name`                                                                       AS "home_parish_name",
    p2.`name`                                                                       AS "away_parish_name",

    GROUP_CONCAT(r.`home` ORDER BY r.`id` SEPARATOR '|')                            AS "home_scores",
    GROUP_CONCAT(r.`guest` ORDER BY r.`id` SEPARATOR '|')                           AS "away_scores",
    GROUP_CONCAT(r.`id` ORDER BY r.`id` SEPARATOR '|')                              AS "score_ids",
    GROUP_CONCAT(CONCAT(r.`home`, ' - ', r.`guest`) ORDER BY r.`id` SEPARATOR ', ') AS "score",
    COUNT(r.`id`)                                                                   AS "score_count"

FROM `match_extended` p
	INNER JOIN `parish` p1    ON p1.`id` = p.`home_parish_id`
	INNER JOIN `parish` p2    ON p2.`id` = p.`away_parish_id`
	LEFT OUTER JOIN `score` r ON r.`match` = p.`id` AND p.`forfeit_winner_team` IS NULL
GROUP BY p.`id`
ORDER BY p.`date` DESC, p.`time` ASC
;

--
-- Matches of this year, this week, yesterday and today
--

CREATE OR REPLACE VIEW `active_tournament_match` AS
SELECT p.*
FROM `match_complete` p
WHERE p.`year` = YEAR(CURRENT_DATE);

CREATE OR REPLACE VIEW `week_match` AS
SELECT p.*
FROM `active_tournament_match` p
WHERE p.`date` IS NULL OR p.`date` BETWEEN DATE_SUB(CURRENT_DATE, INTERVAL 8 DAY) AND CURRENT_DATE;

CREATE OR REPLACE VIEW `recent_match` AS
SELECT p.*
FROM `week_match` p
WHERE p.`date` = CURRENT_DATE OR p.`date` = SUBDATE(CURRENT_DATE, 1)
ORDER BY p.`date` DESC;

CREATE OR REPLACE VIEW `today_match` AS
SELECT p.*
FROM `week_match` p
WHERE p.`date` = CURRENT_DATE;

CREATE OR REPLACE VIEW `live_match` AS
SELECT p.*
FROM `match_complete` p
WHERE p.`forfeit_winner_team` IS NULL
    AND TIMESTAMP(p.`date`, p.`time`) BETWEEN CURRENT_TIMESTAMP - INTERVAL 1 HOUR
        AND CURRENT_TIMESTAMP + INTERVAL 10 MINUTE;

--
-- Matches not yet played
--

CREATE OR REPLACE VIEW `pending_match` AS
SELECT p.*
FROM `active_tournament_match` p
WHERE p.`score_count` = 0 AND p.`forfeit_winner_team` IS NULL;

CREATE OR REPLACE VIEW `today_pending_match` AS
SELECT p.*
FROM `pending_match` p
WHERE p.`date` = CURRENT_DATE;

--
-- Fields of active matches
--

CREATE OR REPLACE VIEW `active_match_field` AS
SELECT
    c.*,
    ST_Y(c.`location`) AS "latitude",
    ST_X(c.`location`) AS "longitude"
FROM `field` c
WHERE EXISTS (
    SELECT *
    FROM `active_tournament_match` p
    WHERE p.`field_id` = c.`id`
);

--
-- User based queries
--

CREATE OR REPLACE VIEW `today_person_match` AS
SELECT
    a.`id`,
	a.`name`,
    a.`surname`,
    a.`email`,

    p.`id`                                     AS "match_id",
    s.`id`                                     AS "team_id",

    -- Squadre
    p.`home`,
    p.`home_id`,
    p.`home_parish_id`,
    p1.`name`                                  AS "home_parish_name",

    p.`away`,
    p.`away_id`,
    p.`away_parish_id`,
    p2.`name`                                  AS "away_parish_name",

    -- Orari partite
    p.`time`,
    p.`date`,

    -- Torneo partite
    p.`sport_id`,
    p.`sport_name`,
    p.`tournament_id`,
    p.`tournament_name`,

    -- Molte informazioni sul luogo delle partite
    p.`field_name`,
    p.`field_address`,
    p.`field_id`,
    p.`field_latitude`,
    p.`field_longitude`,

    -- Se ha il certificato medico
    IF (i.`medical_certificate` IS NULL, 1, 0) AS "needs_certificate"
FROM `person` a
	INNER JOIN `participant` i                      ON i.`person_id` = a.`id` -- Iscrizione
	INNER JOIN `team_participant` si                ON si.`person_id` = i.`person_id` AND si.`edition_year` = i.`edition_year` -- Partecipazione in squadra
	INNER JOIN `team` s                             ON s.`id` = si.`team` -- Squadra dove si partecipa
	INNER JOIN `today_pending_match` p              ON p.`home_id` = s.`id` OR p.`away_id` = s.`id` -- Partita da fare
	INNER JOIN `parish` p1                          ON p1.`id` = p.`home_parish_id`
	INNER JOIN `parish` p2                          ON p2.`id` = p.`away_parish_id`
;

CREATE OR REPLACE VIEW `today_player` AS
SELECT
    p.`id`,
	p.`name`,
    p.`email`,

    -- Squadre
    GROUP_CONCAT(IF (p.`team_id` = p.`home_id`, p.`home`, p.`away`) SEPARATOR '|') AS "team_names",
    GROUP_CONCAT(IF (p.`team_id` = p.`home_id`, p.`away`, p.`home`) SEPARATOR '|') AS "opponent_names",

    -- Orari partite
    GROUP_CONCAT(
        IFNULL(p.`time`, '?') SEPARATOR '|'
    )                                                                              AS "match_times",

    -- Torneo partite
    GROUP_CONCAT(
        CONCAT(p.`tournament_name`, ' - ', p.`sport_name`) SEPARATOR '|'
    )                                                                              AS "tournament_sport_names",

    -- Molte informazioni sul luogo delle partite
    GROUP_CONCAT(
        IFNULL(p.`field_name`, '?') SEPARATOR '|'
    )                                                                              AS "field_names",
    GROUP_CONCAT(
        IFNULL(p.`field_address`, '?') SEPARATOR '|'
    )                                                                              AS "field_addresses",
    GROUP_CONCAT(
        IFNULL(p.`field_latitude`, '?') SEPARATOR '|'
    )                                                                              AS "field_latitudes",
    GROUP_CONCAT(
        IFNULL(p.`field_longitude`, '?') SEPARATOR '|'
    )                                                                              AS "field_longitudes",

    MIN(p.`needs_certificate`)                                                     AS "needs_certificate"
FROM `today_person_match` p
WHERE p.`email` IS NOT NULL
GROUP BY p.`id`;
