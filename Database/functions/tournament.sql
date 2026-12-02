DELIMITER //

DROP FUNCTION IF EXISTS `TournamentScore` //
CREATE FUNCTION `TournamentScore`(`tournament` INT, `tournament_type` INT, `team` INT)
RETURNS VARCHAR (64)
NOT DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE _punteggio INT DEFAULT 0;
    DECLARE _previste INT DEFAULT 0;
    DECLARE _da_giocare INT DEFAULT 0;

    IF `tournament` IS NULL OR `tournament_type` IS NULL THEN
        RETURN NULL;
    END IF;

    IF team IS NULL THEN
        RETURN "0 0 0";
    END IF;

    IF `tournament_type` = 2 THEN
        RETURN `KnockoutScore`(`tournament`, `team`);
    END IF;

    IF `tournament_type` <> 1 THEN
        -- Tipologia non gestita
        RETURN "0 0 0";
    END IF;

    SELECT
        SUM(`MatchOutcome`(p.`id`, `team`)),
        COUNT(DISTINCT p.`id`),
        SUM(IF (p.`forfeit_winner_team` IS NOT NULL OR EXISTS (
            SELECT 1
            FROM `score` r
            WHERE r.`match` = p.`id`
        ), 0, 1))
        INTO _punteggio, _previste, _da_giocare
    FROM `match` AS p
    WHERE p.`tournament` = `tournament` AND (p.`home_team` = `team` OR p.`away_team` = `team`);

    IF _punteggio IS NULL THEN
        SET _punteggio = 0;
    END IF;
    IF _da_giocare IS NULL THEN
        SET _da_giocare = 0;
    END IF;

    RETURN CONCAT(_previste, ' ', _da_giocare, ' ', _punteggio);
END ; //

DROP FUNCTION IF EXISTS `KnockoutScore` //
CREATE FUNCTION `KnockoutScore`(`tournament` INT, team INT)
RETURNS VARCHAR (64)
NOT DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE _previste INT DEFAULT 0;
    DECLARE _da_giocare INT DEFAULT 0;

    DECLARE _squadre_partecipanti INT DEFAULT 0;
    DECLARE _partite_vinte INT DEFAULT 0;
    DECLARE _esito_prima_partita INT DEFAULT 0;

    IF `tournament` IS NULL OR team IS NULL THEN
        RETURN NULL;
    END IF;

    SELECT COUNT(*)
    INTO _squadre_partecipanti
    FROM `tournament_team`
    WHERE `tournament_team`.`tournament` = `tournament`;

    IF MOD(_squadre_partecipanti, 2) <> 0 OR _squadre_partecipanti = 0 THEN
        RETURN NULL;
    END IF;

    SELECT
        SUM(FLOOR(`MatchOutcome`(p.`id`, team) / 2)),
        COUNT(DISTINCT p.`id`),
        SUM(IF (p.`forfeit_winner_team` IS NOT NULL OR EXISTS (
            SELECT 1
            FROM `score` r
            WHERE r.`match` = p.`id`
        ), 0, 1))
        INTO _partite_vinte, _previste, _da_giocare
    FROM `match` AS p
    WHERE p.`tournament` = `tournament` AND (p.`home_team` = team OR p.`away_team` = team);

    IF _da_giocare IS NULL THEN
        SET _da_giocare = 0;
    END IF;

    IF _partite_vinte = _squadre_partecipanti / 2 THEN
        -- Ha battuto tutte le altre squadre
        RETURN CONCAT(_previste, ' ', _da_giocare, ' ', _squadre_partecipanti);
    END IF;

    IF _partite_vinte = 0 THEN
        -- Ha perso tutte le partite
        RETURN CONCAT(_previste, ' ', _da_giocare, ' ', 0);
    END IF;

    --
    -- D'ora in poi funziona solo se ci sono 4 partecipanti
    --

    -- Ha vinto la sua prima partita giocata?
    SELECT FLOOR(`MatchOutcome`(p.`id`, team) / 2)
    INTO _esito_prima_partita
    FROM `match` AS p
    WHERE p.`tournament` = `tournament` AND (p.`home_team` = team OR p.`away_team` = team)
    ORDER BY p.`date` ASC
    LIMIT 1;

    IF _esito_prima_partita = 1 THEN
        RETURN CONCAT(_previste, ' ', _da_giocare, ' ', _squadre_partecipanti - 1);
    END IF;

    RETURN CONCAT(_previste, ' ', _da_giocare, ' ', _squadre_partecipanti - 2);
END ; //


DELIMITER ;
