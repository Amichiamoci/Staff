<?php

namespace Amichiamoci\Models;

use mysqli;

/** Links each match to the Google Calendar entry that invites its players. */
final class MatchInvitation
{
    /** Lists, by start time, future matches that start within two days or already have an entry. */
    public static function Upcoming(mysqli $db): array
    {
        return $db->query('SELECT *
            FROM `match_to_invite`
            ORDER BY `starts_at`, `id`')->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Lists the distinct valid addresses of the players of both teams.
     * @return list<string>
     */
    public static function Recipients(mysqli $db, int $match): array
    {
        $rows = $db->execute_query('SELECT `email`
            FROM `match_recipient`
            WHERE `match_id` = ?
            ORDER BY `email`', [$match])->fetch_all(MYSQLI_ASSOC);
        return array_values(array_filter(
            array_column($rows, 'email'),
            static fn(string $email): bool => filter_var($email, FILTER_VALIDATE_EMAIL) !== false,
        ));
    }

    /** Lists entries still in the future whose match was deleted, unscheduled, forfeited or moved to the past. */
    public static function Obsolete(mysqli $db): array
    {
        return $db->query('SELECT *
            FROM `obsolete_match_invitation`')->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Assigns a new calendar identifier to the match before its entry is created, replacing any previous one.
     * An interrupted run can then find the entry again instead of creating a second one.
     */
    public static function Reserve(mysqli $db, int $match, string $start, bool $test): string
    {
        // Google accepts only the digits and the letters from a to v, which include hexadecimal ones.
        $id = bin2hex(random_bytes(16));
        $db->execute_query('REPLACE INTO `match_invitation` (`match_id`, `calendar_id`, `starts_at`, `is_test`)
            VALUES (?, ?, ?, ?)', [$match, $id, $start, (int)$test]);
        return $id;
    }

    /** Records what the guests were last told, so that only later changes reach them. */
    public static function Record(mysqli $db, int $match, string $start, string $fingerprint): void
    {
        $db->execute_query('UPDATE `match_invitation`
            SET `starts_at` = ?, `fingerprint` = ?
            WHERE `match_id` = ?', [$start, $fingerprint, $match]);
    }

    /** Forgets an entry that no longer exists in the calendar. */
    public static function Forget(mysqli $db, int $match): void
    {
        $db->execute_query('DELETE FROM `match_invitation`
            WHERE `match_id` = ?', [$match]);
    }
}
