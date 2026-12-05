CREATE OR REPLACE VIEW `users_extended` AS
SELECT
    u.`id`,
    u.`email`,
    u.`is_admin`,
    u.`is_blocked`,
    u.`person_id`,
    u.`parish`,
    MAX(s.`time_start`)                  AS "last_login_time",
    MAX(s.`time_log`)                    AS "last_seen_time",
    `PrintOnlineTime`(MAX(s.`time_log`)) AS "last_seen",
    CONCAT(a.`name`, ' ', a.`surname`)  AS "full_name"
FROM `user` AS u
	LEFT OUTER JOIN `login_session` s ON s.`user_id` = u.`id`
	INNER JOIN `person` a             ON a.`id` = u.`person_id`
GROUP BY u.`id`
ORDER BY "last_seen_time" DESC, u.`email` DESC;
