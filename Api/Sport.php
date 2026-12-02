<?php

declare(strict_types=1);

namespace Amichiamoci\Api;

use mysqli;

final class Sport
{
    public function __construct(private mysqli $db)
    {
    }

    /** Returns ranked parish scores for the current edition. */
    public function leaderboard(): array
    {
        return $this->rows(
            'SELECT
                 `id`                        AS "parishId",
                 `name`                      AS "parishName",
                 CAST(`score` AS SIGNED) AS "points",
                 `rank`                 AS "rankPosition"
             FROM `parish_standing`
             ORDER BY `rank`, `name`, `id`'
        );
    }

    /** Lists current tournaments with counts of scheduled matches and recorded results. */
    public function tournaments(): array
    {
        return array_map(self::withSport(...), $this->rows(
            'SELECT *
             FROM `api_tournaments`
             ORDER BY `name`, `id`'
        ));
    }

    /** Returns standings for a current tournament, or an empty list if it has no standings. */
    public function standings(int $tournament): array
    {
        return array_map(self::withSport(...), $this->rows(
            'SELECT `teamId`, `teamName`, `parishId`, `sportId`, `sportName`, `sportArea`, `points`, `matchesRemaining`, `matchesPlanned`
             FROM `api_tournament_standings`
             WHERE `tournamentId` = ?
             ORDER BY `points` DESC, `teamName`, `teamId`',
            [$tournament],
        ));
    }

    /** Lists current matches, optionally filtered by tournament and either side's team ID. */
    public function matches(?int $tournament, ?int $team): array
    {
        return $this->matchList(
            '`editionYear` = YEAR(CURRENT_DATE)
                AND (? IS NULL OR `tournamentId` = ?) AND (? IS NULL OR `homeId` = ? OR `awayId` = ?)',
            [$tournament, $tournament, $team, $team, $team],
        );
    }

    /** Lists matches in the live window with sport information. */
    public function liveMatches(): array
    {
        return $this->matchList('EXISTS (
            SELECT 1
            FROM `live_match` l
            WHERE l.`id` = `api_matches`.`id`
        )', [], true);
    }

    /** Lists today's current-edition matches with a home or away team from the parish. */
    public function todayMatches(int $parish): array
    {
        return $this->matchList(
            '`editionYear` = YEAR(CURRENT_DATE) AND `date` = CURRENT_DATE AND (`homeParishId` = ? OR `awayParishId` = ?)',
            [$parish, $parish],
        );
    }

    /** Lists current matches for teams containing an accessible participant. */
    public function myMatches(string $email): array
    {
        return $this->matchList(
            '`editionYear` = YEAR(CURRENT_DATE) AND EXISTS (
                SELECT 1
                FROM `api_team_members` a
                WHERE a.`teamId` IN (`api_matches`.`homeId`, `api_matches`.`awayId`)
                    AND ' . Participants::CanAccess('a.`personId`') . '
            )',
            [$email, $email],
        );
    }

    /** Lists current matches involving either team from the parish. */
    public function parishMatches(int $parish): array
    {
        return $this->matchList(
            '`editionYear` = YEAR(CURRENT_DATE) AND (`homeParishId` = ? OR `awayParishId` = ?)',
            [$parish, $parish],
        );
    }

    private function matchList(string $filter, array $parameters, bool $withSport = false): array
    {
        $rows = $this->rows(
            'SELECT *
             FROM `api_matches`
             WHERE ' . $filter . '
             ORDER BY `date` IS NULL, `date`, `time` IS NULL, `time`, `id`, `scoreId`',
            $parameters,
        );

        $matches = [];
        foreach ($rows as $row) {
            $id = $row['id'];
            $matches[$id] ??= [
                'id' => $id,
                'tournamentId' => $row['tournamentId'],
                'date' => $row['date'],
                'time' => $row['time'],
                'fieldId' => $row['fieldId'],
                'field' => $row['fieldId'] === null ? null : [
                    'id' => $row['fieldId'],
                    'name' => $row['fieldName'],
                    'address' => $row['fieldAddress'],
                    'latitude' => $row['latitude'],
                    'longitude' => $row['longitude'],
                ],
                'forfeitWinnerTeamId' => $row['forfeitWinnerTeamId'],
                'homeTeam' => [
                    'id' => $row['homeId'],
                    'name' => $row['homeName'],
                    'sport' => self::sport($row['homeSportId'], $row['homeSportName'], $row['homeSportArea']),
                ],
                'awayTeam' => [
                    'id' => $row['awayId'],
                    'name' => $row['awayName'],
                    'sport' => self::sport($row['awaySportId'], $row['awaySportName'], $row['awaySportArea']),
                ],
                'scores' => [],
            ];
            if ($withSport) {
                $matches[$id]['sportId'] = $row['sportId'];
                $matches[$id]['sportName'] = $row['sportName'];
            }
            if ($row['scoreId'] !== null) {
                $matches[$id]['scores'][] = ['home' => $row['homeScore'], 'away' => $row['awayScore']];
            }
        }
        return array_values($matches);
    }

    /** Lists each team containing an accessible participant once. */
    public function myTeams(string $email): array
    {
        return $this->teamList(
            'EXISTS (
                SELECT 1
                FROM `api_team_members` a
                WHERE a.`teamId` = t.`teamId` AND ' . Participants::CanAccess('a.`personId`') . '
            )',
            [$email, $email],
        );
    }

    /** Lists teams matching the supplied parish and tournament filters. */
    public function teams(?int $parish, ?int $tournament): array
    {
        return $this->teamList(
            '(? IS NULL OR t.`parishId` = ?) AND (? IS NULL OR EXISTS (
                SELECT 1
                FROM `tournament_team` tt
                WHERE tt.`team` = t.`teamId` AND tt.`tournament` = ?
            ))',
            [$parish, $parish, $tournament, $tournament],
        );
    }

    private function teamList(string $filter, array $parameters): array
    {
        return array_map(self::withSport(...), $this->rows(
            'SELECT `teamId`, `teamName`, `parishId`, `sportId`, `sportName`, `sportArea`
             FROM `api_teams` t
             WHERE t.`editionYear` = YEAR(CURRENT_DATE) AND ' . $filter . '
             ORDER BY t.`teamName`, t.`teamId`',
            $parameters,
        ));
    }

    private static function withSport(array $row): array
    {
        $row['sport'] = self::sport($row['sportId'], $row['sportName'], $row['sportArea']);
        unset($row['sportName'], $row['sportArea']);
        return $row;
    }

    private static function sport(int $id, string $name, string $area): array
    {
        return [
            'id' => $id,
            'name' => $name,
            'area' => $area,
        ];
    }

    private function rows(string $query, array $parameters = []): array
    {
        return $this->db->execute_query($query, $parameters)->fetch_all(MYSQLI_ASSOC);
    }
}
