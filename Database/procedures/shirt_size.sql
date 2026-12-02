DELIMITER //

DROP TRIGGER IF EXISTS `shirt_size_no_insert`//
CREATE TRIGGER `shirt_size_no_insert`
BEFORE INSERT ON `shirt_size`
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Shirt sizes are a fixed catalog';
END//

DELIMITER ;
