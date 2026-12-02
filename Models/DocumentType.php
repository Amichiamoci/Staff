<?php

namespace Amichiamoci\Models;

use Amichiamoci\Models\Templates\NamedEntity;

class DocumentType extends NamedEntity
{
    public static function Table(): string { return 'document_type'; }


    /** Lists the document types available for personal records. */
    public static function All(\mysqli $connection) : array
    {
        if (!$connection)
            return [];

        $result = $connection->query(
            query: "SELECT `id`, `label`
                FROM `document_type`
                ORDER BY `id` ASC"
        );
        if (!$result)
            return [];

        $arr = [];
        while ($row = $result->fetch_assoc())
        {
            $doc = new self(id: $row["id"], name: $row["label"]);
            $arr[] = $doc;
        }
        return $arr;
    }

    /** Loads a document type and its display label by ID. */
    public static function ById(\mysqli $connection, int $id) : ?self
    {
        if (!$connection)
            return null;

        $result = $connection->query(
            query: "SELECT `label`
                FROM `document_type`
                WHERE `id` = $id"
        );

        if (!$result || $result->num_rows === 0)
            return null;

        if ($row = $result->fetch_assoc())
            return new self(id: $id, name: $row["label"]);

        return null;
    }
}