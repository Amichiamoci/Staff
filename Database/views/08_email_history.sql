CREATE OR REPLACE VIEW `email_history` AS
SELECT
    e.`id`,
    e.`recipient`                             AS "recipient",
    COALESCE(e.`subject`, '')                 AS "subject",
    e.`tracking_enabled`,
    DATE_FORMAT(e.`sent`, '%d/%m/%Y %H:%i')   AS "sent_at_display",
    DATE_FORMAT(e.`opened`, '%d/%m/%Y %H:%i') AS "opened_at_display",
    e.`sent`
FROM `email` e;
