CREATE OR REPLACE VIEW `user_directory` AS
SELECT
    p.*,
    u.`email` AS "account_email",
    u.`is_admin`,
    u.`is_blocked`,
    u.`last_login_time`
FROM `users_extended` u
	INNER JOIN `current_user_profile` p ON p.`user_id` = u.`id`;

CREATE OR REPLACE VIEW `user_sessions` AS
SELECT
    u.*,
    s.`id` AS "session_id",
    s.`time_start`,
    s.`time_log`,
    s.`user_flag`,
    s.`device_ip`
FROM `login_session` s
	INNER JOIN `user_directory` u ON u.`user_id` = s.`user_id`;
