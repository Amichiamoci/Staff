CREATE OR REPLACE VIEW `upcoming_match` AS
SELECT
    m.`id`,
    m.`home`,
    m.`away`,
    m.`sport_area`,
    m.`field_latitude`,
    m.`field_longitude`,
    TIMESTAMP(m.`date`, m.`time`)                     AS "starts_at",
    CONCAT_WS(', ', m.`field_name`, m.`field_address`) AS "location"
FROM `match_extended` m
WHERE m.`forfeit_winner_team` IS NULL
    AND TIMESTAMP(m.`date`, m.`time`) > CURRENT_TIMESTAMP;

-- Invited matches stay listed when they move beyond the two days, so their entry follows them.
CREATE OR REPLACE VIEW `match_to_invite` AS
SELECT
    m.*,
    i.`calendar_id`,
    i.`fingerprint`,
    i.`is_test`
FROM `upcoming_match` m
	LEFT OUTER JOIN `match_invitation` i ON i.`match_id` = m.`id`
WHERE i.`match_id` IS NOT NULL
    OR m.`starts_at` <= CURRENT_TIMESTAMP + INTERVAL 2 DAY;

CREATE OR REPLACE VIEW `match_recipient` AS
SELECT DISTINCT
    m.`match_id`,
    LOWER(TRIM(p.`email`)) AS "email"
FROM `person_match` m
	INNER JOIN `person` p ON p.`id` = m.`person_id`
WHERE p.`email` IS NOT NULL;

-- Entries of past matches are left in the calendars.
CREATE OR REPLACE VIEW `obsolete_match_invitation` AS
SELECT
    i.`match_id`,
    i.`calendar_id`,
    i.`is_test`
FROM `match_invitation` i
	LEFT OUTER JOIN `upcoming_match` m ON m.`id` = i.`match_id`
WHERE m.`id` IS NULL
    AND i.`starts_at` > CURRENT_TIMESTAMP;

-- Only what has yet to start counts, and a trial does not count as an invitation to the players.
CREATE OR REPLACE VIEW `invitation_summary` AS
SELECT
    (
        SELECT y.`google_group`
        FROM `edition` y
        WHERE y.`year` = YEAR(CURRENT_DATE)
    ) AS "google_group",
    (
        SELECT COUNT(*)
        FROM `edition_event` e
        WHERE e.`invited_at` IS NOT NULL
            AND e.`starts_at` > CURRENT_TIMESTAMP
    ) AS "invited_events",
    (
        SELECT COUNT(*)
        FROM `pending_event_invitation`
    ) AS "pending_events",
    (
        SELECT COUNT(*)
        FROM `match_invitation` i
        WHERE i.`fingerprint` IS NOT NULL
            AND NOT i.`is_test`
            AND i.`starts_at` > CURRENT_TIMESTAMP
    ) AS "invited_matches",
    (
        SELECT COUNT(*)
        FROM `match_to_invite` m
        WHERE (m.`fingerprint` IS NULL OR m.`is_test`)
            AND EXISTS (
                SELECT *
                FROM `match_recipient` r
                WHERE r.`match_id` = m.`id`
            )
    ) AS "pending_matches";
