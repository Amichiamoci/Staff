DELIMITER //

DROP PROCEDURE IF EXISTS `CreateTeam` //
CREATE PROCEDURE `CreateTeam`(
    IN _nome VARCHAR(128),
    IN _parrocchia INT,
    IN _sport INT,
    IN _membri VARCHAR(2048),
    IN _edizione YEAR,
    IN _referenti VARCHAR(2048))
BEGIN
    DECLARE element VARCHAR(512);
    DECLARE id INT DEFAULT 0;

    INSERT INTO `team` (`name`, `parish`, `sport`, `edition_year`, `contacts`)

  VALUES
    (_nome, _parrocchia, _sport, _edizione, TRIM(_referenti));

    SET id = LAST_INSERT_ID();

    IF id <> 0 THEN
        SET @arr = _membri;
        WHILE @arr != '' DO
            SET element = SUBSTRING_INDEX(@arr, ',', 1);

            INSERT INTO `team_participant` (`team`, `edition_year`, `person_id`)

          VALUES (id, _edizione, element);

            IF LOCATE(',', @arr) > 0 THEN
                SET @arr = SUBSTRING(@arr, LOCATE(',', @arr) + 1);
            ELSE
                SET @arr = '';
            END IF;
        END WHILE;
    END IF;

    SELECT id;
END; //

DROP PROCEDURE IF EXISTS `UpdateTeam` //
CREATE PROCEDURE `UpdateTeam`(
    IN _id INT,
    IN _nome VARCHAR(128),
    IN _parrocchia INT,
    IN _sport INT,
    IN _membri VARCHAR(2048),
    IN _referenti VARCHAR(2048))
proc_body:BEGIN

    DECLARE element VARCHAR(512) DEFAULT NULL;

    IF NOT EXISTS (
        SELECT 1
        FROM `team`
        WHERE `team`.`id` = _id
    ) THEN
        SELECT 0 AS "id";
        LEAVE proc_body;
    END IF;

    -- Aggiorno info sulla squadra
    UPDATE `team`
    SET `team`.`name` = _nome,
        `team`.`parish` = _parrocchia,
        `team`.`sport` = _sport,
        `team`.`contacts` = TRIM(_referenti)
    WHERE `team`.`id` = _id;

    -- Cancello tutti i membri che non fanno piu' parte
    DELETE
    FROM `team_participant`
    WHERE `team_participant`.`team` = _id;

    -- Creo nuovi membri e reinserisco gli altri
    SET @arr = _membri;
    WHILE NOT @arr = '' DO
        SET element = SUBSTRING_INDEX(@arr, ',', 1);

        INSERT INTO `team_participant` (`team`, `edition_year`, `person_id`)

      SELECT _id, t.`edition_year`, element
        FROM `team` t
        WHERE t.`id` = _id;

        IF LOCATE(',', @arr) > 0 THEN
            SET @arr = SUBSTRING(@arr, LOCATE(',', @arr) + 1);
        ELSE
            SET @arr = '';
        END IF;
    END WHILE;

    SELECT _id AS "id";
END; //

DROP PROCEDURE IF EXISTS `ListTeams` //
CREATE PROCEDURE `ListTeams`(IN `year` YEAR, IN `sport` INT)
BEGIN
    DECLARE query_anno YEAR DEFAULT YEAR(CURRENT_DATE);
    IF `year` IS NOT NULL AND `year` <> 0 THEN
        SET query_anno = `year`;
    ELSE
        SET query_anno = YEAR(CURRENT_DATE);
    END IF;

    SELECT
        s.`id`                                                          AS "team_id",
        s.`name`,
        s.`contacts`,
        s.`edition_year`                                                AS "year",
        `parish`.`name`                                                 AS "parish",
        `parish`.`id`                                                   AS "parish_id",
        sp.`name`                                                       AS "sport_name",
        sp.`area`                                                       AS "sport_area",
        sp.`id`                                                         AS "sport_id",
        GROUP_CONCAT(CONCAT(a.`name`, ' ', a.`surname`) SEPARATOR ', ') AS "member_list",
        GROUP_CONCAT(a.`id` SEPARATOR ', ')                             AS "member_ids",
        COUNT(DISTINCT a.`id`)                                          AS "total_members"
    FROM `team` AS s
	    LEFT OUTER JOIN `team_participant` si          ON si.`team` = s.`id`
	    LEFT OUTER JOIN `event_participant` i          ON si.`person_id` = i.`person_id` AND si.`edition_year` = i.`edition_year`
	    LEFT OUTER JOIN `person` a                     ON i.`person_id` = a.`id`
	    LEFT OUTER JOIN `parish`                       ON s.`parish` = `parish`.`id`
	    LEFT OUTER JOIN `sport` sp                     ON s.`sport` = sp.`id`
	    INNER JOIN `edition` e                         ON e.`year` = s.`edition_year`
    WHERE e.`year` = query_anno AND sp.`id` = IFNULL(`sport`, sp.`id`)
    GROUP BY s.`id`, s.`sport`, `parish`.`name`
    ORDER BY sp.`name`, `parish`.`name`, s.`name`;
END; //

DROP PROCEDURE IF EXISTS `GetTeam` //
CREATE PROCEDURE `GetTeam`(IN id INT)
BEGIN
    SELECT
        s.`id`,
        s.`name`,
        s.`contacts`,
        s.`edition_year`                                               AS "year",
        GROUP_CONCAT(CONCAT(a.`name`, ' ', a.`surname`) SEPARATOR ',') AS "members",
        GROUP_CONCAT(i.`person_id` SEPARATOR ',')                      AS "member_person_ids",
        p.`name`                                                       AS "parish",
        p.`id`                                                         AS "parish_id",
        sp.`name`                                                      AS "sport",
        sp.`area`                                                      AS "sport_area",
        sp.`id`                                                        AS "sport_id"
    FROM `team` AS s
	    INNER JOIN `parish` p                          ON s.`parish` = p.`id`
	    INNER JOIN `sport` sp                          ON s.`sport` = sp.`id`
	    LEFT OUTER JOIN `team_participant` si          ON si.`team` = s.`id`
	    LEFT OUTER JOIN `event_participant` i          ON si.`person_id` = i.`person_id` AND si.`edition_year` = i.`edition_year`
	    LEFT OUTER JOIN `person` a                     ON i.`person_id` = a.`id`
    WHERE s.`id` = id
    GROUP BY s.`id`;
END; //

DELIMITER ;
