<?php

namespace Amichiamoci\Models\Templates;

class Person
{
    public int $Id;
    public string $Name;
    public string $Surname;
    public int $Age = 0;

    public function __construct(
        string|int $id,
        string $name,
        string $surname,
        string|int|null $age
    )
    {
        $this->Id = (int)$id;
        $this->Name = $name;
        $this->Surname = $surname;
        if (isset($age))
            $this->Age = (int)$age;
    }

    /** Lists basic personal records and applies the optional object filter. */
    public static function All(\mysqli $connection, ?callable $filter = null) : array
    {
        if (!$connection)
            return [];
        $query = "SELECT `id`, `name`, `surname`, Age(`birth_date`) AS \"age\"
        FROM `person`
        ORDER BY `surname`, `name` ASC";
        $result = $connection->query(query: $query);
        if (!$result)
            return [];

        $arr = [];
        while ($row = $result->fetch_assoc())
        {
            $anagrafica = new self(
                id:      $row["id"],
                name:    $row["name"],
                surname: $row["surname"],
                age:     $row["age"]
            );
            $arr[] = $anagrafica;
        }
        if (!is_null(value: $filter))
            $arr = array_filter(array: $arr, callback: $filter);
        return $arr;
    }

    public static function Table(): string { return "person"; }

    /** Loads a basic personal record by ID. */
    public static function ById(\mysqli $connection, int $id): ?self
    {
        if (!$connection)
            return null;

        $query = "SELECT `id`, `name`, `surname`, Age(`birth_date`) AS \"age\"
        FROM `person`
        WHERE `id` = $id
        LIMIT 1";
        $result = $connection->query(query: $query);
        if (!$result || $result->num_rows === 0)
            return null;

        if ($row = $result->fetch_assoc())
        {
            return new self(
                id:      $row["id"],
                name:    $row["name"],
                surname: $row["surname"],
                age:     $row["age"]
            );
        }
        return null;
    }

    /** Returns the names of people whose birthday is today. */
    public static function NomiCompleannati(\mysqli $connection): array
    {
        if (!$connection)
            return [];

        $result = $connection->query('SELECT `name`, `surname`, `age`
            FROM `today_birthday`
            ORDER BY `age` DESC');
        if (!$result || $result->num_rows === 0) {
            return [];
        }

        return array_map(
            callback: function (array $row): string {
                return $row['name'] . ' ' . $row['surname']. ' (' . $row['age'] . ')';
            },
            array: $result->fetch_all(MYSQLI_ASSOC),
        );
    }
}
