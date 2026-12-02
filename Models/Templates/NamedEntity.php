<?php

namespace Amichiamoci\Models\Templates;

abstract class NamedEntity implements DbEntity
{
    public int $Id = 0;
    public string $Name = "";

    /** Names the database table that supplies the model’s IDs and labels. */
    abstract protected static function Table(): string;
    public function __construct(
        string|int|null $id,
        string|null $name
    ) {
        if (isset($id))
            $this->Id = (int)$id;
        if (isset($name) && is_string(value: $name))
            $this->Name = $name;
    }

    /** Lists all ID and label pairs for the concrete model. */
    public static function All(\mysqli $connection) : array
    {
        if (!$connection)
            return [];

        $class_name = get_called_class();
        $table = $class_name::Table();
        $result = $connection->query(query: "SELECT `id`, `name`
            FROM `$table`
            ORDER BY `name`");

        if (!$result)
        {
            return [];
        }

        $list = [];
        while ($row = $result->fetch_assoc())
        {
            $curr = new $class_name(
                id: $row["id"],
                name: $row["name"]
            );
            $list[] = $curr;
        }
        return $list;
    }

    /** Loads one ID and label pair for the concrete model. */
    public static function ById(\mysqli $connection, int $id): ?self
    {
        if (!$connection)
            return null;

        $class_name = get_called_class();
        $table = $class_name::Table();
        if (empty($table)) { return null; }
        $result = $connection->query(query: "SELECT `name`
            FROM `$table`
            WHERE `id` = $id");

        if (!$result || $result->num_rows === 0)
        {
            return null;
        }
        if ($row = $result->fetch_assoc())
        {
            return new $class_name(id: $id, name: $row["name"]);
        }
        return null;
    }
}
