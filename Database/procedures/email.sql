DELIMITER //

DROP PROCEDURE IF EXISTS GetAssociatedMail //
CREATE PROCEDURE GetAssociatedMail(IN u_id INT, OUT email_out VARCHAR(64))
BEGIN
    SET email_out = NULL;

    SELECT u.`email`
    INTO email_out
    FROM `user` AS u
    WHERE u.`id` = u_id;
END; //

DROP PROCEDURE IF EXISTS SelectAssociatedMail //
CREATE PROCEDURE SelectAssociatedMail(IN u_id INT)
BEGIN
    CALL GetAssociatedMail(u_id, @email);
    SELECT @email AS "email";
END; //

DROP PROCEDURE IF EXISTS CreateEmail //
CREATE PROCEDURE CreateEmail(
    IN e_dest VARCHAR(64),
    IN e_subj VARCHAR(128),
    IN e_body TEXT)
BEGIN
    INSERT INTO `email`(`recipient`, `subject`, `body`, `opened`)

  VALUES (e_dest, e_subj, e_body, NULL);
    SELECT LAST_INSERT_ID() AS "id";
END; //

DROP PROCEDURE IF EXISTS OpenedEmail //
CREATE PROCEDURE OpenedEmail(IN id INT)
BEGIN
    UPDATE `email`
    SET `email`.`opened` = CURRENT_TIMESTAMP
    WHERE `email`.`id` = id AND `email`.`opened` IS NULL;
END; //

DROP PROCEDURE IF EXISTS `ViewEmail` //
CREATE PROCEDURE `ViewEmail`(IN id INT)
BEGIN
    SELECT e.*
    FROM `email_extended` e
    WHERE e.`id` = id;
END; //

DELIMITER ;
