<?php

namespace Amichiamoci\Models;

use Amichiamoci\Models\Templates\NamedEntity;

class Team extends NamedEntity
{
    public int $Year;
    public string $MemberNames = "";
    public array $PersonIds = [];

    public Parish $Parish;
    public Sport $Sport;

    public ?string $Coaches = null;

    public static function Table(): string { return 'team'; }

    /** Returns the compact team label used in match schedules. */
    public function normalizedName(): string
    {
        return self::planningName($this->Id, $this->Name);
    }

    /** Formats a team label from the ID and name supplied by a planning query. */
    public static function planningName(int $id, string $name): string
    {
        $label = trim(preg_replace(['/\b(?:calcio|pallavolo|basket|under|over)\b/iu', '/\s+/u'], ['', ' '], $name));
        return $label !== '' ? $label : "Squadra $id";
    }

    public function __construct(
        string|int $id,
        string $name,

        string $parish,
        string|int $parish_id,
        string $sport_name,
        string|int $sport_id,

        ?string $members = null,
        string|array|null $member_ids = [],

        ?string $coaches = null,
        ?string $sport_area = null,
        int $year = 0,
    ) {
        parent::__construct(id: $id, name: $name);

        if (isset($members) && is_string(value: $members))
            $this->MemberNames = $members;

        if (isset($member_ids)) {
            if (is_array(value: $member_ids)) {
                $this->PersonIds = $member_ids;
            } else {
                $this->PersonIds = explode(separator: ',', string: $member_ids);
            }
            $this->PersonIds = array_map(callback: function (string|int $o) : int {
                return (int)$o;
            }, array: $this->PersonIds);
        }

        $this->Parish = new Parish(
            id:   $parish_id,
            name: $parish
        );

        $this->Sport = new Sport(
            id:   $sport_id,
            name: $sport_name,
            area: $sport_area,
        );

        $this->Coaches = $coaches;
        $this->Year = $year;
    }


    /** Lists teams with optional year and sport filters. */
    public static function All(
        \mysqli $connection,
        string|int|null $year = null,
        string|int|null $sport_id = null
    ) : array {
        if (!$connection)
            return [];

        $result = $connection->execute_query(
            query: "CALL `ListTeams`(?, ?);",
            params: [ $year, $sport_id, ],
        );
        if (!$result)
        {
            $connection->next_result();
            return [];
        }

        $arr = [];
        while ($row = $result->fetch_assoc())
        {
            $arr[] = new self(
                id:         $row["team_id"],
                name:       $row["name"],
                year:       (int)$row["year"],

                members:    $row["member_list"],
                member_ids: $row["member_ids"],

                parish:     $row["parish"],
                parish_id:  $row["parish_id"],

                sport_name: $row["sport_name"],
                sport_id:   $row["sport_id"],
                sport_area: $row["sport_area"] ?? null,

                coaches:    array_key_exists(key: 'contacts', array: $row) ? $row['contacts'] : null,
            );
        }
        $result->close();
        $connection->next_result();
        return $arr;
    }

    /** Lists teams belonging to one parish for the given year. */
    public static function FromParish(
        \mysqli $connection,
        int $parish_id,
        ?int $year = null,
        ?int $sport_id = null,
    ): array {
        $arr = self::All(connection: $connection, year: $year, sport_id: $sport_id);
        return array_filter(array: $arr, callback: function (self $team) use ($parish_id): bool {
            return $team->Parish->Id === $parish_id;
        });
    }

    /** Deletes a team by ID and reports whether the operation succeeded. */
    public static function Delete(\mysqli $connection, int $id) : bool
    {
        if (!$connection)
            return false;

        $result = $connection->query(
            query: "DELETE
                FROM `team`
                WHERE `team`.`id` = $id");
        $connection->next_result();
        return (bool)$result && $connection->affected_rows === 1;
    }

    /** Loads the team and its roster metadata. */
    public static function ById(\mysqli $connection, int $id) : ?self
    {
        if (!$connection || $id === 0)
        {
            return null;
        }

        $result = $connection->query(query: "CALL `GetTeam`($id);");
        if (!$result || $result->num_rows === 0)
        {
            $connection->next_result();
            return null;
        }

        $squadra = null;
        if ($row = $result->fetch_assoc())
        {
            $squadra = new self(
                id:         $row["id"],
                name:       $row["name"],
                year:       (int)$row["year"],

                members:    $row["members"],
                member_ids: $row["member_person_ids"],

                parish:     $row["parish"],
                parish_id:  $row["parish_id"],

                sport_name: $row["sport"],
                sport_id:   $row["sport_id"],
                sport_area: $row["sport_area"] ?? null,

                coaches:    array_key_exists(key: 'contacts', array: $row) ? $row['contacts'] : null,
            );
        }
        $connection->next_result();
        return $squadra;
    }

    /** Saves the team and its members, passing an existing ID when updating a team. */
    public static function Create(
        \mysqli $connection,
        string $name,
        int $parish_id,
        int $sport_id,
        string $members,
        int $edition_year,
        ?string $coaches = null,
        ?int $team_id = null,
    ): bool {
        $connection->begin_transaction();
        try {
            $result = $team_id === null
                ? $connection->execute_query('CALL `CreateTeam`(?, ?, ?, ?, ?, ?)', [$name, $parish_id, $sport_id, $members, $edition_year, $coaches])
                : $connection->execute_query('CALL `UpdateTeam`(?, ?, ?, ?, ?, ?)', [$team_id, $name, $parish_id, $sport_id, $members, $coaches]);
            $row = $result->fetch_assoc();
            $result->close();
            $connection->next_result();
            if ($row === null || (int)$row['id'] === 0) {
                $connection->rollback();
                return false;
            }
            $connection->commit();
            return true;
        } catch (\Throwable $error) {
            $connection->rollback();
            if ($error instanceof \mysqli_sql_exception && in_array($error->getCode(), [1062, 1452], true)) {
                return false;
            }
            throw $error;
        }
    }

    /**
     * returns a dictionary of the type
     * MemberId => MemberName
     * @return
     */
    public function FullMembers(): array {
        $a = [];
        $names = explode(separator: ',', string: $this->MemberNames);
        for ($i = 0; $i < count(value: $this->PersonIds); $i++)
        {
            $a[$this->PersonIds[$i]] = trim(string: $names[$i]);
        }
        return $a;
    }
}
