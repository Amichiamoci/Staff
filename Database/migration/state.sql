CREATE TABLE `v2_migration` (
    `source_database` VARCHAR(64) NOT NULL PRIMARY KEY,
    `initialized`     BOOLEAN NOT NULL DEFAULT FALSE,
    `copied`          BOOLEAN NOT NULL DEFAULT FALSE
) ENGINE=InnoDB;
