<?php

namespace Amichiamoci\Controllers;

use Richie314\SimpleMvc\Controllers\Attributes\RequireLogin;
use Richie314\SimpleMvc\Http\StatusCode;
use Richie314\SimpleVirtualFS\{UploadedFiles, Media, VirtualFilesystem};

use Amichiamoci\Models\{
    Person,
    PersonWithParticipation,
    Committee,
    Edition,
    Participant,
    Message,
    Parish,
    ParticipationIssue,
    ParishScore,
    Settings,
    CsiMembership,
    DocumentType,
    ShirtSize,
    User,
};
use Amichiamoci\Models\Templates\Person as PersonBase;
use Amichiamoci\Utils\{Authorization, Security};


class StaffController
extends Controller
{
    #[RequireLogin]
    public function index(?int $parish = null, ?int $year = null): StatusCode
    {
        assert($this->User instanceof User);
        $year = $year ?: (int)date('Y');
        $parish ??= $this->User->Parish->Id;
        $parishObject = Parish::ById($this->DB, $parish);
        if ($parishObject === null) {
            return $this->NotFound();
        }
        $settings = Settings::Read($this->DB);
        $participantsEnabled = $this->User->Admin || $settings['participants_enabled'];
        return $this->Render(
            view: 'Staff/index',
            title: 'Partecipanti',
            data: [
                'participants_enabled' => $participantsEnabled,
                'certificate_upload_enabled' => !$participantsEnabled,
                'teams_enabled' => $this->User->Admin || $settings['teams_enabled'],
                'participants' => PersonWithParticipation::FromParish($this->DB, $parish, $year),
                'parish_id' => $parish,
                'parish_name' => $parishObject->Name,
                'year' => $year,
                'parishes' => Parish::All($this->DB),
                'editions' => Edition::All($this->DB),
            ],
        );
    }

    #[RequireLogin]
    public function problems(?int $parish = null, ?int $year = null): StatusCode
    {
        assert($this->User instanceof User);
        $year = $year ?: (int)date('Y');
        $parish ??= $this->User->Parish->Id;
        $parishObject = Parish::ById($this->DB, $parish);
        if ($parishObject === null) {
            return $this->NotFound();
        }

        return $this->Render(
            view: 'Staff/problems',
            title: 'Problemi iscrizioni',
            data: [
                'teams_enabled' => $this->User->Admin || Settings::Read($this->DB)['teams_enabled'],
                'participant_issues' => ParticipationIssue::ByParish($this->DB, $year, $parish),
                'participant_count' => ParticipationIssue::EnrollmentCount($this->DB, $year, $parish),
                'parish_id' => $parish,
                'parish_name' => $parishObject->Name,
                'year' => $year,
                'parishes' => Parish::All($this->DB),
                'editions' => Edition::All($this->DB),
            ],
        );
    }

    #[RequireLogin(requireAdmin: true)]
    public function guardians(): StatusCode
    {
        assert($this->User instanceof User);
        return $this->Render(
            view: 'Staff/guardians',
            title: 'Tutori degli iscritti',
            data: [
                'participants' => Participant::GuardianReview($this->DB),
                'csrf_token' => $this->AccountToken(),
                'parish_id' => $this->User->Parish->Id,
                'year' => (int)date('Y'),
                'teams_enabled' => true,
            ],
        );
    }

    #[RequireLogin(requireAdmin: true)]
    public function link_guardian(
        ?int $year = null,
        ?int $person_id = null,
        ?int $guardian_id = null,
        ?string $csrf_token = null,
    ): StatusCode {
        if (!$this->IsPost()) {
            $this->PostRequired();
        }
        if (!$this->ValidAccountToken($csrf_token) || $year < 1 || $person_id < 1 || $guardian_id < 1) {
            return $this->Json([
                'error' => 'Richiesta non valida. Ricarica la pagina.',
            ], StatusCode::BadRequest);
        }

        if (!Participant::LinkGuardian($this->DB, $year, $person_id, $guardian_id)) {
            return $this->Json([
                'error' => 'Il suggerimento non è più valido. Ricarica la pagina.',
            ], StatusCode::BadRequest);
        }
        return $this->Json([
            'linked' => true,
        ]);
    }

    #[RequireLogin]
    public function anagrafiche(?int $year = null): StatusCode
    {
        $people = empty($year)
            ? PersonWithParticipation::All(connection: $this->DB)
            : PersonWithParticipation::FromYear(connection: $this->DB, year: $year);
        return $this->Render(
            view: 'Staff/people',
            title: empty($year) ? 'Tutte le anagrafiche' : 'Iscritti per il ' . $year,
            data: ['people' => $people],
        );
    }

    #[RequireLogin]
    public function csi(): StatusCode
    {
        return $this->Render(
            view: 'Staff/csi',
            title: 'Tesseramenti CSI',
            data: ['participants' => CsiMembership::All(connection: $this->DB)],
        );
    }

    #[RequireLogin]
    public function get_involved(
        ?int $edition = null,
        array $roles = [],
        ?string $t_shirt = null,
    ): StatusCode
    {
        $current_edition = Edition::Current(connection: $this->DB);
        if (!isset($current_edition) && !$this->User->Admin)
            return $this->BadRequest();

        if ($this->IsPost())
        {
            if (empty($edition) || empty($t_shirt))
                return $this->BadRequest();

            $res = User::Participate(
                connection: $this->DB,
                userId: $this->User->Id,
                year: $edition,
                shirtSize: $t_shirt,
                committees: $roles,
            );
            if ($res) {
                assert($this->User instanceof User);
                $this->User->LoadProfileData($this->DB);
                $this->User->PutAdditionalInSession();
                return $this->Redirect(url: $this->PathPrefix . '/');
            }

            $this->Message(message: Message::Error(content: 'Qualcosa non ha funzionato :/'));
        }
        return $this->Render(
            view: 'Staff/get-involved',
            title: 'Partecipa all\'edizione corrente',
            data: [
                'editions' => Edition::All(connection: $this->DB),
                'current_edition' => $current_edition,
                'shirt_sizes' => ShirtSize::All($this->DB),
                'committees' => Committee::All(connection: $this->DB),
            ]
        );
    }

    private function MergeUploads(array $uploads): ?string
    {
        $mimeTypes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'pdf' => 'application/pdf',
        ];
        $limit = (int)Security::LoadEnvironmentOrFromFile(var: 'FILE_MAX_SIZE', default: '10485760');
        $mime = new \finfo(FILEINFO_MIME_TYPE);
        $directory = sys_get_temp_dir() . '/staff-upload-' . bin2hex(random_bytes(16));
        if (!mkdir($directory, 0700)) {
            return null;
        }

        $staging = new VirtualFilesystem();
        $temporary = [];
        try {
            $staging->mountLocal('upload', $directory);
            $media = new Media($staging);
            $pdfs = [];
            foreach ($uploads as $index => $upload) {
                $extension = strtolower(pathinfo($upload['name'] ?? '', PATHINFO_EXTENSION));
                if ($upload['error'] !== UPLOAD_ERR_OK || ($upload['size'] ?? PHP_INT_MAX) > $limit
                    || !isset($mimeTypes[$extension]) || !is_uploaded_file($upload['tmp_name'])
                    || $mime->file($upload['tmp_name']) !== $mimeTypes[$extension]
                ) {
                    return null;
                }

                $source = "upload:///$index.$extension";
                $temporary[] = $source;
                $staging->saveUpload($upload, $source);
                if ($extension !== 'pdf') {
                    $pdf = "upload:///$index.pdf";
                    $temporary[] = $pdf;
                    $media->imagesToPdf([$source], $pdf);
                    $source = $pdf;
                }
                $pdfs[] = $source;
            }

            if (count($pdfs) === 1) {
                return $staging->read($pdfs[0]);
            }

            $merged = 'upload:///merged.pdf';
            $temporary[] = $merged;
            $media->mergePdfs($pdfs, $merged);
            return $staging->read($merged);
        } catch (\Throwable) {
            return null;
        } finally {
            foreach ($temporary as $uri) {
                $staging->delete($uri);
            }
            rmdir($directory);
        }
    }

    private function StoreMedia(string $path, #[\SensitiveParameter] string $content): string
    {
        $files = $this->Files();
        $drive = in_array('drive', array_column($files->listMounts(), 'scheme'), true);
        $uri = ($drive ? 'drive:///' : 'staff:///') . $path;
        $files->write($uri, $content);
        return $uri;
    }

    #[RequireLogin]
    public function new_anagrafica(
        // Required parameters
        string $nome = '',
        string $cognome = '',
        string $cf = '',
        int $doc_type = 1,
        string $doc_expires = '',
        string $email = '',
        string $compleanno = '',
        string $provenienza= '',

        // Optional arguements
        ?string $telefono = null,

        // Is editing?
        ?int $id = null,
        ?string $csrf_token = null,
    ): StatusCode
    {
        assert($this->User instanceof User);

        $types = DocumentType::All(connection: $this->DB);

        if ($this->IsPost())
        {
            if (!$this->ValidAccountToken($csrf_token))
                return $this->BadRequest();
            if (empty($nome) ||
                empty($cognome) ||
                empty($cf) ||
                empty($doc_expires) ||
                empty($email) ||
                empty($provenienza) ||
                empty($compleanno)
            )
                return $this->BadRequest();

            if (!empty($id) && Person::FromFiscalCode($this->DB, $cf)?->Id !== $id) {
                return $this->BadRequest('Il codice fiscale non corrisponde alla persona selezionata.');
            }

            $files = array_values(array_filter(UploadedFiles::fromField($_FILES['doc'] ?? null),
                static fn(array $file): bool => (int)$file['error'] !== UPLOAD_ERR_NO_FILE));
            $document = $files === [] ? null : $this->MergeUploads($files);
            if ($files !== [] && $document === null) {
                return $this->BadRequest('Carica soltanto immagini JPEG, PNG, WebP o PDF validi.');
            }
            if (empty($id) && $document === null) {
                return $this->BadRequest('Carica un documento di identità.');
            }

            $already_existed = false;
            $this->DB->begin_transaction();
            try {
                $record_id = Person::CreateOrUpdate(
                    connection: $this->DB,
                    name: $nome,
                    surname: $cognome,
                    birth_place: $provenienza,
                    birth_date: $compleanno,
                    phone: $telefono,
                    email: $email,
                    tax_code: $cf,

                    document_type_id: $doc_type,
                    document_expiry: $doc_expires,

                    already_existing: $already_existed,
                    allowAccountUpdate: $this->User->Admin,
                );
                if ($record_id > 0 && $document !== null) {
                    $path = $this->StoreMedia(
                        'documenti/documento_' . bin2hex(random_bytes(16)) . '.pdf',
                        $document,
                    );
                    Person::ReplaceDocumentPath($this->DB, $record_id, $path);
                }
                $this->DB->commit();
            } catch (\Throwable $exception) {
                $this->DB->rollback();
                return $this->InternalError(ex: $exception);
            }

            if (!empty($id))
            {
                // If we have edited a record (an id was provided with the request)

                if (empty($record_id))
                {
                    // Something has gone wrong: the procedure failed.
                    $this->Message(message: Message::Error(content: 'È avvenuto un errore'));
                    return $this->edit_anagrafica(id: $id);
                }

                if (!$already_existed || $record_id !== $id)
                {
                    // The procedure succeded but the cf was not pointing to this anagrafica
                    $this->Message(message: Message::Warn(
                        content: 'Anagrafica modificata, tuttavia i dati non sembrano essere allineati'
                    ));
                    return $this->edit_anagrafica(id: $id);
                }

                if ($this->User->Person->Id === $record_id) {
                    assert($this->User instanceof User);
                    if (!$this->User->LoadProfileData($this->DB)) {
                        return $this->InternalError();
                    }
                    $this->User->PutAdditionalInSession();
                }

                // All ok
                $this->Message(message: Message::Success(content: 'Dati correttamente modificati'));
                return $this->edit_anagrafica(id: $id);
            }

            // We have created a new record.
            if (!empty($record_id))
            {
                // Everything went ok
                return $this->Render(
                    view: 'Staff/person-created',
                    title: $nome . ' correttamente ' . ($already_existed ? 'modificato' : 'aggiunto'),
                    data: [
                        'id' => $record_id,
                        'name' => $nome,
                        'already_existed' => $already_existed,
                    ]
                );
            }

            // Something has gone wrong
            $this->Message(message: Message::Error(content: 'Non è stato possibile registrare i dati!'));
        }


        return $this->Render(
            view: 'Staff/person-form',
            title: 'Registra persona',
            data: [
                'document_types' => $types,
                'person' => null,
                'csrf_token' => $this->AccountToken(),
                'email' => $email,
            ]
        );
    }

    #[RequireLogin]
    public function edit_anagrafica(
        ?int $id = null
    ): StatusCode
    {
        if (!isset($id))
            return $this->BadRequest();

        $a = Person::ById(connection: $this->DB, id: $id);
        if (!isset($a))
            return $this->NotFound();

        $types = DocumentType::All(connection: $this->DB);

        return $this->Render(
            view: 'Staff/person-form',
            title: 'Modifica '. $a->Name,
            data: [
                'document_types' => $types,
                'person' => $a,
                'csrf_token' => $this->AccountToken(),
            ]
        );
    }

    #[RequireLogin]
    public function iscrivi(
        ?int $id = null, // Anagraphical id
        ?int $participant_year = null, // The original year identifies an existing participant.

        ?int $tutore = null,
        ?int $parrocchia = null,
        ?string $taglia = null,
        ?int $edizione = null,
        ?string $csrf_token = null,
    ): StatusCode
    {
        if (empty($id))
            return $this->BadRequest();

        assert($this->User instanceof User);
        $admin = $this->User->Admin;
        $certificateOnly = !$admin && !Settings::Read($this->DB)['participants_enabled'];
        if ($certificateOnly && (!$this->IsPost() || empty($participant_year))) {
            return $this->NotAuthorized('Le nuove iscrizioni sono riservate agli amministratori.');
        }

        $a = PersonBase::ById(connection: $this->DB, id: $id);
        if ($a === null)
            return $this->NotFound();

        if ($this->IsPost())
        {
            $shirt = ShirtSize::tryFrom($taglia ?? '');
            if (!$certificateOnly && (empty($parrocchia) || $shirt === null))
                return $this->BadRequest();

            $iscrizione = null;
            if (!empty($participant_year)) {
                if (!$admin && !$certificateOnly)
                    return $this->NotAuthorized();

                $iscrizione = Participant::ByKey($this->DB, $participant_year, $id);
                if ($iscrizione === null)
                    return $this->NotFound();

                if ($certificateOnly && !Authorization::CanAccessCertificate(
                    $this->User, $iscrizione->Parish
                )) {
                    return $this->NotAuthorized();
                }
                if ($certificateOnly && !$this->ValidAccountToken($csrf_token)) {
                    return $this->BadRequest();
                }
            }

            if ($iscrizione !== null) {
                $edizione = $iscrizione->Year;
            }
            $edizione ??= Edition::Current(connection: $this->DB)?->Year;
            if (!$edizione || Edition::FromYear($this->DB, $edizione) === null)
                return $this->NotFound();
            if ($iscrizione === null && Participant::Exists($this->DB, $id, $edizione)) {
                return $this->BadRequest('La persona partecipa già a questa edizione.');
            }

            //
            // Handle the submitted files
            //
            $files = array_values(array_filter(UploadedFiles::fromField($_FILES['certificato'] ?? null),
                static fn(array $file): bool => (int)$file['error'] !== UPLOAD_ERR_NO_FILE));
            if ($certificateOnly && $files === []) {
                return $this->BadRequest('Carica un certificato medico.');
            }
            $uploaded_file_path = null;
            if ($files !== []) {
                $edition = Edition::FromYear($this->DB, $edizione);
                if ($edition === null) {
                    return $this->NotFound();
                }

                $document = $this->MergeUploads($files);
                if ($document === null) {
                    return $this->BadRequest('Carica soltanto immagini JPEG, PNG, WebP o PDF validi.');
                }
                try {
                    $uploaded_file_path = $this->StoreMedia(
                        'certificati/' . $edition->Year . '_' . bin2hex(random_bytes(16)) . '.pdf',
                        $document,
                    );
                } catch (\Throwable $exception) {
                    return $this->InternalError(ex: $exception);
                }
            }

            //
            // Handle the submitted data
            //
            if ($certificateOnly) {
                try {
                    if (!Participant::UpdateCertificate($this->DB, $iscrizione->Year, $iscrizione->PersonId, $uploaded_file_path)) {
                        return $this->InternalError();
                    }
                } catch (\Throwable $exception) {
                    return $this->InternalError(ex: $exception);
                }

                return $this->RedirectWithStatus(
                    $this->PathPrefix . '/staff?parish=' . $iscrizione->Parish->Id,
                    StatusCode::SeeOther,
                );
            }

            if ($iscrizione !== null)
            {
                $iscrizione->Parish->Id = $parrocchia;
                $iscrizione->GuardianId = empty($tutore) ? null : $tutore;
                $iscrizione->ShirtSize = $shirt;
                $res = $iscrizione->Update(connection: $this->DB);

                if ($res && !empty($uploaded_file_path))
                {
                    if (!Participant::UpdateCertificate(
                        connection: $this->DB,
                        edition_year: $iscrizione->Year,
                        person_id: $iscrizione->PersonId,
                        medical_certificate: $uploaded_file_path)
                    ) {
                        $uploaded_file_path = null; // In order to show warning later
                    }
                }
            } else {
                // We are creating a participant
                $res = Participant::Create(
                    connection: $this->DB,
                    person_id: $id,
                    guardian_id: empty($tutore) ? null : $tutore,
                    medical_certificate: $uploaded_file_path,
                    parish_id: $parrocchia,
                    shirt_size: $shirt,
                    edition_year: $edizione,
                );
            }

            // How did the handling of the data go?
            if ($res)
            {
                if (!empty($uploaded_file_path)) {
                    $this->Message(message: Message::Success(
                        content: $a->Name . ' correttamente iscritto'));
                } else {
                    $this->Message(message: Message::Warn(
                        content: $a->Name . ' iscritto con RISERVA: aggiungere il certificato medico per completare l\'scrizione'));
                }
                return $this->index();
            }

            $this->Message(message: Message::Error(content: 'Errore durante l\'iscrizione'));
        }

        return $this->Render(
            view: 'Staff/participant-form',
            title: 'Iscrivi '. $a->Name . ' ' . $a->Surname,
            data: [
                'target' => $a,
                'shirt_sizes' => ShirtSize::All($this->DB),
                'parishes' => Parish::All(connection: $this->DB),
                'adults' => PersonBase::All(connection: $this->DB, filter: function (PersonBase $a): bool {
                    return $a->Age >= 18;
                }),
                'editions' => Edition::All(connection: $this->DB),

                'participant_year' => $participant_year,
                'guardian' => $tutore,
                'parish' => $parrocchia,
                'shirt_size' => $taglia,

                'suggested_guardian' => PersonWithParticipation::SuggestGuardian(connection: $this->DB, person_id: $a->Id),
            ]
        );
    }

    #[RequireLogin(requireAdmin: true)]
    public function delete_iscrizione(?int $year = null, ?int $person_id = null): StatusCode
    {
        if ($this->IsPost())
        {
            if (!$year || !$person_id)
                return $this->BadRequest();

            $target = Participant::ByKey($this->DB, $year, $person_id);
            if ($target === null)
                return $this->NotFound();

            if (Participant::Delete($this->DB, $year, $person_id)) {
                $this->Message(message: Message::Success(content: 'Iscrizione cancellata'));
            } else {
                $this->Message(message: Message::Error(content: 'Non è stato possibile cancellare l\'iscrizione'));
            }
        }

        return $this->anagrafiche();
    }

    #[RequireLogin]
    public function modifica_iscrizione(?int $year = null, ?int $person_id = null): StatusCode
    {
        if (empty($year) || empty($person_id))
            return $this->BadRequest();

        $iscrizione = Participant::ByKey($this->DB, $year, $person_id);
        if ($iscrizione === null)
            return $this->NotFound();

        if (!$this->User->Admin) {
            if (Settings::Read($this->DB)['participants_enabled'] || !Authorization::CanAccessCertificate(
                $this->User, $iscrizione->Parish
            )) {
                return $this->NotAuthorized();
            }

            $personId = $iscrizione->PersonId;
            if (empty($personId)) {
                return $this->NotFound();
            }

            return $this->Render(
                view: 'Staff/upload-certificate',
                title: 'Carica certificato medico',
                data: [
                    'year' => $iscrizione->Year,
                    'person_id' => $personId,
                    'csrf_token' => $this->AccountToken(),
                ],
            );
        }

        $a = PersonBase::ById(
            connection: $this->DB,
            id: $iscrizione->PersonId
        );
        // assert a !== null;

        return $this->Render(
            view: 'Staff/participant-form',
            title: 'Iscrivi '. $a->Name . ' ' . $a->Surname,
            data: [
                'target' => $a,
                'shirt_sizes' => ShirtSize::All($this->DB),
                'parishes' => Parish::All(connection: $this->DB),
                'adults' => PersonBase::All(connection: $this->DB, filter: function (PersonBase $a): bool {
                    return $a->Age >= 18;
                }),
                'editions' => Edition::All(connection: $this->DB),

                'participant_year' => $iscrizione->Year,
                'guardian' => $iscrizione->GuardianId,
                'parish' => $iscrizione->Parish->Id,
                'shirt_size' => $iscrizione->ShirtSize->value,
            ]
        );
    }

    #[RequireLogin]
    public function edizione(
        ?int $anno = null,
        ?string $motto = null,
        string $google_group = '',
        ?string $csrf_token = null,
    ): StatusCode
    {
        if ($this->IsPost() && $this->User->Admin)
        {
            if (!$this->ValidAccountToken($csrf_token)) {
                return $this->BadRequest('Richiesta non valida.');
            }
            if (empty($anno) || empty($motto))
                return $this->BadRequest();

            $google_group = strtolower(trim($google_group));
            if ($google_group !== '' && (strlen($google_group) > 254 || filter_var($google_group, FILTER_VALIDATE_EMAIL) === false)) {
                return $this->BadRequest('Indirizzo del gruppo Google non valido.');
            }
            $google_group = $google_group === '' ? null : $google_group;

            $existing = Edition::FromYear($this->DB, $anno);
            if ($existing !== null) {
                $this->Message(message: Message::Warn(content: "Edizione $anno già esistente: i dati sono stati sovrascritti"));
                $existing->Motto = $motto;
                $existing->GoogleGroup = $google_group;
                $existing->Update($this->DB);
            } else {
                $e = Edition::New(connection: $this->DB, year: $anno, motto: $motto, googleGroup: $google_group);
                if (!isset($e)) {
                    $this->Message(message: Message::Error(content: 'Impossibile creare edizione ' . $anno));
                } else {
                    $this->Message(message: Message::Success(content: 'Edizione creata correttamente'));
                }
            }
        }

        return $this->Render(
            view: 'Staff/editions',
            title: 'Edizioni di ' . SITE_NAME,
            data: [
                'editions' => Edition::All(connection: $this->DB),
                'csrf_token' => $this->AccountToken(),
            ]
        );
    }

    #[RequireLogin]
    public function group_addresses(?int $year = null): StatusCode
    {
        $editions = Edition::All($this->DB);
        // The navbar links no year, and the current one may not have an edition yet.
        $edition = $year
            ? Edition::FromYear($this->DB, $year)
            : Edition::Current($this->DB) ?? $editions[0] ?? null;
        if ($edition === null) {
            return $this->NotFound();
        }
        $addresses = Edition::GroupAddresses($this->DB, $edition->Year);
        return $this->Render(
            view: 'Staff/group-addresses',
            title: 'Indirizzi email ' . $edition->Year,
            data: [
                'year' => $edition->Year,
                'editions' => $editions,
                'contacts' => Edition::StaffContacts($this->DB, $edition->Year),
                'staff' => $addresses['staff'],
                'participants' => $this->User->Admin ? $addresses['participants'] : null,
            ],
        );
    }

    #[RequireLogin]
    public function t_shirts(?int $year = null): StatusCode
    {
        if (empty($year))
            $year = (int)date(format: 'Y');

        return $this->Render(
            view: 'Staff/t-shirts',
            title: 'Tutte le Maglie',
            data: [
                'year' => $year,
                'editions' => Edition::All(connection: $this->DB),

                'summary' => ShirtSize::List(
                    connection: $this->DB,
                    year: $year,
                    group: true,
                ),
                'full_list' => ShirtSize::List(
                    connection: $this->DB,
                    year: $year,
                ),
            ],
        );
    }

    #[RequireLogin]
    public function church_leaderboard(?int $year = null): StatusCode
    {
        if (empty($year))
            $year = (int)date(format: 'Y');

        return $this->Render(
            view: 'Staff/leaderboard',
            title: 'Classifica parrocchie',
            data: [
                'year' => $year,
                'editions' => Edition::All(connection: $this->DB),
                'standings' => ParishScore::All(connection: $this->DB, year: $year),
            ]
        );
    }

    #[RequireLogin(requireAdmin: true)]
    public function church_leaderboard_edit(
        ?int $edition,
        ?int $church,
        ?string $score,
    ): StatusCode
    {
        if (!$this->IsPost()) {
            $this->PostRequired();
        }

        if (!ParishScore::Insert(
            connection: $this->DB,
            edition_year: $edition,
            parish_id: $church,
            score: $score)
        ) {
            return $this->Json(object: [
                'message' => 'Non è stato possibile aggiornare il punteggio',
            ], statusCode: StatusCode::ServerError);
        }

        return $this->Json(object: [
            'message' => 'Punteggio inserito/modificato correttamente',
        ]);
    }
}
