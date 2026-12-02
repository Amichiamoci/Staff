<?php

namespace Amichiamoci\Models;

class CsiMembership
{
    public string $Name;
    public string $Surname;
    public string $Sex;
    public string $BirthPlace;
    public string $BirthDate;
    public ?string $Phone;
    public string $TaxCode;
    public ?string $Email;

    public function __construct(
        string $name,
        string $surname,
        string $sex,
        string $birth_place,
        string $birth_date,
        ?string $phone,
        string $tax_code,
        ?string $email,
    ) {
        $this->Name = $name;
        $this->Surname = $surname;
        $this->Sex = $sex;
        $this->BirthPlace = $birth_place;
        $this->BirthDate = $birth_date;
        $this->Phone = $phone;
        if (empty($this->Phone))
            $this->Phone = null;
        $this->TaxCode = $tax_code;
        $this->Email = $email;
        if (empty($this->Email))
            $this->Email = null;
    }

    /** Loads the participant records used in the CSI export. */
    public static function All(\mysqli $connection): array
    {
        if (!$connection) return [];
        $query = "SELECT * FROM `csi_participant`";

        $result = $connection->query(query: $query);
        if (!$result) return [];

        $arr = [];
        while ($row = $result->fetch_assoc())
        {
            $arr[] = new self(
                name:        $row['name'],
                surname:     $row['surname'],
                sex:         $row['sex'],
                birth_place: $row['birth_place'],
                birth_date:  $row['birth_date_iso'],
                phone:       $row['phone'],
                tax_code:    $row['tax_code'],
                email:       $row['email']
            );
        }
        return $arr;
    }
}