INSERT INTO `document_type` (`id`, `label`, `regex`)
SELECT
    `id`,
    `label`,
    `regex`
FROM {source}.`tipi_documento`;

INSERT INTO `person` (`id`, `name`, `surname`, `birth_date`, `birth_place`, `phone`, `email`, `tax_code`, `document_type`, `document_expiry`, `document`, `creation_ts`, `update_ts`, `document_code`, `self_generated`)
SELECT
    `id`,
    `nome`,
    `cognome`,
    `data_nascita`,
    `luogo_nascita`,
    `telefono`,
    `email`,
    `codice_fiscale`,
    `tipo_documento`,
    `scadenza`,
    `documento`,
    `creation_ts`,
    `update_ts`,
    `codice_documento`,
    `self_generated`
FROM {source}.`anagrafiche`;

INSERT INTO `parish` (`id`, `name`, `address`, `website`)
SELECT
    `id`,
    `nome`,
    `indirizzo`,
    `website`
FROM {source}.`parrocchie`;

INSERT INTO `committee` (`id`, `name`)
SELECT
    `id`,
    `nome`
FROM {source}.`commissioni`;

INSERT INTO `edition` (`year`, `motto`, `legacy_id`, `image_path`, `logo_author`)
SELECT
    `anno`,
    `motto`,
    `id`,
    `path_immagine`,
    `autore_logo`
FROM {source}.`edizioni`;

INSERT INTO `sport` (`id`, `name`, `area`, `original_area`)
SELECT
    `id`,
    `nome`,
    CASE UPPER(TRIM(`area`))
        WHEN 'PALLAVOLO' THEN 'Pallavolo'
        WHEN 'CALCIO' THEN 'Calcio'
        WHEN 'BASKET' THEN 'Basket'
        ELSE `area`
    END,
    `area`
FROM {source}.`sport`;

INSERT INTO `tournament_type` (`id`, `name`)
SELECT
    `id`,
    `nome`
FROM {source}.`tipi_torneo`;

INSERT INTO `field` (`id`, `name`, `address`, `location`)
SELECT
    `id`,
    `nome`,
    `indirizzo`,
    `posizione`
FROM {source}.`campi`;

INSERT INTO `email` (`id`, `recipient`, `subject`, `body`, `sent`, `opened`, `tracking_enabled`)
SELECT
    `id`,
    `dest`,
    `subject`,
    `body`,
    `sent`,
    `opened`,
    `ricevuta`
FROM {source}.`email`;

INSERT INTO `api_token` (`id`, `name`, `key`)
SELECT
    `id`,
    `name`,
    `key`
FROM {source}.`api_token`;

INSERT INTO `api_usage` (`token_id`, `ip_address`, `last_usage`, `hits`)
SELECT
    `token_id`,
    `ip_address`,
    `last_usage`,
    `hits`
FROM {source}.`api_usage`;

INSERT INTO `cron` (`name`, `function_name`, `last_run`, `interval_hours`)
SELECT
    `name`,
    `function_name`,
    `last_run`,
    `interval_hours`
FROM {source}.`cron`;

INSERT INTO `team` (`id`, `name`, `parish`, `sport`, `edition_year`, `contacts`)
SELECT
    s.`id`,
    s.`nome`,
    s.`parrocchia`,
    s.`sport`,
    e.`anno`,
    s.`referenti`
FROM {source}.`squadre` s
	INNER JOIN {source}.`edizioni` e ON e.`id` = s.`edizione`;

INSERT INTO `tournament` (`id`, `edition_year`, `name`, `sport`, `tournament_type`)
SELECT
    s.`id`,
    e.`anno`,
    s.`nome`,
    s.`sport`,
    s.`tipo_torneo`
FROM {source}.`tornei` s
	LEFT OUTER JOIN {source}.`edizioni` e ON e.`id` = s.`edizione`;

INSERT INTO `parish_score` (`parish`, `edition_year`, `score`)
SELECT
    s.`parrocchia`,
    e.`anno`,
    s.`punteggio`
FROM {source}.`punteggio_parrocchia` s
	LEFT OUTER JOIN {source}.`edizioni` e ON e.`id` = s.`edizione`;

INSERT INTO `event_participant` (`person_id`, `edition_year`, `guardian`, `medical_certificate`, `parish`, `shirt_size`, `legacy_id`)
SELECT
    s.`dati_anagrafici`,
    e.`anno`,
    s.`tutore`,
    s.`certificato_medico`,
    s.`parrocchia`,
    s.`taglia_maglietta`,
    s.`id`
FROM {source}.`iscritti` s
	LEFT OUTER JOIN {source}.`edizioni` e ON e.`id` = s.`edizione`;

INSERT INTO `team_participant` (`team`, `edition_year`, `person_id`)
SELECT
    s.`squadra`,
    e.`anno`,
    i.`dati_anagrafici`
FROM {source}.`squadre_iscritti` s
	INNER JOIN `team` t                   ON t.`id` = s.`squadra`
	LEFT OUTER JOIN {source}.`iscritti` i ON i.`id` = s.`iscritto`
	LEFT OUTER JOIN {source}.`edizioni` e ON e.`id` = i.`edizione`;

INSERT INTO `match` (`id`, `tournament`, `date`, `time`, `field`, `home_team`, `away_team`, `forfeit_winner_team`)
SELECT
    m.`id`,
    m.`torneo`,
    m.`data`,
    m.`orario`,
    m.`campo`,
    home.`id`,
    away.`id`,
    winner.`id`
FROM {source}.`partite` m
	INNER JOIN `team` home        ON home.`id` = m.`squadra_casa`
	INNER JOIN `team` away        ON away.`id` = m.`squadra_ospite`
	LEFT OUTER JOIN `team` winner ON winner.`id` = m.`a_tavolino`;

INSERT INTO `score` (`id`, `match`, `home`, `guest`)
SELECT
    p.`id`,
    p.`partita`,
    p.`home`,
    p.`guest`
FROM {source}.`punteggi` p
	INNER JOIN `match` m ON m.`id` = p.`partita`;

INSERT INTO `tournament_team` (`tournament`, `team`)
SELECT
    p.`torneo`,
    p.`squadra`
FROM {source}.`partecipaz_squad_torneo` p
	INNER JOIN `team` t ON t.`id` = p.`squadra`;
