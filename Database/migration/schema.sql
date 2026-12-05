-- Historical attributes belong to the imported rows and are optional for future v3 records.
ALTER TABLE `document_type`
    ADD COLUMN `regex` VARCHAR(128);

ALTER TABLE `person`
    ADD COLUMN `document_code` VARCHAR(128),
    ADD COLUMN `self_generated` BOOLEAN;

ALTER TABLE `edition`
    ADD COLUMN `legacy_id` INT UNIQUE,
    ADD COLUMN `image_path` VARCHAR(256),
    ADD COLUMN `logo_author` VARCHAR(256);

ALTER TABLE `event_participant`
    ADD COLUMN `legacy_id` INT UNIQUE;

ALTER TABLE `sport`
    ADD COLUMN `original_area` VARCHAR(16);

ALTER TABLE `user_participation`
    ADD COLUMN `is_referente` BOOLEAN;

ALTER TABLE `tournament`
    ADD COLUMN `successor` INT,
    ADD FOREIGN KEY (`successor`) REFERENCES `tournament` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
