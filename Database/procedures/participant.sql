DELIMITER //

DROP PROCEDURE IF EXISTS `ListParticipants`//
CREATE PROCEDURE `ListParticipants` (IN requested_year YEAR, IN requested_parish INT)
BEGIN
    -- A NULL year means the current year. A NULL parish includes every parish.
    SELECT
        a.`id`,
        a.`surname`,
        a.`name`,
        a.`birth_place`,
        a.`birth_date_display`                                          AS "birth_date",
        a.`phone`,
        a.`email`,
        a.`tax_code`,
        a.`document`,
        a.`document_type`,
        a.`document_type_name`,
        a.`document_expiry`,
        a.`age`,
        a.`sex`,
        p.`name`                                                        AS "parish",
        p.`id`                                                          AS "parish_id",
        e.`year`,
        e.`year`                                                        AS "edition_year",
        CONCAT(i.`edition_year`, '-', LPAD(HEX(i.`person_id`), 8, '0')) AS "participant_code",
        NULL                                                            AS "enroll",
        i.`person_id`                                                   AS "participant_person_id",
        i.`medical_certificate`,
        i.`shirt_size`                                                  AS "shirt_size",
        CONCAT (a2.`surname`, ' ', a2.`name`)                           AS "guardian",
        i.`guardian`                                                    AS "guardian_id"
    FROM `event_participant` i
	    INNER JOIN `edition` e            ON e.`year` = i.`edition_year`
	    INNER JOIN `person_extended` a    ON a.`id` = i.`person_id`
	    INNER JOIN `parish` p             ON p.`id` = i.`parish`
	    LEFT OUTER JOIN `person` a2       ON a2.`id` = i.`guardian`
    WHERE e.`year` = COALESCE(requested_year, YEAR(CURRENT_DATE))
      AND (requested_parish IS NULL OR p.`id` = requested_parish)
    ORDER BY `parish` DESC, YEAR(a.`birth_date`) ASC, a.`surname` ASC, a.`name` ASC;
END; //

DROP PROCEDURE IF EXISTS `GetParticipant` //
CREATE PROCEDURE `GetParticipant` (IN requested_year YEAR, IN requested_person INT)
BEGIN
    SELECT
        a.`id`,
        a.`surname`,
        a.`name`,
        a.`birth_date_display`                                          AS "birth_date",
        a.`age`,
        a.`phone`,
        a.`email`,
        a.`tax_code`,
        a.`sex`,
        a.`document`,
        t.`label`,
        p.`name`                                                        AS "parish",
        p.`id`                                                          AS "parish_id",
        e.`year`,
        e.`year`                                                        AS "edition_year",
        CONCAT(i.`edition_year`, '-', LPAD(HEX(i.`person_id`), 8, '0')) AS "participant_code",
        NULL                                                            AS "enroll",
        i.`person_id`                                                   AS "participant_person_id",
        i.`medical_certificate`,
        i.`shirt_size`                                                  AS "shirt_size",
        CONCAT (a2.`surname`, ' ', a2.`name`)                           AS "guardian",
        i.`guardian`                                                    AS "guardian_id"
    FROM `person_extended` AS a
	    INNER JOIN `document_type` t              ON a.`document_type` = t.`id`
	    INNER JOIN `event_participant` i          ON a.`id` = i.`person_id`
	    INNER JOIN `edition` e                    ON i.`edition_year` = e.`year`
	    INNER JOIN `parish` p                     ON i.`parish` = p.`id`
	    LEFT OUTER JOIN `person` a2               ON i.`guardian` = a2.`id`
    WHERE i.`edition_year` = requested_year AND i.`person_id` = requested_person;
END; //

DROP PROCEDURE IF EXISTS `CountShirts` //
CREATE PROCEDURE `CountShirts` (IN `year` YEAR)
BEGIN
    SET @query = NULL;
    SELECT
        GROUP_CONCAT(
            DISTINCT
            CONCAT(
                'SUM(IF(p.`shirt_size` = "',
                m.`size`,
                '", 1, 0)) AS ',
                CONCAT('"', REPLACE(m.`size`, '"', '""'), '"')
            )
            SEPARATOR ", "
        )
    INTO @query
    FROM `shirt_size` m;

    SET @query = CONCAT('SELECT p.`name` AS "parish", ', @query,
        '
        FROM (
            SELECT
                i.`shirt_size`,
                i.`edition_year`,
                `parish`.`name`
            FROM `parish`
	            INNER JOIN `event_participant` i ON `parish`.`id` = i.`parish`
            UNION ALL
            SELECT
                pse.`shirt_size`                         AS "shirt_size",
                pse.`edition_year`,
                CONCAT("Staffisti ", YEAR(CURRENT_DATE)) AS "name"
            FROM `user_participation` pse) p
	        INNER JOIN `edition` e                   ON p.`edition_year` = e.`year`
        WHERE e.`year` = ', `year`, '
        GROUP BY `parish`');

    PREPARE stmt FROM @query;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;
END ; //


DROP PROCEDURE IF EXISTS `ListShirts` //
CREATE PROCEDURE `ListShirts` (IN `year` YEAR, IN group_names BOOLEAN)
lista_body:BEGIN
    SET @_anno = YEAR(CURRENT_DATE);

    IF `year` IS NOT NULL THEN
        SET @_anno = `year`;
    END IF;

    IF group_names THEN
        CALL `CountShirts`(@_anno);
        LEAVE lista_body;
    END IF;

    SELECT
        a.`surname`    AS "surname",
        a.`name`       AS "name",
        i.`name`       AS "parish",
        i.`shirt_size` AS "size"
    FROM (
            SELECT
                p.`name`,
                i.`shirt_size`,
                i.`person_id`,
                i.`edition_year`
            FROM `event_participant` i
	            INNER JOIN `parish` p ON i.`parish` = p.`id`
            UNION ALL
            SELECT CONCAT("Staffisti ", YEAR(CURRENT_DATE)) AS "name",
                pse.`shirt_size`          AS "shirt_size",
                u.`person_id`,
                pse.`edition_year`
            FROM `user_participation` pse
	            INNER JOIN `user` u ON u.`id` = pse.`user_id`
            ) i
	    INNER JOIN `person` a     ON i.`person_id` = a.`id`
	    INNER JOIN `edition` e    ON i.`edition_year` = e.`year`
    WHERE e.`year` = @_anno
    ORDER BY `parish`, `size`, `surname`, `name`;
END ; //

DELIMITER ;
