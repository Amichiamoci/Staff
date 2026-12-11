<?php

namespace Amichiamoci\Models;

use Amichiamoci\Models\Templates\DbEntity;

class MatchGame implements DbEntity
{
    public int $Id;
    public int $TournamentId;
    public ?Field $Field = null;
    public ?string $Date = null;
    public ?string $Time = null;

    public Team $Home;
    public Team $Away;

    /** Finds overlaps and short transfers across a parish member’s teams using minutes keyed by sport area. */
    public static function CollisionsForParish(\mysqli $connection, int $parish, int $year, array $minutes): array
    {
        $durations = json_encode((object)$minutes, JSON_THROW_ON_ERROR);
        return $connection->execute_query(<<<'SQL'
            WITH timed AS (
                SELECT p.*,
                    TIMESTAMPADD(MINUTE, CAST(JSON_EXTRACT(?, CONCAT('$."', p.`first_sport_area`, '"')) AS SIGNED), p.`first_start`)   AS "first_end",
                    TIMESTAMPADD(MINUTE, CAST(JSON_EXTRACT(?, CONCAT('$."', p.`second_sport_area`, '"')) AS SIGNED), p.`second_start`) AS "second_end"
                FROM `parish_match_pair` p
                WHERE p.`parish` = ? AND p.`edition_year` = ?
            )
            SELECT
                `person_id`, `first_id`, `second_id`, `first_teams`, `second_teams`,
                `first_sport`, `second_sport`, `first_field`, `second_field`,
                `first_start`, `first_end`, `second_start`, `second_end`,
                TIMESTAMPDIFF(SECOND, `first_end`, `second_start`) AS "gap_seconds",
                `meters`, `person`
            FROM timed
            WHERE `second_start` < TIMESTAMPADD(MINUTE, 25, `first_end`)
                AND (`second_start` < `first_end` OR `meters` > 2000
                    OR (`second_start` < TIMESTAMPADD(MINUTE, 18, `first_end`) AND `meters` > 1200))
            ORDER BY `surname`, `name`, `person_id`, `first_start`, `second_start`, `first_id`, `second_id`
            SQL, [$durations, $durations, $parish, $year])->fetch_all(MYSQLI_ASSOC);
    }

    /** Loads the team labels, sport and outcomes for each distinct match shown in a collision report. */
    public static function CollisionMatchups(\mysqli $connection, array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        return $connection->execute_query("SELECT
                `id`, `field_id`, `field_name`, `sport_name`, `sport_area`, `home_id`, `home`, `away_id`, `away`,
                MatchOutcome(`id`, `home_id`) AS \"home_points\",
                MatchOutcome(`id`, `away_id`) AS \"away_points\"
            FROM `match_extended`
            WHERE `id` IN ($placeholders)", $ids)->fetch_all(MYSQLI_ASSOC);
    }

    /** Lists edition fixtures in start order, or all dated and timed fixtures for field availability. */
    public static function Planning(\mysqli $connection, ?int $year, ?int $sport): array
    {
        $query = 'SELECT
                      `id`, `date`, `time`, `field_id`, `field_name`, `sport_name`, `sport_area`,
                      `tournament_id`, `tournament_name`, `home_id`, `home`, `away_id`, `away`,
                      MatchOutcome(`id`, `home_id`) AS "home_points",
                      MatchOutcome(`id`, `away_id`) AS "away_points"
                  FROM `match_extended`
                  WHERE ';
        $query .= $year === null ? '`date` IS NOT NULL AND `time` IS NOT NULL' : '`edition_year` = ?';
        $params = $year === null ? [] : [$year];
        if ($sport !== null) {
            $query .= ' AND `sport_id` = ?';
            $params[] = $sport;
        }
        $query .= '
            ORDER BY `date` IS NULL, `date`, `time` IS NULL, `time`, `id`';
        return $connection->execute_query($query, $params)->fetch_all(MYSQLI_ASSOC);
    }

    /** Returns the sport associated with the match. */
    public function getSport(): Sport
    {
        return $this->Home->Sport;
    }

    public array $Scores = [];
    public ?int $ForfeitWinnerTeamId = null;

    public function __construct(
        string|int $id,
        string|int $tournament_id,
        ?string $date,
        ?string $time,

        string|int|null $field_id,
        string|int|null $field_name,
        string|int|null $field_latitude,
        string|int|null $field_longitude,
        string|null $field_address,

        string|int $sport_id,
        string $sport_name,

        int|string $home_team_id,
        string $home_team_name,
        int|string $home_parish_id,
        string $home_parish_name,

        int|string $away_team_id,
        string $away_team_name,
        int|string $away_parish_id,
        string $away_parish_name,

        string|array|null $score_ids = null,
        string|array|null $home_scores = null,
        string|array|null $away_scores = null,
        ?string $sport_area = null,
    ) {
        $this->Id = (int)$id;
        $this->TournamentId = (int)$tournament_id;
        $this->Date = $date;
        $this->Time = $time;

        if (isset($field_id) && isset($field_name))
        {
            $this->Field = new Field(
                id:        $field_id,
                name:      $field_name,
                latitude:  $field_latitude,
                longitude: $field_longitude,
                address:   $field_address,
            );
        }

        $this->Home = new Team(
            id:         $home_team_id,
            name:       $home_team_name,
            parish:     $home_parish_name,
            parish_id:  $home_parish_id,
            sport_name: $sport_name,
            sport_id:   $sport_id,
            sport_area: $sport_area,
        );
        $this->Away = new Team(
            id:         $away_team_id,
            name:       $away_team_name,
            parish:     $away_parish_name,
            parish_id:  $away_parish_id,
            sport_name: $sport_name,
            sport_id:   $sport_id,
            sport_area: $sport_area,
        );

        $this->Scores = Score::Decompress(
            id: $score_ids,
            home: $home_scores,
            away: $away_scores,
            match_id: $this->Id
        );
    }

    /** Reconstructs a match and its related teams, venue, and scores from an expanded row. */
    private static function ParseFromRow(array $row): self
    {
        $match = new self(
            id:               $row['id'],
            tournament_id:    $row['tournament_id'],
            date:             $row['date'],
            time:             $row['time'],

            field_id:         $row['field_id'],
            field_name:       $row['field_name'],
            field_latitude:   $row['field_latitude'],
            field_longitude:  $row['field_longitude'],
            field_address:    $row['field_address'],

            sport_id:         $row['sport_id'],
            sport_name:       $row['sport_name'],
            sport_area:       $row['sport_area'],

            home_team_id:     $row['home_id'],
            home_team_name:   $row['home'],
            home_parish_id:   $row['home_parish_id'],
            home_parish_name: $row['home_parish_name'],

            away_team_id:     $row['away_id'],
            away_team_name:   $row['away'],
            away_parish_id:   $row['away_parish_id'],
            away_parish_name: $row['away_parish_name'],

            score_ids:        $row['score_ids'],
            home_scores:      $row['home_scores'],
            away_scores:      $row['away_scores'],
        );
        $match->ForfeitWinnerTeamId = isset($row['forfeit_winner_team']) ? (int)$row['forfeit_winner_team'] : null;
        return $match;
    }

    /** Loads one match from the expanded match view. */
    public static function ById(\mysqli $connection, int $id): ?self
    {
        if (!$connection)
            return null;

        $query = "SELECT *
            FROM `match_complete`
            WHERE `id` = $id";
        $result = $connection->query(query: $query);
        if (!$result || $result->num_rows === 0)
        {
            return null;
        }

        $row = $result->fetch_assoc();
        if (!$row)
        {
            return null;
        }

        return self::ParseFromRow(row: $row);
    }

    /** Hydrates the rows returned by a match query using the shared row mapping. */
    private static function ArrayQueryHandler(\mysqli $connection, string $query): array
    {
        if (!$connection)
            return [];

        $result = $connection->query(query: $query);
        if (!$result || $result->num_rows === 0)
            return [];

        $arr = [];
        while ($row = $result->fetch_assoc())
            $arr[] = self::ParseFromRow(row: $row);
        return $arr;
    }

    /** Lists matches in active tournaments. */
    public static function All(\mysqli $connection): array
    {
        return self::ArrayQueryHandler(
            connection: $connection,
            query: 'SELECT * FROM `active_tournament_match`'
        );
    }

    /** Returns the selected forfeit winner, if the match was awarded. */
    public function SquadraVincitriceATavolino(): ?Team
    {
        return match ($this->ForfeitWinnerTeamId) {
            $this->Home->Id => $this->Home,
            $this->Away->Id => $this->Away,
            default => null,
        };
    }

    /** Lists the live window in kickoff order, excluding forfeits. */
    public static function Live(\mysqli $connection): array
    {
        return self::ArrayQueryHandler($connection, 'SELECT *
            FROM `live_match`
            ORDER BY `date`, `time`, `id`');
    }

    /** Sets or clears the forfeit award without discarding scores. */
    public static function ImpostaTavolino(\mysqli $connection, int $match, ?int $winner_team_id): void
    {
        $connection->execute_query(
            'UPDATE `match`
            SET `forfeit_winner_team` = ?
            WHERE `id` = ? AND (? IS NULL OR ? IN (`home_team`, `away_team`))',
            [$winner_team_id, $match, $winner_team_id, $winner_team_id],
        );
    }

    /** Lists all matches for the given tournament ID or object. */
    public static function Torneo(\mysqli $connection, int|Tournament $tournament_id): array
    {
        if ($tournament_id instanceof Tournament)
            $tournament_id = $tournament_id->Id;

        return self::ArrayQueryHandler(
            connection: $connection,
            query: "SELECT *
                FROM `match_complete`
                WHERE `tournament_id` = $tournament_id"
        );
    }

    /** Lists matches from the database’s weekly schedule view. */
    public static function Settimana(\mysqli $connection): array
    {
        return self::ArrayQueryHandler(
            connection: $connection,
            query: "SELECT * FROM `week_match`"
        );
    }

    /** Sets or clears the match venue and reports whether a row changed. */
    public static function ImpostaCampo(\mysqli $connection, int $match_id, ?int $field_id): bool
    {
        if (!$connection)
            return false;

        $result = $connection->execute_query(
            query: 'UPDATE `match`
                SET `field` = ?
                WHERE `id` = ?',
            params: [
                $field_id,
                $match_id,
            ],
        );

        if (!$result)
            return false;
        return $connection->affected_rows === 1;
    }

    /** Sets or clears the match time and reports whether a row changed. */
    public static function ImpostaOrario(\mysqli $connection, int $match_id, ?string $time): bool
    {
        if (!$connection)
            return false;

        $result = $connection->execute_query(
            query: 'UPDATE `match`
                SET `time` = ?
                WHERE `id` = ?',
            params: [
                $time,
                $match_id,
            ],
        );

        if (!$result)
            return false;
        return $connection->affected_rows === 1;
    }

    /** Sets or clears the match date and reports whether a row changed. */
    public static function ImpostaData(\mysqli $connection, int $match_id, ?string $date): bool
    {
        if (!$connection)
            return false;

        $result = $connection->execute_query(
            query: 'UPDATE `match`
                SET `date` = ?
                WHERE `id` = ?',
            params: [
                $date,
                $match_id,
            ],
        );

        if (!$result)
            return false;
        return $connection->affected_rows === 1;
    }

    /** Removes a match by ID and reports whether a row was deleted. */
    public static function Delete(\mysqli $connection, int $id): bool
    {
        if (!$connection)
            return false;

        $result = $connection->query(query: "DELETE
            FROM `match`
            WHERE `id` = $id");
        return (bool)$result && $connection->affected_rows >= 1;
    }

    /** Inserts a blank score for a match and returns the new score ID on success. */
    public static function PunteggioVuoto(\mysqli $connection, int $match): ?int
    {
        if (!$connection)
            return null;

        $result = $connection->query(
            query: "INSERT INTO `score` (`match`, `home`, `guest`)
                SELECT `id`, '', ''
                FROM `match`
                WHERE `id` = $match AND `forfeit_winner_team` IS NULL"
        );

        if (!$result || $connection->affected_rows !== 1)
            return null;
        return $connection->insert_id;
    }
}
