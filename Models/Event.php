<?php

namespace Amichiamoci\Models;

use mysqli;
use Throwable;

use Amichiamoci\Models\Templates\NamedEntity;

final class Event extends NamedEntity
{
    public const REGISTRATION_LABELS = ['Segnala partecipazione', 'Iscrivi la tua squadra'];

    /** Supplies the reusable event catalog. */
    protected static function Table(): string
    {
        return 'event';
    }

    /** Lists scheduled event IDs and labels for the current edition’s navigation. */
    public static function Navigation(mysqli $db): array
    {
        return $db->query('SELECT `id`, `name`
            FROM `scheduled_events`
            WHERE `edition_year` = YEAR(CURRENT_DATE)
            ORDER BY `starts_at`, `id`')->fetch_all(MYSQLI_ASSOC);
    }

    /** Returns the current schedule, optionally limited to one event. */
    public static function Schedule(mysqli $db, ?int $id = null): array
    {
        return $db->execute_query('SELECT *
            FROM `scheduled_events`
            WHERE `edition_year` = YEAR(CURRENT_DATE) AND (? IS NULL OR `id` = ?)
            ORDER BY `starts_at`, `id`', [$id, $id])->fetch_all(MYSQLI_ASSOC);
    }

    /** Schedules an existing or new catalog entry atomically, rejecting duplicate proposals. */
    public static function Propose(mysqli $db, string $name, int $parish, string $start, ?string $label, bool $showFoodNeeds): int
    {
        $db->begin_transaction();
        try {
            $db->execute_query('INSERT INTO `event` (`name`) VALUES (?)
                ON DUPLICATE KEY UPDATE `id` = LAST_INSERT_ID(`id`)', [$name]);
            $id = (int)$db->insert_id;
            $db->execute_query('INSERT INTO `edition_event` (`event_id`, `edition_year`, `parish`, `starts_at`, `registration_label`, `show_food_needs`)
                VALUES (?, YEAR(CURRENT_DATE), ?, ?, ?, ?)', [$id, $parish, $start, $label, (int)$showFoodNeeds]);
            $db->commit();
            return $id;
        } catch (Throwable $error) {
            $db->rollback();
            throw $error;
        }
    }

    /** Removes the current proposal only if the database has no registrations for it. */
    public static function Withdraw(mysqli $db, int $id): bool
    {
        $db->execute_query('DELETE FROM `edition_event`
            WHERE `event_id` = ? AND `edition_year` = YEAR(CURRENT_DATE)', [$id]);
        return $db->affected_rows === 1;
    }

    /** Updates the current edition’s schedule, description and registration options. */
    public static function Update(mysqli $db, int $id, int $parish, string $start, string $description, ?string $label, bool $showFoodNeeds): void
    {
        $db->execute_query('UPDATE `edition_event`
            SET `parish` = ?, `starts_at` = ?, `description` = ?, `registration_label` = ?, `show_food_needs` = ?
            WHERE `event_id` = ? AND `edition_year` = YEAR(CURRENT_DATE)',
            [$parish, $start, $description, $label, (int)$showFoodNeeds, $id]);
    }

    /** Lists events starting within two days whose edition has a Google Group that was not invited yet. */
    public static function PendingInvitations(mysqli $db): array
    {
        return $db->query('SELECT *
            FROM `pending_event_invitation`
            ORDER BY `starts_at`, `id`')->fetch_all(MYSQLI_ASSOC);
    }

    /** Records that the edition’s Google Group received the invitation, so the cron does not send it again. */
    public static function MarkInvited(mysqli $db, int $id, int $year): void
    {
        $db->execute_query('UPDATE `edition_event`
            SET `invited_at` = CURRENT_TIMESTAMP
            WHERE `event_id` = ? AND `edition_year` = ?', [$id, $year]);
    }

    /** Deletes one person’s registration for the event in the current edition. */
    public static function DeleteRegistration(mysqli $db, int $id, int $person): bool
    {
        $db->execute_query('DELETE FROM `event_registration`
            WHERE `event_id` = ? AND `edition_year` = YEAR(CURRENT_DATE) AND `person_id` = ?', [$id, $person]);
        return $db->affected_rows === 1;
    }

    /** Lists registrations and edition parish affiliations, including people without a parish. */
    public static function Registrations(mysqli $db, int $id): array
    {
        return $db->execute_query('SELECT *
            FROM `event_registration_list`
            WHERE `event_id` = ? AND `edition_year` = YEAR(CURRENT_DATE)
            ORDER BY `parish_name`, `surname`, `name`, `person_id`', [$id])->fetch_all(MYSQLI_ASSOC);
    }
}
