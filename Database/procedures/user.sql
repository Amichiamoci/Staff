DELIMITER //

DROP PROCEDURE IF EXISTS GetUserPasswordFromId //
CREATE PROCEDURE GetUserPasswordFromId(IN user_id INT)
BEGIN
    SELECT `user`.`password`
    FROM `user`
    WHERE `user`.`id` = user_id;
END; //

DROP PROCEDURE IF EXISTS SetUserPassword //
CREATE PROCEDURE SetUserPassword(IN id INT, IN new_hashed_password VARCHAR(256))
BEGIN
    UPDATE `user`
    SET `user`.`password` = new_hashed_password
    WHERE `user`.`id` = id;
END; //

DROP PROCEDURE IF EXISTS DeleteUser //
CREATE PROCEDURE DeleteUser(IN user_id INT)
BEGIN
    DELETE FROM `user`
    WHERE `id` = user_id;
END; //

DROP PROCEDURE IF EXISTS BanUser //
CREATE PROCEDURE BanUser(IN user_id INT)
BEGIN
    UPDATE `user`
    SET `user`.`is_blocked` = 1
    WHERE `user`.`id` = user_id;
END; //

DROP PROCEDURE IF EXISTS RestoreUser //
CREATE PROCEDURE RestoreUser(IN user_id INT)
BEGIN
    UPDATE `user`
    SET `user`.`is_blocked` = 0
    WHERE `user`.`id` = user_id;
END; //

DELIMITER ;
