<?php
namespace Amichiamoci\Models;

use Amichiamoci\Models\Templates\NamedEntity;

class Tournament extends NamedEntity
{
    public static function Table(): string { return 'tournament_extended'; }
    public TournamentType $Type;
    public Sport $Sport;
    public Edition $Edition;

    /**
     * Associative array of the type id => name
     * @var array
     */
    public array $Teams = [];

    public array $MatchIds = [];


    public function __construct(
        string|int|null $id,
        string|null $name,

        string|null $type_name,
        string|int|null $type_id,

        string|null $sport_name,
        string|int|null $sport_id,

        string|int|null $edition_year,

        array $teams,
        array $match_ids,
        ?string $sport_area = null,
    ) {
        $this->Id = (int)$id;
        $this->Name = $name;
        $this->Type = new TournamentType(id: $type_id, name: $type_name);
        $this->Sport = new Sport(id: $sport_id, name: $sport_name, area: $sport_area);
        $this->Edition = new Edition((int)$edition_year);
        $this->Teams = $teams;
        $this->MatchIds = $match_ids;
    }

    /** Rebuilds team labels from the paired aggregates in a tournament row. */
    private static function ParseIdsAndNames(string|array|null $ids, string|array|null $names): array {
        if (!isset($ids) || !isset($names))
            return [];

        $arr = [];

        if (is_string(value: $ids))
            $ids = explode(separator: ',', string: $ids);

        if (is_string(value: $names))
            $names = explode(separator: ',', string: $names);

        $length = min(count(value: $ids),  count(value: $names));
        for ($i = 0; $i < $length; $i++)
            $arr[(int)$ids[$i]] = trim(string: $names[$i]);

        return $arr;
    }

    /** Hydrates a tournament together with its edition, sport, and enrolled teams. */
    private static function ParseDbRow(array $row): self
    {
        return new self(
            id:           $row["id"],
            name:         $row["name"],

            type_name:    $row["type_name"],
            type_id:      $row["type_id"],

            sport_name:   $row["sport_name"],
            sport_id:     $row["sport_id"],
            sport_area:   $row["sport_area"],

            edition_year: $row["year"],

            teams:        self::ParseIdsAndNames(ids: $row["team_ids"], names: $row["team_names"]),
            match_ids:    array_keys(self::ParseIdsAndNames(ids: $row["match_ids"], names: $row["match_ids"]))
        );
    }

    /** Lists tournaments through the shared expanded tournament view. */
    public static function All(\mysqli $connection, ?callable $filter = null) : array
    {
        if (!$connection)
            return [];

        $result = $connection->query(query: "SELECT * FROM `tournament_extended`");
        if (!$result)
            return [];

        $arr = [];
        while ($row = $result->fetch_assoc())
        {
            $t = self::ParseDbRow(row: $row);
            if (!isset($filter) || $filter($t))
                $arr[] = $t;
        }
        return $arr;
    }

    /** Filters the tournament list to the selected year. */
    public static function FromYear(\mysqli $connection, int $year) : array
    {
        return self::All(connection: $connection, filter: function (self $t) use($year): bool {
            return $t->Edition->Year === $year;
        });
    }

    /** Loads a tournament and its team list by ID. */
    public static function ById(\mysqli $connection, int $id): ?self
    {
        if (!$connection)
            return null;

        $result = $connection->execute_query(
            query: "SELECT *
                FROM `tournament_extended`
                WHERE `id` = ?",
            params: [ $id ],
        );

        if (!$result || $result->num_rows !== 1)
            return null;

        return self::ParseDbRow(row: $result->fetch_assoc());
    }

    /** Records the team’s enrollment in the tournament. */
    public static function AddTeam(\mysqli $connection, int $tournament_id, int $team_id) : bool
    {
        if (!$connection)
            return false;

        try {
            return (bool)$connection->execute_query(
                query: 'REPLACE INTO `tournament_team` (`tournament`, `team`) VALUES (?, ?)',
                params: [ $tournament_id, $team_id ],
            );
        } catch (\Exception) {
            return false;
        }
    }

    /**
     * Does not check if the calendar has already been generated
     * @param \mysqli $connection
     * @param int $tournament_id
     * @param int $team_id
     * @return bool
     */
    public static function RemoveTeam(\mysqli $connection, int $tournament_id, int $team_id) : bool
    {
        if (!$connection)
            return false;

        try {
            return (bool)$connection->execute_query(
                query: 'DELETE
                    FROM `tournament_team`
                    WHERE `tournament` = ? AND `team` = ?',
                params: [ $tournament_id, $team_id ],
            );
        } catch (\Exception) {
            return false;
        }
    }

    /** Creates a tournament and returns its database ID on success. */
    public static function Create(
        \mysqli $connection,
        int $sport_id,
        string $name,
        int $type_id,
        int $edition_year
    ): ?int
    {
        if (!$connection)
            return null;

        $query = "INSERT INTO `tournament` (`edition_year`, `name`, `sport`, `tournament_type`)
            VALUES (?, ?, ?, ?)";
        $result = $connection->execute_query(
            query: $query,
            params: [
                $edition_year,
                $name,
                $sport_id,
                $type_id,
            ],
        );

        if (!$result || $connection->affected_rows !== 1)
            return null;

        return $connection->insert_id;
    }

    /** Deletes the specified tournament. */
    public static function Delete(\mysqli $connection, int $id): bool {
        if (!$connection)
            return false;

        $result = $connection->execute_query(
            query: "DELETE
                FROM `tournament`
                WHERE `id` = ?",
            params: [ $id ],
        );

        return (bool)$result && $connection->affected_rows >= 1;
    }

    /** Invokes the calendar generator for the given tournament. */
    public static function GenerateCalendar(
        \mysqli $connection,
        int $tournament_id,
        bool $two_ways = false,
        ?int $default_field = null,
    ): bool
    {
        if (!$connection)
            return false;

        $result = $connection->execute_query(
            query: 'CALL `CreateSchedule`(?, ?, ?);',
            params: [
                $tournament_id,
                (int)$two_ways,
                $default_field,
            ],
        );

        $connection->next_result();
        return (bool)$result;
    }

}
