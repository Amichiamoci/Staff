<?php
namespace Amichiamoci\Models;

use Amichiamoci\Models\Templates\NamedEntity;

class Sport extends NamedEntity
{
    public const PLANNING_MINUTES_BY_AREA = [
        'Basket' => 15,
        'Calcio' => 30,
        'Pallavolo' => 45,
    ];

    public static function Table(): string { return "sport"; }

    public ?string $Area;

    public function __construct(string|int|null $id, ?string $name, ?string $area = null)
    {
        parent::__construct($id, $name);
        $this->Area = $area;
    }

    /** Lists sports with their stored areas. */
    public static function All(\mysqli $connection): array
    {
        $result = $connection->query('SELECT `id`, `name`, `area`
            FROM `sport`
            ORDER BY `name`');
        return $result ? array_map(self::FromRow(...), $result->fetch_all(MYSQLI_ASSOC)) : [];
    }

    /** Lists sports with a tournament in the given edition, including tournaments awaiting fixtures. */
    public static function WithTournaments(\mysqli $connection, int $year): array
    {
        $result = $connection->execute_query('SELECT DISTINCT
                `sport_id`   AS "id",
                `sport_name` AS "name",
                `sport_area` AS "area"
            FROM `tournament_sport`
            WHERE `edition_year` = ?
            ORDER BY `name`', [$year]);
        return array_map(self::FromRow(...), $result->fetch_all(MYSQLI_ASSOC));
    }

    /** Loads the sport and its stored area, or returns null for an unknown ID. */
    public static function ById(\mysqli $connection, int $id): ?self
    {
        $result = $connection->execute_query('SELECT `id`, `name`, `area`
            FROM `sport`
            WHERE `id` = ?', [$id]);
        $row = $result ? $result->fetch_assoc() : null;
        return $row ? self::FromRow($row) : null;
    }

    /** Hydrates the fields stored in the sport table. */
    private static function FromRow(array $row): self
    {
        return new self($row['id'], $row['name'], $row['area']);
    }

    /** Returns the emoji for the sport area, falling back to the name for partial models. */
    public function getIcon(): string
    {
        $name = strtolower($this->Area ?? $this->Name);
        return match (true) {
            str_contains($name, 'pallavolo') => '🏐',
            str_contains($name, 'calcio') => '⚽',
            str_contains($name, 'basket') => '🏀',
            default => '',
        };
    }

    /** Returns the assumed match duration in minutes for field planning. */
    public function planningMinutes(): int
    {
        return self::PLANNING_MINUTES_BY_AREA[ucfirst(strtolower($this->Area ?? ''))] ?? 15;
    }

    public function singleResult(): bool
    {
        return in_array(strtolower($this->Area), ['calcio', 'basket'], true);
    }
}
