<?php

namespace Amichiamoci\Models;

use Amichiamoci\Models\Templates\NamedEntity;

class Committee extends NamedEntity
{
    public static function Table(): string { return "committee"; }
    /** Creates or renames an entry and returns its ID. */
    public static function SaveName(\mysqli $connection, ?int $id, string $name): int
    {
        $table = static::Table();
        if ($id === null) {
            $connection->execute_query("INSERT INTO `$table` (`name`) VALUES (?)", [$name]);
            return $connection->insert_id;
        }
        $connection->execute_query("UPDATE `$table`
            SET `name` = ?
            WHERE `id` = ?", [$name, $id]);
        return $id;
    }

    /** Deletes an unused entry; returns false when foreign keys protect related records. */
    public static function Delete(\mysqli $connection, int $id): bool
    {
        $table = static::Table();
        try {
            $connection->execute_query("DELETE FROM `$table`
                WHERE `id` = ?", [$id]);
            return $connection->affected_rows === 1;
        } catch (\mysqli_sql_exception $error) {
            if ($error->getCode() === 1451) {
                return false;
            }
            throw $error;
        }
    }
}
