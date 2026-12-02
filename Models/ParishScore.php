<?php

namespace Amichiamoci\Models;

class ParishScore
{
    public int $Year;
    public Parish $Parish;
    public ?string $Score = null;

    public function __construct(
        string|int $edition_year,
        string|int $parish_id,
        string $parish,
        ?string $score
    ) {
        $this->Year = (int)$edition_year;
        $this->Parish = new Parish(
            id:   $parish_id,
            name: $parish
        );
        $this->Score = $score;
    }

    /** Records the parish’s scores for the specified edition. */
    public static function Insert(
        \mysqli $connection,
        string|int $edition_year,
        string|int $parish_id,
        ?string $score
    ) : bool {
        if (!$connection)
            return false;

        $edition_year = (int)$edition_year;
        $parish_id = (int)$parish_id;

        if ($edition_year === 0 || $parish_id === 0)
            return false;

        $query = "REPLACE INTO `parish_score` (`parish`, `edition_year`, `score`) VALUES (?, ?, ?)";
        return (bool)$connection->execute_query($query, [$parish_id, $edition_year, $score]);
    }

    /** Loads the parish standings for the specified year. */
    public static function All(
        \mysqli $connection,
        int $year
    ) : array {
        if (!$connection)
            return [];

        $query = "SELECT `id`, `name`, `edition_year`, `points`
            FROM `parish_score_by_edition`
            WHERE `year` = $year
            ORDER BY `name` ASC";

        $result = $connection->query($query);
        if (!$result)
            return [];

        $arr = [];
        while ($row = $result->fetch_assoc())
        {
            $arr[] = new self(
                edition_year: $row['edition_year'],
                parish_id:    $row["id"],
                parish:       $row["name"],
                score:        $row["points"]
            );
        }
        return $arr;
    }
}
