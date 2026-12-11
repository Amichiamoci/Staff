<?php

namespace Amichiamoci\Models;

use Amichiamoci\Models\Templates\NamedEntity;

class Field extends NamedEntity
{
    public static function Table(): string { return "field"; }

    public ?float $Latitude = null;
    public ?float $Longitude = null;
    public ?string $Address = null;

    /** Returns a compact venue label, using its ID when only generic words remain. */
    public function normalizedName(): string
    {
        $label = trim(preg_replace(['/\b(?:palestra|del|dei|campino|cortile)\b/iu', '/\s+/u'], ['', ' '], $this->Name));
        return $label !== '' ? $label : "Campo $this->Id";
    }

    /** Lists fields with their addresses and optional coordinates, ordered by name. */
    public static function All(\mysqli $connection): array
    {
        $rows = $connection->query(
            'SELECT
                 `id`,
                 `name`,
                 `address`,
                 `hourly_cost`,
                 ST_Y(`location`) AS "latitude",
                 ST_X(`location`) AS "longitude"
             FROM `field`
             ORDER BY `name`'
        );
        return array_map(static fn(array $row): Field => new Field(...$row), $rows->fetch_all(MYSQLI_ASSOC));
    }

    /** Loads a field with its address and optional coordinates, or null if the ID is unknown. */
    public static function ById(\mysqli $connection, int $id): ?self
    {
        $row = $connection->execute_query(
            'SELECT
                 `id`,
                 `name`,
                 `address`,
                 `hourly_cost`,
                 ST_Y(`location`) AS "latitude",
                 ST_X(`location`) AS "longitude"
             FROM `field`
             WHERE `id` = ?',
            [$id]
        )->fetch_assoc();
        return $row === null ? null : new Field(...$row);
    }

    /** Creates or updates a field, storing a null position when the coordinates are omitted. */
    public static function Save(
        \mysqli $connection,
        ?int $id,
        string $name,
        string $address,
        ?float $latitude,
        ?float $longitude,
        ?string $hourlyCost = null,
    ): void {
        $values = [$name, $address, $longitude, $latitude, $hourlyCost];
        if ($id === null) {
            $connection->execute_query(
                'INSERT INTO `field` (`name`, `address`, `location`, `hourly_cost`)
                 VALUES (?, ?, POINT(?, ?), ?)',
                $values
            );
        } else {
            $connection->execute_query(
                'UPDATE `field`
                 SET `name` = ?, `address` = ?, `location` = POINT(?, ?), `hourly_cost` = ?
                 WHERE `id` = ?',
                [...$values, $id]
            );
        }
    }

    /** Counts the peak simultaneous rentals per clock hour and totals them by field for the edition. */
    public static function RentalEstimate(\mysqli $connection, int $year): array
    {
        $matches = $connection->execute_query('SELECT `field_id`, `date`, `time`, `sport_area`
            FROM `match_extended`
            WHERE `edition_year` = ?', [$year]);
        $events = [];
        $unscheduled = 0;
        foreach ($matches as $match) {
            if (!isset($match['field_id'], $match['date'], $match['time'])) {
                $unscheduled++;
                continue;
            }
            // Use venue wall-clock hours consistently across midnight and server time zones.
            $start = (new \DateTimeImmutable($match['date'] . ' ' . $match['time'], new \DateTimeZone('UTC')))->getTimestamp();
            $end = $start + 60 * Sport::PLANNING_MINUTES_BY_AREA[$match['sport_area']];
            for ($hour = intdiv($start, 3600) * 3600; $hour < $end; $hour += 3600) {
                $changes = &$events[$match['field_id']][$hour];
                $from = max($start, $hour);
                $until = min($end, $hour + 3600);
                $changes[$from] = ($changes[$from] ?? 0) + 1;
                $changes[$until] = ($changes[$until] ?? 0) - 1;
                unset($changes);
            }
        }

        $rows = [];
        $totalCents = 0;
        $missingRates = 0;
        foreach (self::All($connection) as $field) {
            if (!isset($events[$field->Id])) {
                continue;
            }
            $hours = 0;
            foreach ($events[$field->Id] as $changes) {
                ksort($changes, SORT_NUMERIC);
                $active = 0;
                $peak = 0;
                foreach ($changes as $delta) {
                    $active += $delta;
                    $peak = max($peak, $active);
                }
                $hours += $peak;
            }
            $rate = $field->hourly_cost;
            $cost = $rate === null ? null : $hours * (int)str_replace('.', '', $rate);
            $totalCents += $cost ?? 0;
            $missingRates += (int)($rate === null);
            $rows[] = [
                'field' => $field,
                'hours' => $hours,
                'cost' => $cost,
            ];
        }
        return [
            'rows' => $rows,
            'totalCents' => $totalCents,
            'missingRates' => $missingRates,
            'unscheduled' => $unscheduled,
        ];
    }

    public function __construct(
        int|string $id,
        string $name,
        string|float|null $latitude = null,
        string|float|null $longitude = null,
        string|null $address = null,
        public ?string $hourly_cost = null,
    ) {
        parent::__construct(id: $id, name: $name);
        if (isset($latitude))
        {
            $this->Latitude = (float)$latitude;
        }
        if (isset($longitude))
        {
            $this->Longitude = (float)$longitude;
        }
        $this->Address = $address;
    }
}