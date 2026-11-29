<?php
namespace Amichiamoci\Models;

use Amichiamoci\Models\Templates\NomeIdSemplice;

class Parrocchia extends NomeIdSemplice
{
    public static function Table(): string { return "parrocchie"; }

    /** Resolves the parish associated with a staff user account. */
    public static function ByUserId(\mysqli $connection, int $user) : ?self
    {
        if (!$connection || $user <= 0)
            return null;
        $query  = "SELECT `id`, `nome`
        FROM `parrocchie_staff`
        WHERE `id_utente` = $user
        LIMIT 1";

        $result = $connection->query(query: $query);

        if (!$result || $result->num_rows === 0)
        {
            return null;
        }
        if ($row = $result->fetch_assoc())
        {
            return new self(id: $row["id"], nome: $row["nome"]);
        }
        return null;
    }

    /** Loads the shirt sizes assigned to the parish for one year. */
    public function Maglie(\mysqli $connection, int $year) : array
    {
        if (!$connection || $this->Id === 0)
            return [];

        $query = "SELECT `taglia`, `numero`
            FROM `anni_parrocchie_taglie`
            WHERE `anno` = ? AND `parrocchia` = ?";
        $res = $connection->execute_query(
            query: $query, 
            params: [
                $year,
                $this->Id,
            ],
        );
        if (!$res) 
            return [];

        return $res->fetch_all(mode: MYSQLI_ASSOC);
    }
    public ?string $Indirizzo = null;
    public ?string $Website = null;

    /** Loads a parish with its optional address and website for editing. */
    public static function ById(\mysqli $connection, int $id): ?self
    {
        $row = $connection->execute_query('SELECT `nome`, `indirizzo`, `website`
            FROM `parrocchie`
            WHERE `id` = ?', [$id])->fetch_assoc();
        if ($row === null) {
            return null;
        }
        $parish = new self($id, $row['nome']);
        $parish->Indirizzo = $row['indirizzo'];
        $parish->Website = $row['website'];
        return $parish;
    }

    /** Creates or updates a parish and its optional contact details. */
    public static function SaveDetails(\mysqli $connection, ?int $id, string $nome, ?string $indirizzo, ?string $website): int
    {
        if ($id === null) {
            $connection->execute_query('INSERT INTO `parrocchie` (`nome`, `indirizzo`, `website`)
                VALUES (?, ?, ?)', [$nome, $indirizzo, $website]);
            return $connection->insert_id;
        }
        $connection->execute_query('UPDATE `parrocchie`
            SET `nome` = ?, `indirizzo` = ?, `website` = ?
            WHERE `id` = ?', [$nome, $indirizzo, $website, $id]);
        return $id;
    }

    /** Deletes an unused parish while preserving scores that would otherwise cascade. */
    public static function Delete(\mysqli $connection, int $id): bool
    {
        try {
            $connection->execute_query('DELETE FROM `parrocchie`
                WHERE `id` = ? AND NOT EXISTS (
                    SELECT 1
                    FROM `punteggio_parrocchia`
                    WHERE `parrocchia` = ?
                )', [$id, $id]);
            return $connection->affected_rows === 1;
        } catch (\mysqli_sql_exception $error) {
            if ($error->getCode() === 1451) {
                return false;
            }
            throw $error;
        }
    }
}