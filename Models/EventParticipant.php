<?php

namespace Amichiamoci\Models;

class EventParticipant
{
    public Parish $Parish;
    public ShirtSize $ShirtSize;

    public function __construct(
        public int $PersonId,
        public int $Year,
        public string $Name,
        string $parish,
        int $parish_id,
        string|ShirtSize $shirt_size,
        public ?int $GuardianId = null,
        public ?string $Certificate = null,
    ) {
        $this->Parish = new Parish($parish_id, $parish);
        $this->ShirtSize = $shirt_size instanceof ShirtSize ? $shirt_size : ShirtSize::from($shirt_size);
    }

    /** Lists participants in the requested year, defaulting to the current edition. */
    public static function All(\mysqli $connection, ?callable $filter = null, ?int $edition_year = null): array
    {
        $result = $connection->execute_query('CALL `ListParticipants`(?, NULL)', [$edition_year]);
        $participants = array_map(self::FromRow(...), $result->fetch_all(MYSQLI_ASSOC));
        $result->close();
        $connection->next_result();
        return $filter === null ? $participants : array_filter($participants, $filter);
    }

    /** Loads the participant identified by the complete edition-year and person-ID key. */
    public static function ByKey(\mysqli $connection, int $edition_year, int $person_id): ?self
    {
        $result = $connection->execute_query('CALL `GetParticipant`(?, ?)', [$edition_year, $person_id]);
        $row = $result->fetch_assoc();
        $result->close();
        $connection->next_result();
        return $row === null ? null : self::FromRow($row);
    }

    /** Maps the shared participant-query columns to an object with its natural composite key. */
    private static function FromRow(array $row): self
    {
        return new self(
            PersonId:    (int)$row['id'],
            Year:        (int)$row['year'],
            Name:        $row['name'] . ' ' . $row['surname'],
            parish:      $row['parish'],
            parish_id:   (int)$row['parish_id'],
            shirt_size:  $row['shirt_size'],
            GuardianId:  $row['guardian_id'] === null ? null : (int)$row['guardian_id'],
            Certificate: $row['medical_certificate'],
        );
    }

    /** Checks whether the person participates in the requested edition year. */
    public static function Exists(\mysqli $connection, int $person_id, int $edition_year): bool
    {
        return $connection->execute_query('SELECT 1
            FROM `event_participant`
            WHERE `edition_year` = ? AND `person_id` = ?', [$edition_year, $person_id])->fetch_row() !== null;
    }

    /** Creates a participant, with duplicate year/person pairs rejected by the primary key. */
    public static function Create(
        \mysqli $connection,
        int $person_id,
        ?int $guardian_id,
        ?string $medical_certificate,
        int $parish_id,
        ShirtSize $shirt_size,
        int $edition_year,
    ): bool {
        return (bool)$connection->execute_query('INSERT INTO `event_participant`
            (`person_id`, `edition_year`, `guardian`, `medical_certificate`, `parish`, `shirt_size`)
            VALUES (?, ?, ?, ?, ?, ?)', [$person_id, $edition_year, $guardian_id, $medical_certificate, $parish_id, $shirt_size->value]);
    }

    /** Replaces or clears the certificate reference for exactly one year/person pair. */
    public static function UpdateCertificate(\mysqli $connection, int $edition_year, int $person_id, string $medical_certificate): bool
    {
        return (bool)$connection->execute_query('UPDATE `event_participant`
            SET `medical_certificate` = ?
            WHERE `edition_year` = ? AND `person_id` = ?', [trim($medical_certificate) === '' ? null : $medical_certificate, $edition_year, $person_id]);
    }

    /** Updates the participant's shirt size, guardian, and parish without changing its key. */
    public function Update(\mysqli $connection): bool
    {
        return (bool)$connection->execute_query('UPDATE `event_participant`
            SET `shirt_size` = ?, `guardian` = ?, `parish` = ?
            WHERE `edition_year` = ? AND `person_id` = ?', [$this->ShirtSize->value, $this->GuardianId, $this->Parish->Id, $this->Year, $this->PersonId]);
    }

    /** Deletes only the requested edition-year/person pair and its dependent team memberships. */
    public static function Delete(\mysqli $connection, int $edition_year, int $person_id): bool
    {
        $connection->execute_query('DELETE
            FROM `event_participant`
            WHERE `edition_year` = ? AND `person_id` = ?', [$edition_year, $person_id]);
        return $connection->affected_rows === 1;
    }
}
