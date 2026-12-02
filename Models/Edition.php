<?php

namespace Amichiamoci\Models;

class Edition
{
    public function __construct(
        public int $Year,
        public ?string $Motto = null,
    ) {
    }

    /** Finds the edition whose primary key is the requested calendar year. */
    public static function FromYear(\mysqli $connection, int $year): ?self
    {
        $row = $connection->execute_query('SELECT `year`, `motto`
            FROM `edition`
            WHERE `year` = ?', [$year])->fetch_assoc();
        return $row === null ? null : new self((int)$row['year'], $row['motto']);
    }

    /** Lists editions in descending year order. */
    public static function All(\mysqli $connection): array
    {
        $rows = $connection->query('SELECT `year`, `motto`
            FROM `edition`
            ORDER BY `year` DESC')->fetch_all(MYSQLI_ASSOC);
        return array_map(static fn(array $row): self => new self((int)$row['year'], $row['motto']), $rows);
    }

    /** Looks up the edition for the database server's current year. */
    public static function Current(\mysqli $connection): ?self
    {
        $year = (int)$connection->query('SELECT YEAR(CURRENT_DATE)')->fetch_column();
        return self::FromYear($connection, $year);
    }

    /** Creates an edition identified by its year, letting the primary key reject duplicate years. */
    public static function New(\mysqli $connection, int $year, string $motto): ?self
    {
        $saved = $connection->execute_query('INSERT INTO `edition` (`year`, `motto`)
            VALUES (?, ?)', [$year, $motto]);
        return $saved ? new self($year, $motto) : null;
    }

    /** Updates the motto of the edition identified by this object's year. */
    public function Update(\mysqli $connection): ?self
    {
        $saved = $connection->execute_query('UPDATE `edition`
            SET `motto` = ?
            WHERE `year` = ?', [$this->Motto, $this->Year]);
        return $saved ? $this : null;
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
