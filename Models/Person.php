<?php

namespace Amichiamoci\Models;

use Amichiamoci\Models\Templates\Person as PersonBase;

class Person extends PersonBase
{
    public string $BirthDate = "";
    public string $BirthPlace = "";
    public ?string $Phone = null;
    public ?string $Email = null;
    public string $TaxCode = "";
    public string $Sex = "?";

    public DocumentType $DocumentType;
    public string $DocumentExpiry = "";
    public string $Document = "";


    /**
     * Saves a person’s data by fiscal code and returns the record ID, or zero when the operation is refused.
     * Updates to person records linked to user accounts require explicit authorization from the caller.
     */
    public static function CreateOrUpdate(
        \mysqli $connection,
        string $name, string $surname,
        string $birth_date,
        string $birth_place,
        ?string $phone,
        ?string $email,
        string $tax_code,
        int $document_type_id,
        string $document_expiry,
        ?string $document_path = null,
        bool $abort_if_existing = false,
        ?bool &$already_existing = null,
        bool $allowAccountUpdate = false,
    ) : int {
        if (!$connection)
            return 0;
        if (!$allowAccountUpdate) {
            $account = $connection->execute_query(
                'SELECT 1
                 FROM `user_tax_code`
                 WHERE LOWER(`tax_code`) = LOWER(TRIM(?))
                 LIMIT 1',
                [$tax_code],
            );
            $isLinkedToAccount = $account->num_rows > 0;
            $account->close();
            if ($isLinkedToAccount) {
                return 0;
            }
        }

        $result = $connection->execute_query(
            query: 'CALL `CreatePerson`(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?);',
            params: [
                $name,
                $surname,
                $birth_date,
                $birth_place,
                $phone,
                $email,
                $tax_code,
                $document_type_id,
                $document_expiry,
                $document_path ?? '',
                $abort_if_existing ? '1' : '0'
            ]);

        $id = 0;
        if ($result && $row = $result->fetch_assoc())
        {
            if (array_key_exists(key: 'id', array: $row))
            {
                $id = (int)$row['id'];
            }
            if (array_key_exists(key: 'is_existing', array: $row) && isset($already_existing))
            {
                $already_existing = (bool)$row['is_existing'];
            }
            $result->close();
        }
        $connection->next_result();
        return $id;
    }

    /**
     * Stores the document URI for an existing person.
     * Throws if the update does not change exactly one row.
     */
    public static function ReplaceDocumentPath(\mysqli $connection, int $id, string $path): void
    {
        $connection->execute_query(
            'UPDATE `person`
             SET `document` = ?
             WHERE `id` = ?',
            [$path, $id],
        );
        if ($connection->affected_rows !== 1) {
            throw new \RuntimeException('The document reference could not be saved.');
        }
    }

    /** Loads a person with document metadata, or returns null when the ID is absent. */
    public static function ById(\mysqli $connection, int $id) : ?self
    {
        if (!$connection || $id === 0)
            return null;
        $query = "SELECT *
            FROM `person_extended`
            WHERE `id` = $id";
        $result = $connection->query(query: $query);
        if (!$result || $result->num_rows === 0)
        {
            return null;
        }

        if ($row = $result->fetch_assoc())
        {
            return self::FromDbRow(row: $row);
        }
        return null;
    }

    /** Lists expanded personal records and applies the optional filter to the resulting objects. */
    public static function All(\mysqli $connection, ?callable $filter = null) : array
    {
        if (!$connection)
            return [];

        $result = $connection->query(
            query: "SELECT *
                FROM `person_extended`
                ORDER BY `surname`, `name`"
        );
        if (!$result)
            return [];

        $arr = [];
        while ($row = $result->fetch_assoc())
        {
            $arr[] = self::FromDbRow(row: $row);
        }
        if (!is_null(value: $filter))
            $arr = array_filter(array: $arr, callback: $filter);
        return $arr;
    }


    /** Finds a personal record by fiscal code, without requiring an enrollment. */
    public static function FromFiscalCode(\mysqli $connection, string $tax_code) : ?self
    {
        if (!$connection || strlen(string: trim(string: $tax_code)) === 0)
            return null;

        $result = $connection->execute_query(
            'SELECT *
             FROM `person_extended`
             WHERE LOWER(`tax_code`) = LOWER(TRIM(?))',
            [$tax_code],
        );
        if (!$result || $result->num_rows === 0)
            return null;

        if ($row = $result->fetch_assoc())
            return self::FromDbRow(row: $row);
        return null;
    }

    /** Maps an expanded database row to a person and accepts both birth date aliases used by the views. */
    public static function FromDbRow(array $row): self
    {
        $a = new self(
            id:      $row["id"],
            name:    $row["name"],
            surname: $row["surname"],
            age:     $row["age"]
        );
        $a->TaxCode = $row["tax_code"];

        if (array_key_exists(key: 'birth_date_display', array: $row) &&
            is_string(value: $row['birth_date_display'])
        ) {
            $a->BirthDate = $row['birth_date_display'];
        } else {
            $a->BirthDate = $row['birth_date'];
        }

        $a->BirthPlace = $row["birth_place"];
        if (array_key_exists(key: 'sex', array: $row) && is_string(value: $row['sex']))
            $a->Sex = $row['sex'];

        if (array_key_exists(key: 'email', array: $row) && is_string(value: $row['email']))
            $a->Email = $row['email'];
        if (array_key_exists(key: 'phone', array: $row) && is_string(value: $row['phone']))
            $a->Phone = $row['phone'];

        $a->DocumentType = new DocumentType(
            id:   (int)$row["document_type"],
            name: array_key_exists(key: 'document_type_name', array: $row) ? $row['document_type_name'] : 'Documento'
        );
        if (array_key_exists(key: 'document_expiry', array: $row) && is_string(value: $row['document_expiry']))
            $a->DocumentExpiry = $row['document_expiry'];
        if (array_key_exists(key: 'document', array: $row) && is_string(value: $row['document']))
            $a->Document = $row['document'];
        return $a;
    }

    /** Lists unlinked people, prioritizing records whose email matches the account. */
    public static function AccountCandidates(\mysqli $connection, string $email): array
    {
        $result = $connection->execute_query(
            'SELECT p.*
             FROM `person_extended` p
             WHERE NOT EXISTS (SELECT 1 FROM `user` u WHERE u.`person_id` = p.`id`)
             ORDER BY LOWER(TRIM(COALESCE(p.`email`, \'\'))) = LOWER(TRIM(?)) DESC, p.`surname`, p.`name`',
            [$email],
        );
        $people = [];
        while ($row = $result->fetch_assoc()) {
            $people[] = self::FromDbRow($row);
        }
        return $people;
    }

    /** Reports whether a person can still be linked to a staff account. */
    public static function IsAvailableForAccount(\mysqli $connection, int $id): bool
    {
        $result = $connection->execute_query(
            'SELECT 1 FROM `person` p
             WHERE p.`id` = ?
               AND NOT EXISTS (SELECT 1 FROM `user` u WHERE u.`person_id` = p.`id`)',
            [$id],
        );
        return $result !== false && $result->num_rows === 1;
    }

    /** Collects searchable terms for the personal record. */
    public function KeyWords(): string {
        $a = [
            $this->Name,
            $this->Surname,
            // $this->Name . " " . $this->Surname,
        ];

        if (!empty($this->Email))
            $a[] = $this->Email;

        if (!empty($this->Phone))
            $a[] = $this->Phone;

        return join(separator: ' ', array: $a);
    }

    /** Converts an Italian birth date to ISO format and preserves unrecognized input. */
    public function AmericanBirthDay(): string {
        $date = \DateTime::createFromFormat(format: 'd/m/Y', datetime: $this->BirthDate);
        if (!$date)
            return $this->BirthDate;

        return $date->format(format: 'Y-m-d');
    }

    /** Returns the number of people grouped by place of birth. */
    public static function GroupFrom(\mysqli $connection): array
    {
        if (!$connection)
            return [];
        $query = "SELECT `place`, `births`
            FROM `birth_statistics`";

        $result = $connection->query(query: $query);
        if (!$result)
            return [];

        return $result->fetch_all(mode: MYSQLI_ASSOC);
    }

    /** Returns the email counts grouped by provider. */
    public static function EmailProviders(\mysqli $connection): array
    {
        if (!$connection)
            return [];

        $result = $connection->query(query: 'SELECT `provider`, `email`
            FROM `email_statistics`');
        if (!$result)
            return [];

        return $result->fetch_all(mode: MYSQLI_ASSOC);
    }

    /** Lists every person sharing a nonblank address, grouped by the canonical address from the duplicate-email view. */
    public static function DuplicateEmails(\mysqli $connection): array
    {
        $rows = $connection->query("SELECT
                d.`email`,
                p.`id`,
                p.`name`,
                p.`surname`,
                p.`birth_date`
            FROM `email_duplicate` d
                INNER JOIN `person` p ON LOWER(TRIM(p.`email`)) = d.`email`
            WHERE d.`email` <> ''
            ORDER BY d.`total` DESC, d.`email`, p.`surname`, p.`name`, p.`id`");
        $groups = [];
        foreach ($rows as $row) {
            $groups[$row['email']][] = $row;
        }
        return $groups;
    }

    /** Clears the address from the reviewed group, returning false if its membership has changed. */
    public static function ResolveDuplicateEmail(\mysqli $connection, string $email, int $keeper, string $members): bool
    {
        $connection->begin_transaction();
        try {
            $rows = $connection->execute_query('SELECT `id`
                FROM `person`
                WHERE LOWER(TRIM(`email`)) = ?
                ORDER BY `surname`, `name`, `id`
                FOR UPDATE', [$email]);
            $ids = array_map('intval', array_column($rows->fetch_all(MYSQLI_ASSOC), 'id'));
            if (count($ids) < 2 || implode(',', $ids) !== $members || !in_array($keeper, $ids, true)) {
                $connection->rollback();
                return false;
            }
            $others = array_values(array_diff($ids, [$keeper]));
            $placeholders = implode(', ', array_fill(0, count($others), '?'));
            $connection->execute_query("UPDATE `person`
                SET `email` = NULL
                WHERE `id` IN ($placeholders)", $others);
            $connection->commit();
            return true;
        } catch (\Throwable $error) {
            $connection->rollback();
            throw $error;
        }
    }

    /** Lists people without a recorded email address. */
    public static function WithoutEmail(\mysqli $connection): array
    {
        if (!$connection) return [];

        $query = "SELECT * FROM `person_without_email`";
        $result = $connection->query(query: $query);
        if (!$result)
            return [];

        return $result->fetch_all(mode: MYSQLI_ASSOC);
    }
}
