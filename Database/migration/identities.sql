SELECT
    u.`id`,
    s.`parrocchia`,
    p.`id`                                              AS "person_id",
    LOWER(TRIM(p.`email`))                              AS "email",
    COUNT(*) OVER (PARTITION BY u.`id`)                 AS "staff_links",
    COUNT(*) OVER (PARTITION BY LOWER(TRIM(p.`email`))) AS "email_links"
FROM {source}.`utenti` u
	LEFT OUTER JOIN {source}.`staffisti` s ON s.`id_utente` = u.`id`
	LEFT OUTER JOIN `person` p             ON p.`id` = s.`dati_anagrafici`
ORDER BY u.`id`;
