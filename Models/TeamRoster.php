<?php

namespace Amichiamoci\Models;

class TeamRoster extends Team
{
    public array $RosterMembers = [];

    /** Loads a team roster with its participants and coaches for the requested team ID. */
    public static function ById(\mysqli $connection, int $id): ?self
    {
        $team = parent::ById(connection: $connection, id: $id);
        if ($team === null)
            return null;

        $query = "SELECT *
            FROM `team_roster`
            WHERE `team_id` = $id
            ORDER BY `full_name` ASC";
        $result = $connection->query(query: $query);
        if (!$result)
            return null;

        $members = [];
        while ($row = $result->fetch_assoc())
        {
            $problems = [];
            foreach (['document_problem', 'expiry_problem', 'certificate_problem', 'guardian_problem'] as $field)
            {
                if (array_key_exists(key: $field, array: $row) && is_string(value: $row[$field]) && trim(string: $row[$field]) !== '')
                {
                    $problems[] = trim(string: $row[$field]);
                }
            }

            $members[] = [
                'Id' => (int)($row['id'] ?? 0),
                'PersonId' => (int)($row['id'] ?? 0),
                'Year' => (int)$row['year'],
                'Name' => (string)($row['full_name'] ?? ''),
                'Sex' => is_string(value: $row['sex'] ?? null) ? $row['sex'] : '?',
                'HasIssues' => count(value: $problems) > 0,
                'Issues' => $problems,
            ];
        }
        $result->close();

        $distinta = new self(
            id:         $team->Id,
            year:       $team->Year,
            name:       $team->Name,
            parish:     $team->Parish->Name,
            parish_id:  $team->Parish->Id,
            sport_name: $team->Sport->Name,
            sport_id:   $team->Sport->Id,
            members:    $team->MemberNames,
            member_ids: $team->PersonIds,
            coaches:    $team->Coaches,
        );
        $distinta->RosterMembers = $members;

        return $distinta;
    }
}
