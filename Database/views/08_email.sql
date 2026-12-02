CREATE OR REPLACE VIEW `email_extended` AS
SELECT
    `email`.`id`,
    `email`.`tracking_enabled`,
    `email`.`recipient`                                  AS "recipient",
    IFNULL (`email`.`subject`, '')                       AS "subject",
    DATE_FORMAT(`email`.`sent`, "%d/%m/%Y %H:%i")        AS "sent_at_display",
    IF (
        `email`.`opened` IS NULL,
        "Non ancora",
        DATE_FORMAT(`email`.`opened`, "%d/%m/%Y %H:%i")) AS "opened_at_display",
    IFNULL (`email`.`body`, "")                          AS "body"
FROM `email`
ORDER BY `email`.`id` DESC;

CREATE OR REPLACE VIEW `email_extended_no_body` AS
SELECT
    e.`id`,
    e.`tracking_enabled`,
    e.`recipient`,
    e.`subject`,
    e.`sent_at_display`,
    e.`opened_at_display`
FROM `email_extended` AS e;
