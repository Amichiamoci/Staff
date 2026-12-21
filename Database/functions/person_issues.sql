DELIMITER //

DROP FUNCTION IF EXISTS `AgeIssue` //
CREATE FUNCTION `AgeIssue` (`birth_date` DATE)
RETURNS VARCHAR(128)
DETERMINISTIC
BEGIN
    DECLARE `age` INT DEFAULT 0;

    SET `age` = `Age`(`birth_date`);

    IF `age` < 0 THEN
        RETURN 'Data di nascita avanti nel tempo!';
    END IF;

    IF `age` < 8 THEN
        RETURN CONCAT("Un po' troppo piccolo per partecipare (", `age`, ") anni");
    END IF;

    IF `age` >= 80 THEN
        RETURN CONCAT("Un po' troppo grande per partecipare (", `age`, ") anni");
    END IF;

    RETURN NULL;
END ; //

DROP FUNCTION IF EXISTS `ShirtSizeIssue` //

DROP FUNCTION IF EXISTS `EmailIssue` //
CREATE FUNCTION `EmailIssue`(email VARCHAR(128))
RETURNS VARCHAR(160)
DETERMINISTIC
BEGIN

    IF email IS NULL OR TRIM(email) = '' THEN
        RETURN 'Mancante!';
    END IF;

    SET @email_regex = '[a-z0-9]{1,}[\.\-\_a-z0-9]{0,}[a-z0-9]@[a-z]{1}[\.\-\_a-z0-9]{0,}\.[a-z]{1,10}';

    IF NOT TRIM(LOWER(email)) REGEXP @email_regex THEN
        RETURN CONCAT('Email "', email, '" non valida!');
    END IF;

    RETURN NULL;
END ; //

DROP FUNCTION IF EXISTS `PhoneIssue` //
CREATE FUNCTION `PhoneIssue` (`phone` VARCHAR(16))
RETURNS VARCHAR(128)
DETERMINISTIC
BEGIN
    IF `phone` IS NULL OR TRIM(`phone`) = '' THEN
        -- RETURN 'Mancante!';
        RETURN NULL;
    END IF;

    IF NOT TRIM(`phone`) REGEXP '[\+]{0,1}[0-9]+' THEN
        RETURN CONCAT('Numero "', `phone`, '" non valido!');
    END IF;

    RETURN NULL;
END ; //

DROP FUNCTION IF EXISTS `GuardianIssue` //
CREATE FUNCTION `GuardianIssue` (`birth_date` DATE, `guardian` INT)
RETURNS VARCHAR(128)
NOT DETERMINISTIC
READS SQL DATA
BEGIN
    IF Age(`birth_date`) >= 18 THEN
        RETURN NULL;
    END IF;

    -- Il soggetto e' minorenne

    IF `guardian` IS NULL THEN
        -- Non e' memorizzato nessun tutore
        RETURN 'Mancante';
    END IF;

    -- Esiste un tutore, pero' puo' essere minorenne

    IF NOT EXISTS(
        SELECT *
        FROM `person` a
        WHERE a.`id` = `guardian` AND `Age`(a.`birth_date`) >= 18) THEN

        -- Tutore e' un minore, non va bene!
        RETURN 'Il tutore è minorenne';
    END IF;

    -- Altrimenti ok: tutore maggiorenne
    RETURN NULL;

END ; //

DROP FUNCTION IF EXISTS `EmailVerified` //
CREATE FUNCTION `EmailVerified` (_email VARCHAR(128))
RETURNS VARCHAR(128)
NOT DETERMINISTIC
READS SQL DATA
BEGIN
    IF _email IS NULL THEN
        RETURN NULL;
    END IF;

    IF EXISTS(
        SELECT *
        FROM `email` e
        WHERE e.`recipient` = _email AND e.`tracking_enabled` AND e.`opened` IS NOT NULL) THEN
        -- Esiste una mail almeno aperta dalla persona, esco direttamente
        RETURN NULL;
    END IF;

    IF NOT EXISTS(
        SELECT *
        FROM `email` e
        WHERE e.`recipient` = _email) THEN
        -- Non e' stata inviata nessuna email
        RETURN 'Email non ancora verificata';
    END IF;

    IF NOT EXISTS(
        SELECT *
        FROM `email` e
        WHERE e.`recipient` = _email AND e.`tracking_enabled`) THEN
        -- Esiste una mail non ricevuta, ma ne esistono di inviate
        RETURN 'Sembra non sia MAI stata ricevuta nessuna email';
    END IF;

    RETURN 'Email di verifica ricevuta, ma non aperta';
END ; //

DELIMITER ;
