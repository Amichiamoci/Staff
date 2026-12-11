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
    ): void {
        $values = [$name, $address, $longitude, $latitude];
        if ($id === null) {
            $connection->execute_query(
                'INSERT INTO `field` (`name`, `address`, `location`)
                 VALUES (?, ?, POINT(?, ?))',
                $values
            );
        } else {
            $connection->execute_query(
                'UPDATE `field`
                 SET `name` = ?, `address` = ?, `location` = POINT(?, ?)
                 WHERE `id` = ?',
                [...$values, $id]
            );
        }
    }

    public function __construct(
        int|string $id,
        string $name,
        string|float|null $latitude = null,
        string|float|null $longitude = null,
        string|null $address = null,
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