INSERT INTO `login_session` (`id`, `user_id`, `user_flag`, `device_ip`, `time_log`, `time_start`)
SELECT
    s.`id`,
    s.`user_id`,
    s.`user_flag`,
    s.`device_ip`,
    s.`time_log`,
    s.`time_start`
FROM {source}.`sessioni` s
	INNER JOIN `user` u ON u.`id` = s.`user_id`;

INSERT INTO `token` (`value`, `secret`, `generation_date`, `expiration_date`, `usage_date`, `user_id`, `email`, `requesting_ip`, `requesting_browser`)
SELECT
    s.`value`,
    s.`secret`,
    s.`generation_date`,
    s.`expiration_date`,
    s.`usage_date`,
    s.`user_id`,
    s.`email`,
    s.`requesting_ip`,
    s.`requesting_browser`
FROM {source}.`token` s
	INNER JOIN `user` u ON u.`id` = s.`user_id`;

INSERT INTO `user_role` (`id`, `committee`, `user_id`, `edition_year`)
SELECT
    MIN(r.`id`),
    r.`commissione`,
    u.`id`,
    e.`anno`
FROM {source}.`ruoli_staff` r
	INNER JOIN {source}.`staffisti` s     ON s.`id` = r.`staffista`
	INNER JOIN `user` u                   ON u.`id` = s.`id_utente`
	LEFT OUTER JOIN {source}.`edizioni` e ON e.`id` = r.`edizione`
GROUP BY r.`commissione`, u.`id`, e.`anno`;

INSERT INTO `user_participation` (`id`, `shirt_size`, `user_id`, `edition_year`, `is_referente`)
SELECT
    p.`id`,
    p.`maglia`,
    u.`id`,
    e.`anno`,
    p.`is_referente`
FROM {source}.`partecipaz_staff_ediz` p
	INNER JOIN {source}.`staffisti` s     ON s.`id` = p.`staff`
	INNER JOIN `user` u                   ON u.`id` = s.`id_utente`
	INNER JOIN {source}.`edizioni` e      ON e.`id` = p.`edizione`
WHERE p.`id` = (
    SELECT MIN(other.`id`)
    FROM {source}.`partecipaz_staff_ediz` other
    WHERE other.`staff` = p.`staff` AND other.`edizione` = p.`edizione`
);
