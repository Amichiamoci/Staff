CREATE OR REPLACE VIEW `api_guardian_access` AS
SELECT
    i.`person_id`                          AS "personId",
    CAST(LOWER(TRIM(g.`email`)) AS BINARY) AS "email"
FROM `event_participant` i
	INNER JOIN `edition` e    ON e.`year` = i.`edition_year`
	INNER JOIN `person` g     ON g.`id` = i.`guardian`
WHERE e.`year` = YEAR(CURRENT_DATE);

CREATE OR REPLACE VIEW `api_people` AS
SELECT
    a.`id`,
    a.`name`                                   AS "firstName",
    a.`surname`                                AS "lastName",
    a.`birth_date`                             AS "birthDate",
    a.`birth_place`                            AS "birthPlace",
    a.`email`,
    a.`phone`                                  AS "phone",
    a.`tax_code`                               AS "taxCode",
    a.`document_type`                          AS "documentTypeId",
    a.`document_expiry`                        AS "documentExpiry",
    NULLIF(TRIM(a.`document`), '') IS NOT NULL AS "hasDocument"
FROM `person` a;

CREATE OR REPLACE VIEW `api_participants` AS
SELECT

    i.`person_id`                                         AS "personId",
    i.`edition_year`                                      AS "editionYear",
    i.`parish`                                            AS "parishId",
    i.`shirt_size`                                        AS "shirtSize",
    i.`guardian`                                          AS "guardianId",
    NULLIF(TRIM(i.`medical_certificate`), '') IS NOT NULL AS "hasCertificate",
    a.`email`,
    e.`year`
FROM `event_participant` i
	INNER JOIN `edition` e    ON e.`year` = i.`edition_year`
	INNER JOIN `person` a     ON a.`id` = i.`person_id`;

CREATE OR REPLACE VIEW `api_teams` AS
SELECT
    t.`id`           AS "teamId",
    t.`name`         AS "teamName",
    t.`parish`       AS "parishId",
    t.`edition_year` AS "editionYear",
    s.`id`           AS "sportId",
    s.`name`         AS "sportName",
    s.`area`         AS "sportArea"
FROM `team` t
	INNER JOIN `sport` s ON s.`id` = t.`sport`;

CREATE OR REPLACE VIEW `api_tournaments` AS
SELECT
    t.`id`,
    t.`name`        AS "name",
    t.`sport_id`    AS "sportId",
    t.`sport_name`  AS "sportName",
    t.`sport_area`  AS "sportArea",
    t.`type_name`   AS "type",
    t.`team_count`  AS "teamCount",
    t.`match_count` AS "matchCount",
    (
        SELECT COUNT(*)
        FROM `tournament_match_status` m
        WHERE m.`id` = t.`id` AND m.`status` = 'result'
    ) AS "matchesWithResults"
FROM `active_tournament` t;

CREATE OR REPLACE VIEW `api_tournament_standings` AS
SELECT
    t.`id`                                          AS "tournamentId",
    c.`team_id`                                     AS "teamId",
    team.`sportId`,
    team.`sportName`,
    team.`sportArea`,
    c.`team_name`                                   AS "teamName",
    c.`parish_id`                                   AS "parishId",
    CAST(NULLIF(c.`score`, '') AS SIGNED)           AS "points",
    CAST(NULLIF(c.`pending_match`, '') AS SIGNED)   AS "matchesRemaining",
    CAST(NULLIF(c.`planned_matches`, '') AS SIGNED) AS "matchesPlanned"
FROM `tournament_standing` c
	INNER JOIN `active_tournament` t ON t.`id` = c.`tournament_id`
	INNER JOIN `api_teams` team      ON team.`teamId` = c.`team_id`;

CREATE OR REPLACE VIEW `api_matches` AS
SELECT
    m.`id`,
    m.`tournament_id`       AS "tournamentId",
    m.`year`                AS "editionYear",
    m.`date`                AS "date",
    m.`time`                AS "time",
    m.`field_id`            AS "fieldId",
    m.`field_name`          AS "fieldName",
    m.`field_address`       AS "fieldAddress",
    m.`field_latitude`      AS "latitude",
    m.`field_longitude`     AS "longitude",
    h.`sportId`             AS "homeSportId",
    h.`sportName`           AS "homeSportName",
    h.`sportArea`           AS "homeSportArea",
    v.`sportId`             AS "awaySportId",
    v.`sportName`           AS "awaySportName",
    v.`sportArea`           AS "awaySportArea",
    m.`home_id`             AS "homeId",
    m.`home`                AS "homeName",
    m.`away_id`             AS "awayId",
    m.`away`                AS "awayName",
    m.`sport_id`            AS "sportId",
    m.`sport_name`          AS "sportName",
    m.`forfeit_winner_team` AS "forfeitWinnerTeamId",
    p.`id`                  AS "scoreId",
    p.`home`                AS "homeScore",
    p.`guest`               AS "awayScore",
    m.`home_parish_id`      AS "homeParishId",
    m.`away_parish_id`      AS "awayParishId"
FROM `match_extended` m
	INNER JOIN `api_teams` h    ON h.`teamId` = m.`home_id`
	INNER JOIN `api_teams` v    ON v.`teamId` = m.`away_id`
	LEFT OUTER JOIN `score` p   ON p.`match` = m.`id` AND m.`forfeit_winner_team` IS NULL;

CREATE OR REPLACE VIEW `api_team_members` AS
SELECT
    s.`id`    AS "teamId",
    s.`name`  AS "teamName",
    s.`sport` AS "sportId",
    a.`id`    AS "personId",
    a.`email`
FROM `team` s
	INNER JOIN `edition` e                        ON e.`year` = s.`edition_year`
	LEFT OUTER JOIN `team_participant` m          ON m.`team` = s.`id`
	LEFT OUTER JOIN `event_participant` i         ON i.`person_id` = m.`person_id` AND i.`edition_year` = m.`edition_year` AND i.`edition_year` = e.`year`
	LEFT OUTER JOIN `person` a                    ON a.`id` = i.`person_id`
WHERE e.`year` = YEAR(CURRENT_DATE);

CREATE OR REPLACE VIEW `api_login_people` AS
SELECT
    CAST(LOWER(TRIM(a.`email`)) AS BINARY) AS "email",
    MIN(a.`id`)                            AS "person_id"
FROM `person` a
GROUP BY CAST(LOWER(TRIM(a.`email`)) AS BINARY);

CREATE OR REPLACE VIEW `api_logins` AS
SELECT
    l.`logged_at`,
    l.`email`,
    l.`token_id`,
    l.`ip_address`,
    t.`name` AS "token_name",
    a.`person_id`
FROM `web_app_login` l
	LEFT OUTER JOIN `api_token` t        ON t.`id` = l.`token_id`
	LEFT OUTER JOIN `api_login_people` a ON a.`email` = CAST(l.`email` AS BINARY);
