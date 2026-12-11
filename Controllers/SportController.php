<?php

namespace Amichiamoci\Controllers;

use Richie314\SimpleMvc\Controllers\Attributes\RequireLogin;
use Richie314\SimpleMvc\Http\StatusCode;

use Amichiamoci\Models\{
    Field,
    Edition,
    Message,
    MatchGame,
    Parish,
    Score,
    Settings,
    Sport,
    TournamentType,
    Tournament,
    User,
};

class SportController
extends Controller
{
    private function CanManageTournaments(): bool
    {
        return $this->User->Admin
            || Settings::Read($this->DB)['tournaments_enabled'];
    }

    private function TournamentManagementData(): array
    {
        $canManage = $this->CanManageTournaments();
        return [
            'can_manage_tournaments' => $canManage,
            'tournament_csrf_token' => $canManage ? $this->AccountToken() : null,
        ];
    }

    private function CheckTournamentManagement(?string $csrfToken): ?StatusCode
    {
        if (!$this->CanManageTournaments()) {
            return $this->NotAuthorized('La gestione dei tornei è riservata agli amministratori.');
        }
        if ($this->IsPost() && !$this->ValidAccountToken($csrfToken)) {
            return $this->BadRequest();
        }
        return null;
    }

    #[RequireLogin]
    public function fields(): StatusCode
    {
        return $this->Json(
            object: array_values(array: array_map(
                callback: function (Field $c): array {
                    return [
                        'id' => $c->Id,
                        'nome' => $c->Name,
                    ];
                },
                array: Field::All(connection: $this->DB),
            ))
        );
    }

    #[RequireLogin]
    public function campi(): StatusCode
    {
        return $this->Render(
            view: 'Sport/fields',
            title: 'Campi',
            data: [
                'fields' => Field::All($this->DB),
                'can_manage' => $this->CanManageTournaments(),
            ],
        );
    }

    #[RequireLogin]
    public function campo_edit(
        int|string|null $id = null,
        ?string $nome = null,
        ?string $indirizzo = null,
        ?string $latitudine = null,
        ?string $longitudine = null,
        ?string $hourly_cost = null,
        ?string $csrf_token = null,
    ): StatusCode {
        if (($denied = $this->CheckTournamentManagement($csrf_token)) !== null) {
            return $denied;
        }

        if ($id !== null) {
            $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false) {
                return $this->BadRequest();
            }
        }

        $campo = $id === null ? null : Field::ById($this->DB, $id);
        if ($id !== null && $campo === null) {
            return $this->NotFound();
        }

        if ($this->IsPost()) {
            if (trim($nome ?? '') === '' || mb_strlen(trim($nome)) > 128
                || trim($indirizzo ?? '') === '' || mb_strlen(trim($indirizzo)) > 256
                || !isset($latitudine, $longitudine)
            ) {
                return $this->BadRequest();
            }

            $latitudine = trim($latitudine);
            $longitudine = trim($longitudine);
            $lat = $latitudine === '' ? null : filter_var($latitudine, FILTER_VALIDATE_FLOAT);
            $lon = $longitudine === '' ? null : filter_var($longitudine, FILTER_VALIDATE_FLOAT);
            if (($lat === null) !== ($lon === null) || $lat === false || $lon === false
                || ($lat !== null && (abs($lat) > 90 || abs($lon) > 180))
            ) {
                return $this->BadRequest();
            }

            $rate = trim($hourly_cost ?? $campo?->hourly_cost ?? '');
            if ($rate !== '' && !preg_match('/^\d{1,7}(?:\.\d{1,2})?$/D', $rate)) {
                return $this->BadRequest();
            }
            Field::Save($this->DB, $id, trim($nome), trim($indirizzo), $lat, $lon, $rate === '' ? null : $rate);
            $this->Message(Message::Success(content: 'Campo salvato.'));
            return $this->RedirectWithStatus($this->PathPrefix . '/sport/campi', StatusCode::SeeOther);
        }

        return $this->Render(
            view: 'Sport/field-edit',
            title: $campo === null ? 'Nuovo campo' : 'Modifica campo',
            data: ['field' => $campo, 'csrf_token' => $this->AccountToken()],
        );
    }

    #[RequireLogin]
    public function index(?int $year = null): StatusCode
    {
        if (empty($year))
            $year = (int)date(format: 'Y');

        $tournaments = Tournament::FromYear(connection: $this->DB, year: $year);
        return $this->Render(
            view: 'Sport/tournaments',
            title: 'Lista tornei',
            data: $this->TournamentManagementData() + [
                'tournaments' => $tournaments,

                'year' => $year,
                'editions' => Edition::All(connection: $this->DB),
            ],
        );
    }

    #[RequireLogin]
    public function collisions(): StatusCode
    {
        assert($this->User instanceof User);
        return $this->Render(
            view: 'Sport/collisions',
            title: 'Conflitti partite',
            data: [
                'parishes' => Parish::All($this->DB),
                'selectedParish' => $this->User->Parish->Id,
                'currentYear' => (int)date('Y'),
                'editions' => Edition::All($this->DB),
                'areaMinutes' => Sport::PLANNING_MINUTES_BY_AREA,
            ],
        );
    }

    #[RequireLogin]
    public function collision_results(int $parish, string $durations, ?int $year = null): StatusCode
    {
        $minutes = json_decode($durations, true);
        $areas = array_keys(Sport::PLANNING_MINUTES_BY_AREA);
        if (!is_array($minutes) || count($minutes) !== count($areas) || !Parish::ById($this->DB, $parish)) {
            return $this->BadRequest();
        }
        foreach ($areas as $area) {
            $value = $minutes[$area] ?? null;
            if (!is_int($value) || $value < 1 || $value > 1440) {
                return $this->BadRequest();
            }
        }
        $lock = 'match-collisions-' . $this->User->Id;
        if (!(int)$this->DB->execute_query('SELECT GET_LOCK(?, 0)', [$lock])->fetch_column()) {
            return $this->Json([
                'message' => 'Ricerca già in corso.',
            ], statusCode: StatusCode::TooManyRequests);
        }
        try {
            $collisions = MatchGame::CollisionsForParish($this->DB, $parish, $year ?? (int)date('Y'), $minutes);
            $ids = array_values(array_unique(array_merge(array_column($collisions, 'first_id'), array_column($collisions, 'second_id'))));
            $buttons = [];
            $fieldNames = [];
            $P = $this->PathPrefix;
            foreach (MatchGame::CollisionMatchups($this->DB, $ids) as $match) {
                if ($match['field_id'] !== null) {
                    $fieldNames[$match['id']] = (new Field($match['field_id'], $match['field_name']))->normalizedName();
                }
                $match['icon'] = (new Sport(null, $match['sport_name'], $match['sport_area']))->getIcon();
                ob_start();
                require dirname(__DIR__) . '/Views/Sport/planning-teams.php';
                $buttons[$match['id']] = ob_get_clean();
            }
            foreach ($collisions as $index => $collision) {
                foreach (['first', 'second'] as $side) {
                    $id = $collision[$side . '_id'];
                    $collisions[$index][$side . '_button'] = $buttons[$id] ?? null;
                    $collisions[$index][$side . '_field'] = $fieldNames[$id] ?? null;
                }
            }
            return $this->Json($collisions);
        } finally {
            $this->DB->execute_query('SELECT RELEASE_LOCK(?)', [$lock]);
        }
    }

    #[RequireLogin]
    public function planning(?int $year = null, ?int $sport = null): StatusCode
    {
        $year ??= (int)date('Y');
        $sports = Sport::WithTournaments($this->DB, $year);
        if (!in_array($sport, array_column($sports, 'Id'), true)) {
            $sport = $sports[0]->Id ?? null;
        }

        return $this->Render(
            view: 'Sport/planning',
            title: 'Pianificazione tornei',
            data: [
                'year' => $year,
                'editions' => Edition::All($this->DB),
                'sports' => $sports,
                'sport' => $sport,
                'matches' => $sport === null ? [] : MatchGame::Planning($this->DB, $year, $sport),
            ],
        );
    }

    #[RequireLogin]
    public function rental_estimate(?int $year = null): StatusCode
    {
        $year ??= (int)date('Y');
        return $this->Render(
            view: 'Sport/rental-estimate',
            title: 'Preventivo affitto campi',
            data: [
                'year' => $year,
                'editions' => Edition::All($this->DB),
                'estimate' => Field::RentalEstimate($this->DB, $year),
            ],
        );
    }

    #[RequireLogin]
    public function field_availability(?string $date = null): StatusCode
    {
        $date ??= (new \DateTimeImmutable('today', new \DateTimeZone('Europe/Rome')))->format('Y-m-d');
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date) {
            return $this->BadRequest();
        }
        return $this->Render(
            view: 'Sport/field-availability',
            title: 'Disponibilità campi',
            data: [
                'selectedDate' => $date,
                'fields' => Field::All($this->DB),
                'matches' => MatchGame::Planning($this->DB, null, null),
            ],
        );
    }

    #[RequireLogin]
    public function tournament(?int $id = null): StatusCode
    {
        if (empty($id))
            return $this->BadRequest();
        
        $torneo = Tournament::ById(connection: $this->DB, id: $id);
        if ($torneo === null)
            return $this->NotFound();

        $partite = MatchGame::Torneo(connection: $this->DB, tournament_id: $torneo);
        return $this->Render(
            view: 'Sport/tournament',
            title: $torneo->Name,
            data: $this->TournamentManagementData() + [
                'tournament' => $torneo,
                'matches' => $partite,
                'editions' => Edition::All(connection: $this->DB),
                'fields' => Field::All(connection: $this->DB),
                'match_csrf_token' => $this->AccountToken(),
            ]
        );
    }

    #[RequireLogin]
    public function tournament_add_team(
        ?int $tournament = null,
        ?int $team = null,
        ?string $csrf_token = null,
    ): StatusCode
    {
        if (($denied = $this->CheckTournamentManagement($csrf_token)) !== null) {
            return $denied;
        }

        if (empty($tournament) || empty($team))
            return $this->BadRequest();

        if ($this->IsPost())
        {
            $res = Tournament::AddTeam(connection: $this->DB, tournament_id: $tournament, team_id: $team);
            if ($res) {
                $this->Message(message: Message::Success(content: 'Squadra iscritta correttamente al torneo'));
            } else {
                $this->Message(message: Message::Error(content: 'Non è stato possibile iscrivere la squadra al torneo'));
            }
        }

        return $this->tournament(id: $tournament);
    }

    #[RequireLogin]
    public function tournament_remove_team(
        ?int $tournament = null,
        ?int $team = null,
        ?string $csrf_token = null,
    ): StatusCode
    {
        if (($denied = $this->CheckTournamentManagement($csrf_token)) !== null) {
            return $denied;
        }

        if (empty($tournament) || empty($team))
            return $this->BadRequest();

        if ($this->IsPost())
        {
            $res = Tournament::RemoveTeam(connection: $this->DB, tournament_id: $tournament, team_id: $team);
            if ($res) {
                $this->Message(message: Message::Success(content: 'Squadra rimossa dal torneo'));
            } else {
                $this->Message(message: Message::Error(content: 'È avvenuto un errore'));
            }
        }

        return $this->tournament(id: $tournament);
    }

    #[RequireLogin]
    public function tournament_generate_calendar(
        ?int $id = null,
        bool $two_ways = false, 
        ?int $field = null,
        ?string $csrf_token = null,
    ): StatusCode
    {
        if (($denied = $this->CheckTournamentManagement($csrf_token)) !== null) {
            return $denied;
        }

        if (empty($id)) {
            return $this->BadRequest();
        }

        if (empty($field))
            $field = null;

        if ($this->IsPost())
        {
            $res = Tournament::GenerateCalendar(
                connection: $this->DB, 
                tournament_id: $id, 
                two_ways: $two_ways, 
                default_field: $field
            );

            if ($res) {
                $this->Message(message: Message::Success(content: 'Calendario generato'));
            } else {
                $this->Message(message: Message::Error(content: 'Non `e stato possibile generare il calendario'));
            }
        }
        
        return $this->tournament(id: $id);
    }

    #[RequireLogin]
    public function tournament_create(
        ?int $edition = null,
        ?int $sport = null,
        ?int $type = null,
        ?string $name = null,
        ?string $csrf_token = null,
    ): StatusCode
    {
        if (($denied = $this->CheckTournamentManagement($csrf_token)) !== null) {
            return $denied;
        }

        if ($this->IsPost())
        {
            if (empty($edition) || 
                empty($sport) || 
                empty($type) || 
                empty($name)
            )
                return $this->BadRequest();

            $id = Tournament::Create(
                connection: $this->DB, 
                sport_id: $sport, 
                name: $name, 
                type_id: $type, 
                edition_year: $edition
            );
            
            if ($id !== null)
            {
                $this->Message(message: Message::Success(
                    content: 'Torneo creato correttamente'));
                return $this->tournament(id: $id);
            }
            $this->Message(message: Message::Error(
                content: 'Non è stato possibile creare il torneo'));
        }

        return $this->Render(
            view: 'Sport/tournament_create',
            title: 'Nuovo torneo',
            data: [
                'editions' => Edition::All(connection: $this->DB),
                'sport' => Sport::All(connection: $this->DB),
                'tournament_types' => TournamentType::All(connection: $this->DB),
                'tournament_csrf_token' => $this->AccountToken(),
            ]
        );
    }

    #[RequireLogin(requireAdmin: true)]
    public function tournament_delete(
        ?int $id,
    ): StatusCode
    {
        if (!$this->IsPost()) {
            $this->PostRequired();
        }

        $tournament = Tournament::ById(connection: $this->DB, id: $id);
        if ($tournament === null)
            return $this->NotFound();

        if (Tournament::Delete(connection: $this->DB, id: $id)) {
            $this->Message(message: Message::Success(
                content: 'Torneo "'. $tournament->Name . '" correttamente cancellato'));
        } else {
            $this->Message(message: Message::Error(
                content: 'Non è stato possibile eliminare il torneo "' . $tournament->Name . '"'));
        }

        return $this->index();
    }

    #[RequireLogin]
    public function match_card(int $id): StatusCode
    {
        $match = MatchGame::ById($this->DB, $id);
        if ($match === null) {
            return $this->NotFound();
        }

        header('X-Frame-Options: SAMEORIGIN');
        return $this->Render(
            cutomLayout: dirname(__DIR__) . '/Views/Shared/MatchFrame.php',
            view: 'Shared/Match',
            title: 'Dettagli partita',
            data: [
                'match' => $match,
                'fields' => Field::All($this->DB),
                'match_csrf_token' => $this->AccountToken(),
            ],
        );
    }

    #[RequireLogin]
    public function matches(): StatusCode
    {
        $matches = MatchGame::Settimana(connection: $this->DB);
        $fields = Field::All(connection: $this->DB);

        return $this->Render(
            view: 'Sport/matches',
            title: 'Partite degli ultimi 7 giorni',
            data: [
                'matches' => $matches,
                'fields' => $fields,
                'match_csrf_token' => $this->AccountToken(),
            ]
        );
    }
    

    private function CheckMatchWrite(?string $csrfToken): ?StatusCode
    {
        if (!$this->IsPost()) {
            $this->PostRequired();
        }
        if (!$this->ValidAccountToken($csrfToken)) {
            return $this->Json(['message' => 'Richiesta non valida.'], statusCode: StatusCode::BadRequest);
        }
        return null;
    }

    #[RequireLogin]
    public function match_results(
        int|string|null $match_id = null,
        ?string $winner_team_id = null,
        ?string $csrf_token = null,
        ?string $return_calendar = null,
    ): StatusCode {
        $match_id = filter_var($match_id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
        if ($match_id === false) {
            return $this->BadRequest();
        }
        $partita = MatchGame::ById($this->DB, $match_id);
        if ($partita === null) {
            return $this->NotFound();
        }

        if ($this->IsPost()) {
            if (($denied = $this->CheckMatchWrite($csrf_token)) !== null) {
                return $denied;
            }
            if (!in_array($winner_team_id, ['0', (string)$partita->Home->Id, (string)$partita->Away->Id], true)) {
                return $this->BadRequest();
            }
            MatchGame::ImpostaTavolino($this->DB, $match_id, $winner_team_id === '0' ? null : (int)$winner_team_id);
            $calendar = $return_calendar === 'matches' ? '/sport/matches' : '/sport/tournament?id=' . $partita->TournamentId;
            return $this->RedirectWithStatus($this->PathPrefix . $calendar . '#match-' . $match_id, StatusCode::SeeOther);
        }

        return $this->Render(
            view: 'Sport/match_results',
            title: 'Segnapunti',
            data: [
                'match' => $partita,
                'match_csrf_token' => $this->AccountToken(),
            ],
            cutomLayout: dirname(__DIR__) . '/Views/Shared/ScoreboardLayout.php',
        );
    }

    #[RequireLogin]
    public function match_board_score(
        int|string|null $match_id = null,
        string $score_change = '',
        ?string $csrf_token = null,
    ): StatusCode {
        if (($denied = $this->CheckMatchWrite($csrf_token)) !== null) {
            return $denied;
        }

        $match_id = filter_var($match_id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
        $change = json_decode($score_change, true, 4);
        $position = $change['position'] ?? null;
        $scoreId = $change['score_id'] ?? null;
        $previous = $change['previous'] ?? null;
        $score = $change['score'] ?? null;
        $validPair = static fn(array $pair, string $pattern): bool => array_is_list($pair) && count($pair) === 2
            && is_string($pair[0]) && is_string($pair[1])
            && preg_match($pattern, $pair[0]) && preg_match($pattern, $pair[1]);

        if ($match_id === false || !is_int($position) || $position < 0 || !is_array($score) || !$validPair($score, '/^[0-9]{1,8}$/D')
            || ($scoreId !== null && (!is_int($scoreId) || $scoreId < 1))
            || (($scoreId === null) !== ($previous === null))
            || ($previous !== null && (!is_array($previous) || !$validPair($previous, '/^[0-9]{0,8}$/D')))) {
            return $this->Json(['message' => 'Richiesta non valida.'], statusCode: StatusCode::BadRequest);
        }
        $saved = Score::SalvaTabellone($this->DB, $match_id, $position, $scoreId, $previous, $score);
        if ($saved === null) {
            return $this->Json(['conflict' => true], statusCode: StatusCode::BadRequest);
        }
        return $this->Json(['result' => 'success', 'id' => $saved]);
    }

    #[RequireLogin]
    public function match_field(?int $match, string|int|null $field = null, ?string $csrf_token = null): StatusCode
    {
        if (($denied = $this->CheckMatchWrite($csrf_token)) !== null) {
            return $denied;
        }

        if (empty($match))
            return $this->Json(object: [
                'result' => 'fail',
                'message' => 'Partita non specificata',
            ], statusCode: StatusCode::BadGateway);

        if ($field === '') {
            $field = null;
        } elseif ($field !== null) {
            $field = filter_var($field, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
            if ($field === false || Field::ById($this->DB, $field) === null) {
                return $this->Json(['message' => 'Campo non valido.'], statusCode: StatusCode::BadRequest);
            }
        }

        if (!MatchGame::ImpostaCampo(connection: $this->DB, match_id: $match, field_id: $field))
            return $this->Json(object: [
                'result' => 'fail',
                'message' => 'Impossibile aggiornare il campo della partita specificata',
            ], statusCode: StatusCode::ServerError);

        return $this->Json(object: [
            'result' => 'success',
        ]);
    }

    #[RequireLogin]
    public function match_time(?int $match, ?string $time = null, ?string $csrf_token = null): StatusCode
    {
        if (($denied = $this->CheckMatchWrite($csrf_token)) !== null) {
            return $denied;
        }

        if (empty($match))
            return $this->Json(object: [
                'result' => 'fail',
                'message' => 'Partita non specificata',
            ], statusCode: StatusCode::BadRequest);

        if ($time === '') {
            $time = null;
        } elseif ($time !== null && !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9](?::[0-5][0-9])?$/D', $time)) {
            return $this->Json(['message' => 'Orario non valido.'], statusCode: StatusCode::BadRequest);
        }

        if (!MatchGame::ImpostaOrario(connection: $this->DB, match_id: $match, time: $time))
            return $this->Json(object: [
                'result' => 'fail',
                'message' => 'Impossibile aggiornare l\'orario della partita specificata',
            ], statusCode: StatusCode::ServerError);

        return $this->Json(object: [
            'result' => 'success',
        ]);
    }

    #[RequireLogin]
    public function match_date(?int $match, ?string $date = null, ?string $csrf_token = null): StatusCode
    {
        if (($denied = $this->CheckMatchWrite($csrf_token)) !== null) {
            return $denied;
        }

        if (empty($match)) 
            return $this->Json(object: [
                'result' => 'fail',
                'message' => 'Partita non specificata',
            ], statusCode: StatusCode::BadRequest);

        if ($date === '') {
            $date = null;
        } elseif ($date !== null && (!preg_match('/^([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})$/D', $date, $parts)
            || !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1]))) {
            return $this->Json(['message' => 'Data non valida.'], statusCode: StatusCode::BadRequest);
        }

        if (!MatchGame::ImpostaData(connection: $this->DB, match_id: $match, date: $date))
            return $this->Json(object: [
                'result' => 'fail',
                'message' => 'Impossibile aggiornare la data della partita specificata',
            ], statusCode: StatusCode::ServerError);

        return $this->Json(object: [
            'result' => 'success',
        ]);
    }

    #[RequireLogin(requireAdmin: true)]
    public function match_delete(?int $match): StatusCode
    {
        if (!$this->IsPost()) {
            $this->PostRequired();
        }

        if (empty($match))
            return $this->BadRequest();

        $partita = MatchGame::ById(connection: $this->DB, id: $match);
        if ($partita === null)
            return $this->NotFound();

        if (MatchGame::Delete(connection: $this->DB, id: $match))
        {
            $this->Message(message: Message::Success(content: 'Partita eliminata correttamente'));
        } else {
            $this->Message(message: Message::Error(content: 'Non è stato possibile eliminare la partita'));
        }

        return $this->tournament(id: $partita->TournamentId);
    }

    #[RequireLogin]
    public function match_add_score(?int $match, ?string $csrf_token = null): StatusCode
    {
        if (($denied = $this->CheckMatchWrite($csrf_token)) !== null) {
            return $denied;
        }

        if (empty($match))
            return $this->Json(object: [
                'result' => 'fail',
                'message' => 'Richiesta non valida',
            ], statusCode: StatusCode::BadRequest);

        $id = MatchGame::PunteggioVuoto(connection: $this->DB, match: $match);
        if (empty($id))
            return $this->Json(object: [
                'result' => 'fail',
                'message' => 'Impossibile aggiungere il nuovo punteggio al database',
            ], statusCode: StatusCode::ServerError);

        return $this->Json(object: [
            'result' => 'success',
            'id' => $id,
        ]);
    }

    #[RequireLogin]
    public function match_remove_score(?int $score, ?string $csrf_token = null): StatusCode
    {
        if (($denied = $this->CheckMatchWrite($csrf_token)) !== null) {
            return $denied;
        }

        if (empty($score))
            return $this->Json(object: [
                'result' => 'fail',
                'message' => 'Richiesta non valida',
            ], statusCode: StatusCode::BadRequest);

        $id = Score::Delete(connection: $this->DB, id: $score);
        if (empty($id))
            return $this->Json(object: [
                'result' => 'fail',
                'message' => 'Impossibile rimuovere il risultato',
            ], statusCode: StatusCode::ServerError);

        return $this->Json(object: [
            'result' => 'success',
        ]);
    }

    #[RequireLogin]
    public function match_edit_score(
        ?int $score, 
        ?string $home, 
        ?string $guest,
        ?string $csrf_token = null,
    ): StatusCode
    {
        if (($denied = $this->CheckMatchWrite($csrf_token)) !== null) {
            return $denied;
        }

        $home = trim($home ?? '');
        $guest = trim($guest ?? '');
        if (empty($score) || !preg_match('/^[0-9]{1,8}$/D', $home) || !preg_match('/^[0-9]{1,8}$/D', $guest))
            return $this->Json(object: [
                'result' => 'fail',
                'message' => 'Richiesta non valida',
            ], statusCode: StatusCode::BadRequest);

        if (!Score::Edit(connection: $this->DB, id: $score, home: $home, away: $guest))
            return $this->Json(object: [
                'result' => 'fail',
                'message' => 'Impossibile modificare il risultato',
            ], statusCode: StatusCode::ServerError);

        return $this->Json(object: [
            'result' => 'success',
        ]);
    }
}
