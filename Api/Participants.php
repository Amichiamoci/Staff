<?php

declare(strict_types=1);

namespace Amichiamoci\Api;

use DomainException;
use InvalidArgumentException;
use mysqli;
use mysqli_sql_exception;
use RuntimeException;
use Throwable;

use Amichiamoci\Models\{Person, Edition, EventParticipant, ShirtSize};

final class Participants
{
    private const PARTICIPANT_COLUMNS = '`personId`, `editionYear`, `parishId`, `shirtSize`, `guardianId`, `hasCertificate`';

    public static function CanAccess(string $personId): string
    {
        return "(CAST(LOWER(TRIM(a.`email`)) AS BINARY) = ? OR EXISTS (
            SELECT 1
            FROM `api_guardian_access` g
            WHERE g.`personId` = $personId AND g.`email` = ?
        ))";
    }

    public function __construct(private mysqli $db, private string $email)
    {
    }

    /** Returns the accessible profiles with their current registration, or null when unenrolled. */
    public function myData(): array
    {
        $registrations = array_column($this->participants(), null, 'personId');
        $people = $this->people();
        foreach ($people as $index => $person) {
            $people[$index]['participation'] = $registrations[$person['id']] ?? null;
        }
        return [
            'people' => $people,
        ];
    }

    /** Lists records linked to the verified email directly or through a current guardian link. */
    public function people(): array
    {
        $rows = $this->db->execute_query(
            'SELECT a.*
             FROM `api_people` a
             WHERE ' . self::CanAccess('a.`id`') . '
             ORDER BY a.`lastName`, a.`firstName`, a.`id`',
            [$this->email, $this->email],
        )->fetch_all(MYSQLI_ASSOC);
        return array_map(self::person(...), $rows);
    }

    /** Lists current registrations for people managed by the verified email. */
    public function participants(): array
    {
        $rows = $this->db->execute_query(
            'SELECT ' . self::PARTICIPANT_COLUMNS . '
             FROM `api_participants` a
             WHERE a.`year` = YEAR(CURRENT_DATE) AND ' . self::CanAccess('a.`personId`') . '
             ORDER BY a.`personId`',
            [$this->email, $this->email],
        )->fetch_all(MYSQLI_ASSOC);
        return array_map(self::participant(...), $rows);
    }

    /** Creates a profile for the verified email or updates an accessible profile while preserving its identity. */
    public function savePerson(
        string $firstName,
        string $lastName,
        string $birthDate,
        string $birthPlace,
        string $taxCode,
        int $documentTypeId,
        string $documentExpiry,
        ?int $id = null,
        ?string $phone = null,
        ?string $documentUri = null,
    ): array {
        foreach ([
            'firstName' => [$firstName, 128],
            'lastName' => [$lastName, 256],
            'birthPlace' => [$birthPlace, 256],
            'phone' => [$phone, 16],
            'taxCode' => [$taxCode, 64],
        ] as $field => [$value, $limit]) {
            if ($value !== null && (trim($value) === '' || mb_strlen($value) > $limit || preg_match('/\p{C}/u', $value) !== 0)) {
                $label = [
                    'firstName' => 'Il nome',
                    'lastName' => 'Il cognome',
                    'birthPlace' => 'Il luogo di nascita',
                    'phone' => 'Il numero di telefono',
                    'taxCode' => 'Il codice fiscale',
                ][$field];
                throw new InvalidArgumentException("$label deve contenere al massimo $limit caratteri.");
            }
        }
        foreach (['birthDate' => $birthDate, 'documentExpiry' => $documentExpiry] as $field => $value) {
            if (!preg_match('/\A([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})\z/', $value, $parts)
                || !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1])) {
                $label = $field === 'birthDate' ? 'La data di nascita' : 'La scadenza del documento';
                throw new InvalidArgumentException("$label deve essere una data valida nel formato AAAA-MM-GG.");
            }
        }
        $taxCode = strtoupper(trim($taxCode));
        if (!preg_match('/\A[A-Z0-9]{1,64}\z/', $taxCode) || $birthDate > date('Y-m-d')) {
            throw new InvalidArgumentException('Il codice fiscale o la data di nascita non sono validi.');
        }
        if ($id === null && ($documentUri === null || $documentUri === '')) {
            throw new InvalidArgumentException('È necessario specificare un documento per creare una scheda anagrafica.');
        }
        if (!$this->db->execute_query('SELECT 1
            FROM `document_type`
            WHERE `id` = ?', [$documentTypeId])->fetch_row()) {
            throw new InvalidArgumentException('Tipo di documento sconosciuto.');
        }

        $this->db->begin_transaction();
        try {
            $email = $this->email;
            $current = $id === null ? null : $this->lockPerson($id);
            if ($current !== null) {
                if (strtoupper($current['tax_code']) !== $taxCode) {
                    throw new InvalidArgumentException('Il codice fiscale della scheda anagrafica non può essere modificato.');
                }
                $email = $current['email'];
            }
            $saved = Person::CreateOrUpdate(
                connection:        $this->db,
                name:              trim($firstName),
                surname:           trim($lastName),
                birth_date:        $birthDate,
                birth_place:       trim($birthPlace),
                phone:             $phone === null ? null : trim($phone),
                email:             $email,
                tax_code:          $taxCode,
                document_type_id:  $documentTypeId,
                document_expiry:   $documentExpiry,
                document_path:     $documentUri,
                abort_if_existing: $id === null,
            );
            if ($saved === 0 || ($id !== null && $saved !== $id)) {
                throw new DomainException('Impossibile salvare la scheda anagrafica.');
            }
            $row = $this->db->execute_query(
                'SELECT *
                 FROM `api_people`
                 WHERE `id` = ?', [$saved],
            )->fetch_assoc();
            $result = self::person($row);
            $this->db->commit();
            return $result;
        } catch (Throwable $error) {
            $this->db->rollback();
            if ($error instanceof mysqli_sql_exception && $error->getCode() === 1062) {
                throw new DomainException('Impossibile salvare la scheda anagrafica.');
            }
            throw $error;
        }
    }

    /** Creates or updates a current registration while sign-ups are open. */
    public function saveParticipant(
        int $personId,
        int $editionYear,
        int $parishId,
        string $shirtSize,
        ?int $guardianId = null,
        ?string $certificateUri = null,
    ): array {
        $shirt = ShirtSize::tryFrom(trim($shirtSize));
        if ($shirt === null || mb_strlen($shirtSize) > 8 || preg_match('/\p{C}/u', $shirtSize) !== 0) {
            throw new InvalidArgumentException('Taglia della maglietta sconosciuta.');
        }

        $this->db->begin_transaction();
        try {
            $enabled = $this->db->query("SELECT `enabled`
                FROM `settings`
                WHERE `name` = 'participants_enabled'
                LOCK IN SHARE MODE")->fetch_row();
            $edition = Edition::Current($this->db);
            if (!$enabled || !(bool)$enabled[0] || $edition === null || $edition->Year !== $editionYear) {
                throw new DomainException('Le iscrizioni non sono aperte per l’edizione richiesta.');
            }
            $this->lockPerson($personId);
            if ($guardianId !== null && ($guardianId === $personId || !$this->db->execute_query(
                'SELECT 1
                 FROM `person`
                 WHERE `id` = ? AND CAST(LOWER(TRIM(`email`)) AS BINARY) = ?
                 LOCK IN SHARE MODE',
                [$guardianId, $this->email],
            )->fetch_row())) {
                throw new InvalidArgumentException('Scegli una scheda anagrafica diversa, collegata direttamente al tuo indirizzo email.');
            }
            if (!$this->db->execute_query('SELECT 1
                FROM `parish`
                WHERE `id` = ?', [$parishId])->fetch_row()) {
                throw new InvalidArgumentException('Parrocchia sconosciuta.');
            }

            // Locking the person serializes Web App submissions even for older editions with duplicate rows.
            $existing = $this->db->execute_query('SELECT 1
                FROM `event_participant`
                WHERE `edition_year` = ? AND `person_id` = ?
                FOR UPDATE', [$editionYear, $personId])->fetch_row();
            if ($existing === null) {
                if (!EventParticipant::Create($this->db, $personId, $guardianId, $certificateUri, $parishId, $shirt, $editionYear)) {
                    throw new RuntimeException('Impossibile creare la scheda di partecipazione.');
                }
            } else {
                $this->db->execute_query('UPDATE `event_participant`
                    SET `parish` = ?, `shirt_size` = ?, `guardian` = COALESCE(?, `guardian`),
                        `medical_certificate` = COALESCE(?, `medical_certificate`)
                    WHERE `edition_year` = ? AND `person_id` = ?',
                    [$parishId, $shirt->value, $guardianId, $certificateUri, $editionYear, $personId]);
            }
            $row = $this->db->execute_query('SELECT ' . self::PARTICIPANT_COLUMNS . '
                FROM `api_participants`
                WHERE `editionYear` = ? AND `personId` = ?', [$editionYear, $personId])->fetch_assoc();
            $result = self::participant($row);
            $this->db->commit();
            return $result;
        } catch (Throwable $error) {
            $this->db->rollback();
            throw $error;
        }
    }

    /** Replaces an accessible person’s registration while the scheduled event accepts entries. */
    public function registerEvent(int $event, int $person, int $attendees, ?string $needs): array
    {
        $needs = trim($needs ?? '');
        if ($attendees < 1 || $attendees > 2147483647 || strlen($needs) > 65535) {
            throw new InvalidArgumentException('Numero di persone o esigenze alimentari non validi.');
        }

        $needs = $needs === '' ? null : $needs;
        $this->db->begin_transaction();
        try {
            $this->lockPerson($person);
            $schedule = $this->db->execute_query('SELECT `edition_year`
                FROM `edition_event`
                WHERE `event_id` = ? AND `edition_year` = YEAR(CURRENT_DATE)
                FOR UPDATE', [$event])->fetch_row();
            // Recheck the deadline after acquiring the schedule lock.
            $this->db->execute_query('INSERT INTO `event_registration`
                (`event_id`, `edition_year`, `person_id`, `attendees`, `food_needs`)
                SELECT `event_id`, `edition_year`, ?, ?, ?
                FROM `edition_event`
                WHERE `event_id` = ? AND `edition_year` = ? AND `registration_label` IS NOT NULL AND `starts_at` > CURRENT_TIMESTAMP(6)
                ON DUPLICATE KEY UPDATE `attendees` = ?, `food_needs` = ?, `created_at` = CURRENT_TIMESTAMP(6)',
                [$person, $attendees, $needs, $event, $schedule[0] ?? null, $attendees, $needs]);
            if ($this->db->affected_rows === 0) {
                throw new DomainException('Iscrizioni chiuse per questo evento.');
            }
            $this->db->commit();
            return [
                'registered' => true,
            ];
        } catch (Throwable $error) {
            $this->db->rollback();
            throw $error;
        }
    }

    private function lockPerson(int $id): array
    {
        $person = $this->db->execute_query(
            'SELECT a.`email`, a.`tax_code`
             FROM `person` a
             WHERE a.`id` = ? AND ' . self::CanAccess('a.`id`') . '
             FOR UPDATE',
            [$id, $this->email, $this->email],
        )->fetch_assoc();
        if (!$person) {
            throw new DomainException('Questa scheda anagrafica non è disponibile.');
        }
        return $person;
    }

    private static function person(array $row): array
    {
        $row['hasDocument'] = (bool)$row['hasDocument'];
        return $row;
    }

    private static function participant(array $row): array
    {
        $row['hasCertificate'] = (bool)$row['hasCertificate'];
        return $row;
    }
}
