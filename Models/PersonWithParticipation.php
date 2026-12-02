<?php

namespace Amichiamoci\Models;

class PersonWithParticipation extends Person
{
    public EventParticipant $Participant;

    /** Lists personal records with their current enrollment when one exists, then applies the optional filter. */
    public static function All(\mysqli $connection, ?callable $filter = null): array
    {
        if (!$connection) return [];
        $query = "SELECT * FROM `person_with_current_participation`";

        $result = $connection->query(query: $query);
        if (!$result) {
            return [];
        }

        $arr = [];
        while($row = $result->fetch_assoc())
        {
            $arr[] = self::FromDbRow(row: $row);
        }
        if (!is_null(value: $filter))
            $arr = array_filter(array: $arr, callback: $filter);
        return $arr;
    }

    /** Loads participants and their person records for the parish and requested year, defaulting to the current edition. */
    public static function FromParish(\mysqli $connection, int $parish_id, ?int $year = null): array {
        if (!$connection) return [];
        $query = "CALL `ListParticipants`(?, ?);";

        $result = $connection->execute_query($query, [$year, $parish_id]);
        if (!$result) {
            $connection->next_result();
            return [];
        }

        $arr = [];
        while($row = $result->fetch_assoc())
        {
            $arr[] = self::FromDbRow(row: $row);
        }
        $result->close();
        $connection->next_result();
        return $arr;
    }

    /** Loads the person records associated with enrollments in the requested year. */
    public static function FromYear(\mysqli $connection, int $year): array {
        if (!$connection) return [];
        $query = "CALL `ListParticipants`($year, NULL)";

        $result = $connection->query(query: $query);
        if (!$result) {
            $connection->next_result();
            return [];
        }

        $arr = [];
        while($row = $result->fetch_assoc())
        {
            $arr[] = self::FromDbRow(row: $row);
        }
        $result->close();
        $connection->next_result();
        return $arr;
    }

    /** Counts the enrolled people in each parish for the given year. */
    public static function GroupByParish(\mysqli $connection, int $year): array {
        $list = self::FromYear(connection: $connection, year: $year);
        return array_reduce(
            array: $list,
            callback: function (array $carry, self $a): array {
                if (!array_key_exists(key: $a->Participant->Parish->Name, array: $carry))
                {
                    $carry[$a->Participant->Parish->Name] = 0;
                }
                $carry[$a->Participant->Parish->Name]++;
                return $carry;
            },
            initial: [],
        );
    }

    /** Hydrates a person and attaches an enrollment only when the result row identifies one. */
    public static function FromDbRow(array $row): parent|self
    {
        $a = parent::FromDbRow(row: $row);
        if (!array_key_exists(key: 'participant_person_id', array: $row) || empty($row['participant_person_id']))
            return $a;

        $ai = new self(
            id:      $a->Id,
            name:    $a->Name,
            surname: $a->Surname,
            age:     $a->Age,
        );

        // Copy the parameters from the original object
        // https://stackoverflow.com/questions/2226103/how-to-cast-objects-in-php
        $sourceReflection = new \ReflectionObject(object: $a);
        $destinationReflection = new \ReflectionObject(object: $ai);
        $sourceProperties = $sourceReflection->getProperties();
        foreach ($sourceProperties as $sourceProperty)
        {
            $name = $sourceProperty->getName();
            $value = $sourceProperty->getValue($a);
            if ($destinationReflection->hasProperty(name: $name)) {
                $propDest = $destinationReflection->getProperty(name: $name);
                $propDest->setValue($ai, $value); // do not add named parameters
            } else {
                $ai->$name = $value;
            }
        }

        $ai->Participant = new EventParticipant(
            PersonId:    (int)$row["participant_person_id"],
            Name:        $row["name"] . " " . $row["surname"],
            parish:      $row["parish"],
            parish_id:   (int)$row["parish_id"],
            Year:        (int)$row["year"],
            shirt_size:  $row["shirt_size"],
            GuardianId:  $row["guardian_id"] === null ? null : (int)$row["guardian_id"],
            Certificate: $row["medical_certificate"],
        );
        return $ai;
    }

    /** Looks up a previously associated guardian and returns its ID when available. */
    public static function SuggestGuardian(\mysqli $connection, int $person_id): ?int
    {
        if (!$connection || empty($person_id))
            return null;

        $query = "SELECT SuggestGuardian($person_id) AS \"guardian\"";
        $result = $connection->query($query);
        if (!$result || $result->num_rows === 0)
            return null;

        $row = $result->fetch_assoc();
        if (!$row)
            return null;

        return (int)$row["guardian"];
    }
}
