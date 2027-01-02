<?php

namespace Amichiamoci\Models;

class Edition
{
    public function __construct(
        public int $Year,
        public ?string $Motto = null,
        public ?string $GoogleGroup = null,
    ) {
    }

    /** Finds the edition whose primary key is the requested calendar year. */
    public static function FromYear(\mysqli $connection, int $year): ?self
    {
        $row = $connection->execute_query('SELECT `year`, `motto`, `google_group`
            FROM `edition`
            WHERE `year` = ?', [$year])->fetch_assoc();
        return $row === null ? null : new self((int)$row['year'], $row['motto'], $row['google_group']);
    }

    /** Lists editions in descending year order. */
    public static function All(\mysqli $connection): array
    {
        $rows = $connection->query('SELECT `year`, `motto`, `google_group`
            FROM `edition`
            ORDER BY `year` DESC')->fetch_all(MYSQLI_ASSOC);
        return array_map(static fn(array $row): self => new self((int)$row['year'], $row['motto'], $row['google_group']), $rows);
    }

    /** Looks up the edition for the database server's current year. */
    public static function Current(\mysqli $connection): ?self
    {
        $year = (int)$connection->query('SELECT YEAR(CURRENT_DATE)')->fetch_column();
        return self::FromYear($connection, $year);
    }

    /** Counts the people registered as participants in this edition, leaving out staff registrations. */
    public function ParticipantCount(\mysqli $connection): int
    {
        return (int)$connection->execute_query('SELECT COUNT(*)
            FROM `participant`
            WHERE `edition_year` = ?', [$this->Year])->fetch_column();
    }

    /**
     * Describes the edition to the public in Italian.
     * From 100 participants the message mentions them, rounded down to a multiple of 50 while registrations are open.
     */
    public function StatusMessage(bool $registrationsOpen, int $participants): string
    {
        if ($participants < 100) {
            return $registrationsOpen
                ? 'Le iscrizioni sono aperte!'
                : "Amichiamoci $this->Year è in lavorazione";
        }
        if ($registrationsOpen) {
            $rounded = intdiv($participants, 50) * 50;
            return "Oltre $rounded persone sono già iscritti. Affrettati anche tu!";
        }
        return "$participants persone partecipano ad Amichiamoci $this->Year";
    }

    /** Creates an edition identified by its year, letting the primary key reject duplicate years. */
    public static function New(\mysqli $connection, int $year, string $motto, ?string $googleGroup = null): ?self
    {
        $saved = $connection->execute_query('INSERT INTO `edition` (`year`, `motto`, `google_group`)
            VALUES (?, ?, ?)', [$year, $motto, $googleGroup]);
        return $saved ? new self($year, $motto, $googleGroup) : null;
    }

    /** Updates the motto and Google Group of the edition identified by this object's year. */
    public function Update(\mysqli $connection): ?self
    {
        $saved = $connection->execute_query('UPDATE `edition`
            SET `motto` = ?, `google_group` = ?
            WHERE `year` = ?', [$this->Motto, $this->GoogleGroup, $this->Year]);
        return $saved ? $this : null;
    }

    /**
     * Lists the distinct valid addresses to add to the edition's Google Group.
     * Staff are the active portal users enrolled in the edition.
     * Participants include their guardians, and leave out both the people and the addresses listed as staff.
     * @return array{participants: list<string>, staff: list<string>}
     */
    public static function GroupAddresses(\mysqli $connection, int $year): array
    {
        $staff = $connection->execute_query('SELECT `email`
            FROM `edition_staff`
            WHERE `edition_year` = ?
            ORDER BY `email`', [$year])->fetch_all(MYSQLI_ASSOC);
        $participants = $connection->execute_query('SELECT r.`email`
            FROM `edition_recipient` r
            WHERE r.`edition_year` = ? AND NOT EXISTS (
                SELECT 1
                FROM `edition_staff` s
                WHERE s.`edition_year` = r.`edition_year` AND s.`person_id` = r.`person_id`
            )
            ORDER BY r.`email`', [$year])->fetch_all(MYSQLI_ASSOC);
        $valid = static fn(array $rows): array => array_values(array_unique(array_filter(
            array_column($rows, 'email'),
            static fn(?string $email): bool => filter_var($email, FILTER_VALIDATE_EMAIL) !== false,
        )));
        $staff = $valid($staff);
        return [
            'participants' => array_values(array_diff($valid($participants), $staff)),
            'staff' => $staff,
        ];
    }

    /**
     * Lists the contact details of the active portal users enrolled in the edition, by surname.
     * @return list<array{name: string, surname: string, birthday: string, email: string, phone: ?string}>
     */
    public static function StaffContacts(\mysqli $connection, int $year): array
    {
        return $connection->execute_query('SELECT
                `name`,
                `surname`,
                `birth_date` AS "birthday",
                `email`,
                `phone`
            FROM `edition_staff`
            WHERE `edition_year` = ?
            ORDER BY `surname`, `name`, `email`', [$year])->fetch_all(MYSQLI_ASSOC);
    }

    /** Returns participant counts indexed by age for the requested edition year. */
    public static function EtaPartecipanti(\mysqli $connection, int $year): array
    {
        $rows = $connection->execute_query('SELECT `age`, `participants`
            FROM `participant_age_by_edition`
            WHERE `year` = ?', [$year])->fetch_all(MYSQLI_ASSOC);
        return array_map('intval', array_column($rows, 'participants', 'age'));
    }
}
