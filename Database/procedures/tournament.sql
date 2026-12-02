DELIMITER //

DROP PROCEDURE IF EXISTS `CreateSchedule` //
CREATE PROCEDURE `CreateSchedule` (IN `tournament` INT, IN ritorno BOOLEAN, IN default_campo INT)
calendario_body:BEGIN

    DECLARE num_iscritti INT DEFAULT 0;
    DECLARE `planned_matches` INT DEFAULT 0;
    DECLARE partite_create INT DEFAULT 0;
    DECLARE `tournament_type` INT DEFAULT 0;

    SELECT t.`tournament_type`
    INTO `tournament_type`
    FROM `tournament` t
    WHERE t.`id` = `tournament`;

    IF `tournament_type` = 0 OR `tournament_type` IS NULL THEN
        -- Se il torneo non esiste usciamo
        LEAVE calendario_body;
    END IF;

    SELECT COUNT(*)
    INTO num_iscritti
    FROM `tournament_team` pst
    WHERE pst.`tournament` = `tournament`;

    IF num_iscritti = 0 OR num_iscritti IS NULL THEN
        -- Se il torneo non ha partecipanti usciamo
        LEAVE calendario_body;
    END IF;

    SET `planned_matches` = num_iscritti * (num_iscritti - 1) / 2;

    CREATE TEMPORARY TABLE IF NOT EXISTS `_match_pair_1`
    (
        `home` INT NOT NULL,
        `away` INT NOT NULL,
        `decisional` INT NOT NULL,

        PRIMARY KEY (`home`, `away`)
    ) Engine=InnoDB;
    TRUNCATE `_match_pair_1`;

    CREATE TEMPORARY TABLE IF NOT EXISTS `_match_pair_2`
    (
        `home` INT NOT NULL,
        `away` INT NOT NULL,
        `decisional` INT NOT NULL,

        PRIMARY KEY (`home`, `away`)
    ) Engine=InnoDB;
    TRUNCATE `_match_pair_2`;

    -- Genero tutte le possibili coppie tra le squadre possibili e associo a ciascuna un numero casuale
    INSERT INTO `_match_pair_1`
        SELECT
            pst1.`team`         AS "home",
            pst2.`team`         AS "away",
            FLOOR(RAND() * 100) AS "decisional"
        FROM `tournament_team` pst1
	        INNER JOIN `tournament_team` pst2 ON
                pst1.`team` <> pst2.`team` AND pst1.`tournament` = pst2.`tournament`
        WHERE pst1.`tournament` = `tournament`;

    -- Creo una tabella copia con il seguente schema: (c,o,d) -> (o,c,d)
    -- E' necessario usare una seconda tabella perche' in MySQL una query non puo' accedere piu' volte alla stessa TEMPORARY TABLE
    INSERT INTO `_match_pair_2`
        SELECT
            pst1.`team` AS "home",
            pst2.`team` AS "away",
            t.`decisional`
        FROM `tournament_team` pst1
	        INNER JOIN `tournament_team` pst2 ON
                pst1.`team` <> pst2.`team` AND pst1.`tournament` = pst2.`tournament`
	        INNER JOIN `_match_pair_1` t          ON
                t.`home` = pst2.`team` AND t.`away` = pst1.`team`
        WHERE pst1.`tournament` = `tournament`;

    -- Cancello i record che vanno scartati
    DELETE `_match_pair_1`
    FROM `_match_pair_1`
	    INNER JOIN `_match_pair_2` USING (`home`, `away`)
    WHERE `_match_pair_1`.`decisional` < `_match_pair_2`.`decisional`;

    -- Non mi serve piu' la seconda tabella
    TRUNCATE `_match_pair_2`;

    -- Controllo che il numero torni
    SELECT COUNT(*)
    INTO partite_create
    FROM `_match_pair_1`;

    IF partite_create <> `planned_matches` THEN
        LEAVE calendario_body;
    END IF;

    -- Ora che ho le coppie pianifico le partite effettive
    INSERT INTO `match` (`tournament`, `field`, `home_team`, `away_team`)
        SELECT `tournament`, default_campo, c.`home`, c.`away`
        FROM `_match_pair_1` c;

    -- Elimino anche la principale tabella di appoggio
    TRUNCATE `_match_pair_1`;

    IF ritorno THEN
        INSERT INTO `match` (`tournament`, `field`, `home_team`, `away_team`)
            SELECT p.`tournament`, p.`field`, p.`away_team`, p.`home_team`
            FROM `match` p
            WHERE p.`tournament` = `tournament`;
    END IF;
END; //

DELIMITER ;
