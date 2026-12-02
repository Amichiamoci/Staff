DELIMITER //

DROP PROCEDURE IF EXISTS `EnrollUser` //
CREATE PROCEDURE `EnrollUser` (
    IN requested_user_id INT,
    IN edizione_id YEAR,
    IN size VARCHAR(8),
    IN `committee` VARCHAR(64))
BEGIN
    DECLARE gia_partecipa INT DEFAULT 0;
    DECLARE element VARCHAR(128);

    SELECT p.`id`
    INTO gia_partecipa
    FROM `user_participation` AS p
    WHERE p.`user_id` = requested_user_id
        AND p.`edition_year` = edizione_id;

    IF gia_partecipa > 0 THEN
        UPDATE `user_participation`
        SET `shirt_size` = size
        WHERE `id` = gia_partecipa;

        DELETE
        FROM `user_role`
        WHERE `user_role`.`user_id` = requested_user_id
            AND `user_role`.`edition_year` = edizione_id;
    ELSE
        INSERT INTO `user_participation` (`user_id`, `edition_year`, `shirt_size`)
        VALUES (requested_user_id, edizione_id, size);
    END IF;

    SET @arr = `committee`;
    WHILE @arr != '' DO
        SET element = SUBSTRING_INDEX(@arr, ',', 1);
        INSERT INTO `user_role` (`committee`, `user_id`, `edition_year`)
        VALUES (element, requested_user_id, edizione_id);

        IF LOCATE(',', @arr) > 0 THEN
            SET @arr = SUBSTRING(@arr, LOCATE(',', @arr) + 1);
        ELSE
            SET @arr = '';
        END IF;
    END WHILE;
END; //

DELIMITER ;
