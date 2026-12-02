DELIMITER //

DROP FUNCTION IF EXISTS `CompareScore` //
CREATE FUNCTION `CompareScore`(left_score VARCHAR(8), right_score VARCHAR(8))
RETURNS INT
DETERMINISTIC
BEGIN
    DECLARE left_int INT DEFAULT 0;
    DECLARE right_int INT DEFAULT 0;

    SET left_int = CAST(TRIM(left_score) AS SIGNED);
    SET right_int = CAST(TRIM(right_score) AS SIGNED);
    RETURN CASE
        WHEN left_int > right_int THEN 1
        WHEN left_int = right_int THEN 0
        ELSE (-1) END;
END ; //

DROP FUNCTION IF EXISTS `MatchOutcome` //
CREATE FUNCTION `MatchOutcome`(id INT, team INT)
RETURNS INT
NOT DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE risultato INT DEFAULT NULL;
    DECLARE tavolino INT DEFAULT NULL;
    DECLARE area VARCHAR(16);

    IF id IS NULL OR team IS NULL THEN
        RETURN 0;
    END IF;

    SELECT TRIM(UPPER(`sport`.`area`))
    INTO area
    FROM `sport`
	    INNER JOIN `tournament`  ON `tournament`.`sport` = `sport`.`id`
	    INNER JOIN `match`       ON `match`.`tournament` = `tournament`.`id`
    WHERE `match`.`id` = id;

    SELECT p.`forfeit_winner_team`
    INTO tavolino
    FROM `match` p
    WHERE p.`id` = id;

    IF tavolino IS NOT NULL THEN
        -- Ci sono regole diverse per il tavolino a pallavolo e calcio
        IF area = 'PALLAVOLO' OR area = 'CALCIO' THEN
            RETURN CASE
                WHEN tavolino = team THEN 3
                ELSE -1 END;
        END IF;

        RETURN CASE
            WHEN tavolino = team THEN 3
            ELSE 0 END;
    END IF;

    SELECT SUM(`CompareScore`(r.`home`, r.`guest`))
    INTO risultato
    FROM `score` AS r
	    INNER JOIN `match` pa ON pa.`id` = r.`match`
    WHERE pa.`id` = id AND (pa.`home_team` = team OR pa.`away_team` = team);

    IF risultato IS NULL THEN
        RETURN 0; -- La partita non esiste
    END IF;


    IF EXISTS(
        SELECT `match`.*
        FROM `match`
        WHERE `match`.`id` = id AND `match`.`home_team` = team) THEN

        -- Stiamo controllando la squadra di casa

        IF area = 'PALLAVOLO' THEN
            RETURN CASE
                WHEN risultato > 1 THEN 3 -- 2 (o più) a 0
                WHEN risultato = 1 THEN 2 -- 2 a 1
                WHEN risultato = -1 THEN 1 -- 1 a 2
                ELSE 0 END;
        END IF;

        RETURN CASE
            WHEN risultato > 0 THEN 3
            WHEN risultato = 0 THEN 1
            ELSE 0 END;
    END IF;

    -- Stiamo controllando la squadra ospite

    IF area = 'PALLAVOLO' THEN
        RETURN CASE
            WHEN risultato < -1 THEN 3 -- 0 a 2 (o più)
            WHEN risultato = -1 THEN 2 -- 1 a 2
            WHEN risultato = 1 THEN 1 -- 2 a 1
            ELSE 0 END;
    END IF;

    RETURN CASE
        WHEN risultato < 0 THEN 3
        WHEN risultato = 0 THEN 1
        ELSE 0 END;
END ; //

DELIMITER ;
