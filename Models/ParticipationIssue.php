<?php

namespace Amichiamoci\Models;

class ParticipationIssue
{
    public int $PersonId;
    public int $Year;
    public string $Name;
    public string $TaxCode;
    public string $Sex;


    public ?string $Document;
    public ?string $DocumentExpiry;

    public ?string $Certificate;
    public ?string $Guardian;


    public ?string $Age;


    public ?string $Email;
    public ?string $Phone;

    public function __construct(
        string|int $person_id,
        int $year,
        string $name,
        string $tax_code,
        string $sex,

        ?string $document = null,
        ?string $document_expiry = null,
        ?string $certificate = null,
        ?string $guardian = null,
        ?string $age = null,
        ?string $email = null,
        ?string $phone = null,
    ) {
        $this->PersonId = (int)$person_id;
        $this->Year = $year;
        $this->Name = $name;
        $this->TaxCode = $tax_code;
        $this->Sex = $sex;

        $this->Document = $document;
        $this->DocumentExpiry = $document_expiry;
        $this->Certificate = $certificate;
        $this->Guardian = $guardian;
        $this->Age = $age;
        $this->Email = $email;
        $this->Phone = $phone;
    }

    /** Counts the parish enrollments used as the denominator on the problems page. */
    public static function EnrollmentCount(\mysqli $connection, int $year, int $parish_id): int
    {
        return (int)$connection->execute_query(
            'SELECT `enrolled`
             FROM `dashboard_enrollment_counts`
             WHERE `year` = ? AND `id` = ?',
            [$year, $parish_id],
        )->fetch_column();
    }

    /** Loads enrollment issues for the selected year and parish. */
    public static function ByParish(
        \mysqli $connection,
        int $year,
        int $parish_id,
    ): array
    {
        if (!$connection)
        {
            return [];
        }
        $query = "CALL `ParishIssues`($parish_id, $year)";
        $res = $connection->query(query: $query);
        if (!$res) {
            $connection->next_result();
            return [];
        }

        $arr = [];
        while ($row = $res->fetch_assoc())
        {
            $arr[] = new self(
                person_id:       $row['id'],
                year:            (int)$row['year'],
                name:            $row['full_name'],
                tax_code:        $row['tax_code'],
                sex:             $row['sex'],

                document:        $row['document'],
                document_expiry: $row['document_expiry'],
                certificate:     $row['certificate'],
                guardian:        $row['guardian'],
                age:             $row['age'],
                email:           $row['email'],
                phone:           $row['phone'],
            );
        }
        $connection->next_result();
        return $arr;
    }

    /** Counts the active issue flags on this enrollment. */
    public function ProblemCount(): int
    {
        $filtered = array_filter(
            array: [
                $this->Document,
                $this->DocumentExpiry,
                $this->Certificate,
                $this->Guardian,
                $this->Age,
                $this->Email,
            ],
            callback: function (?string $s): bool { return !empty($s); }
        );
        return count(value: $filtered);
    }
}
