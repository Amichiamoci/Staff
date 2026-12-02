CREATE OR REPLACE VIEW `user_sessions` AS
SELECT
    s.`id`,
    u.`id` AS "user_id",
    u.`email`,
    s.`time_start`,
    s.`time_log`,
    s.`user_flag`,
    s.`device_ip`
FROM `login_session` s
	INNER JOIN `user` u ON u.`id` = s.`user_id`;
