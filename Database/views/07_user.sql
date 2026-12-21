CREATE OR REPLACE VIEW `current_user_profile` AS
SELECT
    a.*,
    p.`name`                                                   AS "parish",
    p.`id`                                                     AS "parish_id",
    p.`address`                                                AS "parish_address",
    p.`website`                                                AS "parish_website",
    u.`id`                                                     AS "user_id",
    u.`person_id`                                              AS "person_id",
    MAX(sp.`shirt_size`)                                       AS "shirt_size",
    IFNULL(GROUP_CONCAT(DISTINCT c.`name` SEPARATOR ', '), '') AS "committee_list",
    MAX(e.`year`)                                              AS "year",
    MAX(e.`year`)                                              AS "edition_year"
FROM `user` u
	INNER JOIN `person_extended` a          ON u.`person_id` = a.`id`
	INNER JOIN `parish` p                   ON u.`parish` = p.`id`
	LEFT OUTER JOIN `edition` e             ON e.`year` = YEAR(CURRENT_DATE)
	LEFT OUTER JOIN `user_participation` sp ON sp.`user_id` = u.`id` AND sp.`edition_year` = e.`year`
	LEFT OUTER JOIN `user_role` r           ON u.`id` = r.`user_id` AND r.`edition_year` = e.`year`
	LEFT OUTER JOIN `committee` c           ON r.`committee` = c.`id`
GROUP BY u.`id`
ORDER BY p.`name`, a.`surname`, a.`name`;

CREATE OR REPLACE VIEW `user_parish` AS
SELECT
    u.`id` AS "user_id",
    p.`id`,
    p.`name`
FROM `parish` p
	INNER JOIN `user` u ON u.`parish` = p.`id`;

CREATE OR REPLACE VIEW `user_tax_code` AS
SELECT a.`tax_code`
FROM `user` u
	INNER JOIN `person` a ON a.`id` = u.`person_id`;
