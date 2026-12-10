<?php
namespace Amichiamoci\Models;

use Amichiamoci\Models\Templates\NamedEntity;

class Parish extends NamedEntity
{
    public static function Table(): string { return "parish"; }
    public ?string $Address = null;
    public ?string $Website = null;

    /** Loads a parish with its optional address and website for editing. */
    public static function ById(\mysqli $connection, int $id): ?self
    {
        $row = $connection->execute_query('SELECT `name`, `address`, `website`
            FROM `parish`
            WHERE `id` = ?', [$id])->fetch_assoc();
        if ($row === null) {
            return null;
        }
        $parish = new self($id, $row['name']);
        $parish->Address = $row['address'];
        $parish->Website = $row['website'];
        return $parish;
    }

    /** Creates or updates a parish and its optional contact details. */
    public static function SaveDetails(\mysqli $connection, ?int $id, string $name, ?string $address, ?string $website): int
    {
        if ($id === null) {
            $connection->execute_query('INSERT INTO `parish` (`name`, `address`, `website`)
                VALUES (?, ?, ?)', [$name, $address, $website]);
            return $connection->insert_id;
        }
        $connection->execute_query('UPDATE `parish`
            SET `name` = ?, `address` = ?, `website` = ?
            WHERE `id` = ?', [$name, $address, $website, $id]);
        return $id;
    }

    /** Deletes an unused parish while preserving scores that would otherwise cascade. */
    public static function Delete(\mysqli $connection, int $id): bool
    {
        try {
            $connection->execute_query('DELETE FROM `parish`
                WHERE `id` = ? AND NOT EXISTS (
                    SELECT 1
                    FROM `parish_score`
                    WHERE `parish` = ?
                )', [$id, $id]);
            return $connection->affected_rows === 1;
        } catch (\mysqli_sql_exception $error) {
            if ($error->getCode() === 1451) {
                return false;
            }
            throw $error;
        }
    }

    /** Returns parish shirt counts for one year, from smallest to largest size. */
    public static function Shirts(\mysqli $connection, int $parish, int $year) : array
    {
        if (!$connection || $parish === 0)
            return [];

        $query = "SELECT `size`, `number`
            FROM `parish_shirt_year`
            WHERE `year` = ? AND `parish` = ?";
        $res = $connection->execute_query(
            query: $query,
            params: [
                $year,
                $parish,
            ],
        );
        if (!$res)
            return [];

        $counts = $res->fetch_all(mode: MYSQLI_ASSOC);
        $rank = array_flip(array_column(ShirtSize::cases(), 'value'));
        usort($counts, static fn(array $a, array $b): int =>
            ($rank[$a['size']] ?? PHP_INT_MAX) <=> ($rank[$b['size']] ?? PHP_INT_MAX));
        return $counts;
    }
}
