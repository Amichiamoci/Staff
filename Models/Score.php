<?php

namespace Amichiamoci\Models;

use Amichiamoci\Models\Templates\DbEntity;

class Score implements DbEntity
{
    public int $Id;
    public int $MatchId;
    public string $Home;
    public string $Away;

    public function __toString(): string
    {
        return "$this->Home - $this->Away";
    }

    public function __construct(
        string|int $id,
        string|int $match_id,
        string $home,
        string $away,
    ) {
        $this->Id = (int)$id;
        $this->MatchId = (int)$match_id;
        $this->Home = $home;
        $this->Away = $away;
    }

    /** Expands the aggregated score fields into individual score objects for one match. */
    public static function Decompress(
        string|array|null $id,
        string|array|null $home,
        string|array|null $away,

        string|int $match_id,
    ): array {
        if (!isset($id) || !isset($home) || !isset($away))
        {
            return [];
        }

        if (is_string(value: $id))
        {
            $id = explode(separator: '|', string: $id);
            if (!$id)
            {
                return [];
            }
        }
        if (is_string(value: $home))
        {
            $home = explode(separator: '|', string: $home);
            if (!$home)
            {
                return [];
            }
        }
        if (is_string(value: $away))
        {
            $away = explode(separator: '|', string: $away);
            if (!$away)
            {
                return [];
            }
        }

        if (count(value: $id) !== count(value: $home) || count(value: $id) !== count(value: $away))
        {
            throw new \LengthException(message: 'Numero di punteggi non allineato');
        }

        $arr = [];
        for ($i = 0; $i < count(value: $id); $i++)
        {
            $arr[] = new self(
                id:       trim(string: $id[$i]),
                match_id: $match_id,
                home:     trim(string: $home[$i]),
                away:     trim(string: $away[$i]),
            );
        }
        return $arr;
    }

    /** Finds an individual score by ID. */
    public static function ById(\mysqli $connection, int $id): ?self
    {
        if (!$connection)
            return null;

        $result = $connection->query(query: "SELECT *
            FROM `score`
            WHERE `id` = $id");
        if (!$result || $result->num_rows === 0) {
            return null;
        }

        $row = $result->fetch_assoc();
        if (!$row) {
            return null;
        }

        return new self(
            id:       $row['id'],
            match_id: $row['match'],
            home:     $row['home'],
            away:     $row['guest'],
        );
    }

    /** Removes a score without deleting its match. */
    public static function Delete(\mysqli $connection, int $id): bool
    {
        if (!$connection)
            return false;

        $result = $connection->query(query: "DELETE r
            FROM `score` r
                INNER JOIN `match` p ON p.`id` = r.`match`
            WHERE r.`id` = $id AND p.`forfeit_winner_team` IS NULL");
        return (bool)$result && $connection->affected_rows === 1;
    }

    /** Updates the home and guest values for a score row. */
    public static function Edit(\mysqli $connection, int $id, string $home, string $away): bool
    {
        if (!$connection)
            return false;

        $result = $connection->execute_query(
            query: 'UPDATE `score` r
                    INNER JOIN `match` p ON p.`id` = r.`match`
                SET r.`home` = ?, r.`guest` = ?
                WHERE r.`id` = ? AND p.`forfeit_winner_team` IS NULL',
            params: [
                $home,
                $away,
                $id
            ]
        );

        return (bool)$result && $connection->affected_rows === 1;
    }

    /**
     * Saves the score at a zero-based board position if the row and its previous values still match.
     * Returns the saved row ID, including on a retry, or null when the board conflicts with stored scores.
     */
    public static function SalvaTabellone(
        \mysqli $connection,
        int $match,
        int $position,
        ?int $scoreId,
        ?array $previous,
        array $score,
    ): ?int {
        $connection->begin_transaction();
        $committed = false;
        try {
            $locked = $connection->execute_query(
                'SELECT `forfeit_winner_team`, `tournament`
                FROM `match`
                WHERE `id` = ?
                FOR UPDATE',
                [$match],
            )->fetch_assoc();
            if ($locked === null || $locked['forfeit_winner_team'] !== null) {
                return null;
            }
            if ($position > 0) {
                $sport = $connection->execute_query(
                    'SELECT `sport_area`
                    FROM `tournament_sport`
                    WHERE `id` = ?',
                    [$locked['tournament']],
                )->fetch_column();
                if ($sport !== 'Pallavolo') {
                    return null;
                }
            }

            $rows = $connection->execute_query(
                'SELECT `id`, `home`, `guest`
                FROM `score`
                WHERE `match` = ?
                ORDER BY `id`
                FOR UPDATE',
                [$match],
            );
            if ($position > $rows->num_rows) {
                return null;
            }
            $row = $position < $rows->num_rows && $rows->data_seek($position) ? $rows->fetch_assoc() : null;
            $currentId = $row === null ? null : (int)$row['id'];
            if ($scoreId !== null && $scoreId !== $currentId) {
                return null;
            }
            $current = $row === null ? null : [trim($row['home']), trim($row['guest'])];
            if ($current === $score) {
                return $currentId;
            }
            if ($current !== $previous) {
                return null;
            }
            if ($row === null) {
                $connection->execute_query(
                    'INSERT INTO `score` (`match`, `home`, `guest`) VALUES (?, ?, ?)',
                    [$match, ...$score],
                );
                $currentId = (int)$connection->insert_id;
            } elseif (!self::Edit($connection, $currentId, ...$score)) {
                return null;
            }
            $committed = $connection->commit();
            return $committed ? $currentId : null;
        } finally {
            if (!$committed) {
                $connection->rollback();
            }
        }
    }

    /** Provides the model interface’s currently unsupported unfiltered list as an empty array. */
    public static function All(\mysqli $connection): array
    {
        return [];
    }
}
