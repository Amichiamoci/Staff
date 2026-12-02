<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use Richie314\SimpleMvc\Http\StatusCode;
use Richie314\SimpleMvc\Routers\Router;
use Richie314\SimpleVirtualFS\VirtualFilesystem;

use Amichiamoci\Api\{Participants, Login};
use Amichiamoci\Controllers\{ApiController, SportController};
use Amichiamoci\Models\Api\Token;
use Amichiamoci\Models\{MatchGame, Person, Score, Sport as SportModel, Team, Tournament, User};
use Amichiamoci\Utils\Database;

define('SITE_NAME', 'Portal test');

$db = new mysqli('127.0.0.1', 'root', '', getenv('MYSQL_DATABASE') ?: 'fixture', (int)$argv[1]);
Database::ConfigureConnection($db);
$schema = 'fixture_api_' . bin2hex(random_bytes(8));
$db->query("CREATE DATABASE `$schema`");
$db->select_db($schema);

$check = static function (bool $condition, string $description): void {
    if (!$condition) {
        throw new RuntimeException($description);
    }
};

try {
    foreach (preg_split('~^DELIMITER (?:;|//)\h*$~m', Database::GetSchema()) as $index => $sql) {
        if ($index % 2 === 0) {
            $db->multi_query($sql);
            while ($db->more_results()) {
                $db->next_result();
            }
        } else {
            foreach (preg_split('~//\h*$~m', trim($sql), flags: PREG_SPLIT_NO_EMPTY) as $statement) {
                if (trim($statement) !== '') {
                    $db->query($statement);
                }
            }
        }
    }

    $year = (int)date('Y');
    $email = 'participant@example.invalid';
    $otherEmail = 'another@example.invalid';
    $appToken = 'SyntheticAppToken';
    $db->execute_query("INSERT INTO api_token (name, `key`) VALUES ('Fixture', ?)", [$appToken]);
    $tokenId = $db->insert_id;
    $db->query("INSERT INTO `parish` (`name`) VALUES ('Fixture parish'), ('Second parish')");
    $db->query("UPDATE settings SET enabled = 1 WHERE name = 'participants_enabled'");
    $db->query("INSERT INTO `sport` (`name`, area) VALUES ('Fixture sport', 'Calcio')");
    foreach (['Unknown', 'calcio', 'Calcio '] as $area) {
        try {
            $db->execute_query('INSERT INTO `sport` (`name`, area) VALUES (?, ?)', ['Invalid fixture sport', $area]);
            throw new RuntimeException('The schema accepted an invalid sport area.');
        } catch (mysqli_sql_exception $error) {
            $check(in_array($error->getCode(), [3819, 4025], true), 'The sport area constraint must reject invalid values.');
        }
    }
    $db->query("INSERT INTO `team` (`name`, `parish`, `sport`, `edition_year`) VALUES ('Fixture home', 1, 1, $year), ('Fixture away', 2, 1, $year)");
    $db->query("INSERT INTO `tournament` (`edition_year`, `name`, `sport`, `tournament_type`) VALUES ($year, 'Fixture tournament', 1, 1)");
    $db->query("INSERT INTO `tournament_team` (`tournament`, `team`) VALUES (1, 1), (1, 2)");
    $db->query("INSERT INTO `field` (`name`, `address`, `location`) VALUES ('Fixture court', 'Example Street', POINT(12, 41))");
    $db->query("INSERT INTO `match` (`tournament`, `date`, `time`, `field`, `home_team`, `away_team`)
                VALUES (1, CURRENT_DATE, '17:00', 1, 1, 2), (1, NULL, NULL, NULL, 1, 2)");
    $db->query('UPDATE `match` SET `forfeit_winner_team` = 2 WHERE id = 2');
    $db->query("INSERT INTO `score` (`match`, home, guest) VALUES (1, '3', '1'), (1, '2', '0')");
    $db->query("INSERT INTO `parish_score` (`parish`, `edition_year`, `score`) VALUES (1, $year, '10')");

    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REMOTE_ADDR'] = '::1';
    $files = new VirtualFilesystem();
    $router = new Router(pathPrefix: '/staff', applicationInstallationPath: dirname(__DIR__));
    $router->AddController(ApiController::class, '/api');
    $router->SetDbConnection($db);
    $router->SetDefaultVariable('files', $files);
    $get = static function (string $path, StatusCode $status = StatusCode::Ok) use ($router, $check): array {
        ob_start();
        try {
            $actual = $router->Dispatch('/staff/api/' . $path);
            $route = strtok($path, '?');
            $check($actual === $status, "Unexpected API status {$actual->value} for $route.");
            return json_decode(ob_get_contents(), true, flags: JSON_THROW_ON_ERROR);
        } finally {
            ob_end_clean();
        }
    };

    $get('event', StatusCode::NotAuthorized);
    $_SERVER['HTTP_APP_BEARER'] = strtolower($appToken);
    $get('event', StatusCode::NotAuthorized);
    $_SERVER['HTTP_APP_BEARER'] = $appToken;
    $_SERVER['HTTP_X_FORWARDED_FOR'] = '192.0.2.20';
    $check($get('leaderboard')[0]['rankPosition'] === 1, 'Parish rankings must use integer ranks.');
    unset($_SERVER['HTTP_X_FORWARDED_FOR']);
    $usage = $db->execute_query('SELECT ip_address FROM api_usage WHERE token_id = ?', [$tokenId])->fetch_row();
    $check($usage === ['192.0.2.20'], 'API token activity must use the MVC client address.');
    $event = $get('event');
    $check($event['participantsOpen'] === true, 'New participants should be accepted.');
    $check($event['storage'] === ['sources' => ['app:///'], 'preferred' => 'app:///'], 'The empty mount list must prefer app storage.');
    $sport = [
        'id' => 1,
        'name' => 'Fixture sport',
        'area' => 'Calcio',
    ];
    $check($get('tournaments')[0]['sport'] === $sport, 'Tournaments must include the complete sport.');
    $check($get('tournaments')[0]['matchesWithResults'] === 2, 'Scores and forfeits must be counted once per match.');
    $standings = $get('tournament_standings?tournament_id=1');
    $check($standings[0]['sport'] === $sport, 'Ranked teams must include the complete sport.');
    $check(count($standings) === 2 && array_column($standings, 'matchesRemaining') === [0, 0],
        'Tournament standings must include both teams and treat forfeits as decided.');
    $check($event['fields'][0]['longitude'] === 12, 'Field coordinates must match the schedule.');
    $matches = $get('matches?team_id=2&tournament_id=1');
    $check($matches[0]['field'] === $event['fields'][0] && $matches[1]['field'] === null,
        'Matches must embed the venue and preserve unscheduled matches.');
    $check($matches[0]['homeTeam']['sport'] === $sport && $matches[0]['awayTeam']['sport'] === $sport,
        'Both sides must include the complete sport.');
    $check(count($matches) === 2 && count($matches[0]['scores']) === 2 && $matches[1]['fieldId'] === null && $matches[1]['forfeitWinnerTeamId'] === 2, 'Match results or scheduling data are incorrect.');
    $check($get('matches?team_id=3') === [], 'Match filters must return an empty list when there are no matches.');
    $get('matches?team_id=2.5', StatusCode::BadRequest);
    $get('matches?team_id=2147483648', StatusCode::BadRequest);
    $get('tournament_standings', StatusCode::BadRequest);
    $db->query('UPDATE `match` SET `date` = CURRENT_DATE - INTERVAL 1 DAY WHERE id = 2');
    $check($get('today_matches?parish_id=1') === [$matches[0]], 'Today must include the home parish and exclude earlier matches.');
    $check($get('today_matches?parish_id=2') === [$matches[0]], 'Today must include the away parish and preserve match scores.');
    $check($get('today_matches?parish_id=3') === [], 'An unrelated parish must get an empty list.');
    $get('today_matches', StatusCode::BadRequest);
    $db->query("SET timestamp = UNIX_TIMESTAMP(CONCAT(YEAR(CURRENT_DATE), '-10-10 12:00:00'))");
    $db->query("UPDATE `match`
        SET `date` = CURRENT_DATE, `time` = IF(`id` = 1, '11:00:00', '12:00:00')");
    $db->query("INSERT INTO `match` (`tournament`, `date`, `time`, `home_team`, `away_team`)
        VALUES (1, CURRENT_DATE, '10:59:59', 1, 2), (1, CURRENT_DATE, '12:10:00', 1, 2), (1, CURRENT_DATE, '12:10:01', 1, 2)");
    $live = $get('live_matches');
    $check(array_column($live, 'id') === [1, 4] && $live[0]['sportId'] === 1 && $live[0]['sportName'] === 'Fixture sport',
        'The live endpoint must include both window boundaries, exclude forfeits, and identify the sport.');
    $check(array_map(static fn(MatchGame $match): int => $match->Id, MatchGame::Live($db)) === [1, 4],
        'The dashboard and API must use the same live window.');
    $db->query('SET timestamp = DEFAULT');

    foreach (['people', 'save_person', 'participants', 'save_participant', 'save_participat', 'login'] as $path) {
        $response = $get($path, StatusCode::BadRequest);
        $check(($response['error'] ?? null) === 'Unsupported method for this route.', "$path must reject GET requests.");
    }

    $fixtureKey = random_bytes(32);
    $_ENV['VFS_DRIVE_BASE_KEY'] = base64_encode($fixtureKey);
    $_ENV['VFS_DRIVE_FOLDER_ID'] = 'EXAMPLE_FOLDER_ID';
    $files->mountLocal('drive', sys_get_temp_dir(), key: $fixtureKey);
    $storage = $get('event')['storage'];
    $check($storage === [
        'sources' => ['app:///', 'drive:///'],
        'preferred' => 'app:///',
    ], 'Storage must expose only the source list and preference.');
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['CONTENT_TYPE'] = 'application/x-www-form-urlencoded';
    $postRouter = new Router(pathPrefix: '/staff', applicationInstallationPath: dirname(__DIR__));
    $postRouter->AddController(ApiController::class, '/api');
    $postRouter->SetDbConnection($db);
    $postRouter->SetDefaultVariable('files', $files);
    $post = static function (string $path, array $fields, StatusCode $expected = StatusCode::Ok) use ($postRouter, $check): array {
        $_POST = $fields;
        ob_start();
        try {
            $status = $postRouter->Dispatch('/staff/api/' . $path);
            $check($status === $expected, "Unexpected API status {$status->value} for $path.");
            return json_decode(ob_get_contents(), true, flags: JSON_THROW_ON_ERROR);
        } finally {
            ob_end_clean();
            $_POST = [];
        }
    };
    $_SERVER['REQUEST_METHOD'] = 'GET';

    $login = static fn(string $identity, string $ip): array => $post('login', [
        'email' => $identity,
        'ipAddress' => $ip,
    ]);
    $session = $login($email, '192.0.2.10')['session'];
    $otherSession = $login($otherEmail, '192.0.2.10')['session'];
    $check(preg_match('/\A[a-f0-9]{64}\z/', $session) === 1, 'Login must return a URL-safe 256-bit session.');
    foreach (['my_data', 'my_teams', 'my_matches'] as $path) {
        $get($path, StatusCode::Forbidden);
        $get($path . '?session=invalid', StatusCode::Forbidden);
        $post($path, [
            'session' => $session,
        ], StatusCode::BadRequest);
    }
    $secondApp = Token::New($db, 'Second fixture application');
    $_SERVER['HTTP_APP_BEARER'] = $secondApp->Key;
    $get("my_data?session=$session", StatusCode::Forbidden);
    $_SERVER['HTTP_APP_BEARER'] = $appToken;

    $profile = [
        'session' => $session,
        'firstName' => 'Fixture',
        'lastName' => 'Participant',
        'birthDate' => '2000-04-05',
        'birthPlace' => 'Example City',
        'taxCode' => 'FIXTURE101',
        'documentTypeId' => 1,
        'documentExpiry' => '2030-04-05',
        'documentUri' => 'drive:///documenti/fixture storage reference',
    ];
    $person = $post('save_person', $profile);
    $id = $person['id'];
    $check($get("my_data?session=$session")['people'] === [$person + ['participation' => null]], 'Unenrolled profiles must be included.');
    $check($person['email'] === $email && $person['hasDocument'] === true, 'The profile must include its verified email and document status.');
    $storedDocument = $db->execute_query('SELECT `document`
        FROM `person`
        WHERE `id` = ?', [$id])->fetch_row()[0];
    $check($storedDocument === $profile['documentUri'], 'The API must store the supplied document reference as-is.');
    $post('save_person', array_replace($profile, ['session' => $otherSession]), StatusCode::Forbidden);
    $ward = $post('save_person', array_replace($profile, ['session' => $otherSession, 'taxCode' => 'FIXTUREWARD', 'lastName' => 'Ward']));

    unset($profile['documentUri']);
    $profile['id'] = $id;
    $profile['firstName'] = 'Updated';
    $updated = $post('save_person', $profile);
    $check($updated['hasDocument'] === true && $updated['firstName'] === 'Updated', 'An update must retain the document reference.');
    $post('save_person', array_replace($profile, ['session' => $otherSession]), StatusCode::Forbidden);

    $participantFields = [
        'session' => $session, 'personId' => $id, 'editionYear' => $year, 'parishId' => 1, 'shirtSize' => 'M',
        'certificateUri' => 'app:///certificati/fixture storage reference',
    ];
    $participant = $post('save_participant', $participantFields);
    $storedCertificate = $db->execute_query('SELECT `medical_certificate`
        FROM `event_participant`
        WHERE `edition_year` = ? AND `person_id` = ?', [$participant['editionYear'], $participant['personId']])->fetch_row()[0];
    $check($storedCertificate === $participantFields['certificateUri'], 'The API must store the supplied certificate reference as-is.');
    unset($participantFields['certificateUri']);
    $check($participant['hasCertificate'] === true && $post('save_participant', $participantFields) === $participant,
        'Retrying a participant must preserve its ID and certificate.');
    $check($post('participants', [
        'session' => $session,
    ]) === [$participant], 'The participants endpoint must return the saved record.');

    $registration = new Participants($db, $email);
    $other = new Participants($db, $otherEmail);
    $check(!array_key_exists('documentNumber', $registration->people()[0]), 'API profile reads must omit document numbers.');
    $check($other->participants() === [], 'An unrelated email must not see the participant.');
    $db->execute_query('INSERT INTO `team_participant` (`team`, `edition_year`, `person_id`)
        VALUES (2, ?, ?)', [$participant['editionYear'], $participant['personId']]);
    $team = [
        'teamId' => 2,
        'teamName' => 'Fixture away',
        'parishId' => 2,
        'sportId' => 1,
        'sport' => $sport,
    ];
    $check($get('teams?parish_id=2') === [$team], 'Parish results must contain only public team fields.');
    $check(array_column($get('teams?tournament_id=1'), 'teamId') === [2, 1], 'Both tournament teams must be listed.');
    $check($get('teams?tournament_id=2') === [], 'Unrelated tournaments must have no teams.');
    $check($get("my_teams?session=$session") === [$team], 'Personal teams must omit membership details.');
    $check($get("my_matches?session=$session") === $get('matches?team_id=2'), 'Personal matches must include results.');
    $check($get("my_matches?session=$otherSession") === [], 'Unrelated profiles must have no personal matches.');
    $check($get('parish_matches?parish_id=2') === $get('matches?team_id=2'), 'Parish matches must include all dates.');
    $post('save_participat', array_replace($participantFields, ['session' => $otherSession]), StatusCode::Forbidden);

    $wardRegistration = $post('save_participant', array_replace($participantFields, ['session' => $otherSession, 'personId' => $ward['id']]));
    $db->execute_query('UPDATE `event_participant`
        SET `guardian` = ?
        WHERE `edition_year` = ? AND `person_id` = ?', [$id, $wardRegistration['editionYear'], $wardRegistration['personId']]);
    $check(array_column($registration->people(), 'id') === [$id, $ward['id']], 'A current guardian must be able to discover the linked profile.');
    $check(count($registration->participants()) === 2, 'Current guardian-linked registrations must be readable.');

    $db->query("UPDATE settings SET enabled = 0 WHERE name = 'participants_enabled'");
    $check($registration->participants()[0] === $participant, 'Participant records must remain readable when new participants are disabled.');
    $post('save_participant', $participantFields, StatusCode::Forbidden);

    $indexes = [];
    foreach ($db->query('SHOW INDEX FROM `web_app_login`')->fetch_all(MYSQLI_ASSOC) as $index) {
        $indexes[$index['Key_name']][(int)$index['Seq_in_index']] = $index['Column_name'];
    }
    $check(array_values($indexes['PRIMARY']) === ['session_hash']
        && array_values($indexes['web_app_login_logged_at']) === ['logged_at']
        && array_values($indexes['web_app_login_email']) === ['email'],
        'The Web App login table must use the session key and separate timestamp and email indexes.');

    $data = $get("my_data?session=$session");
    $check(array_column($data['people'], 'id') === [$id, $ward['id']]
        && array_column($data['people'], 'participation') === $registration->participants(), 'Each accessible profile must carry its own registration.');
    $repeat = $login($email, '192.0.2.10');
    $check($repeat['session'] !== $session && $repeat['people'] === $data['people']
        && array_keys($data) === ['people'], 'Each login must issue a fresh session alongside the personal data.');
    $db->execute_query("INSERT INTO `user` (email, password, is_admin, person_id, parish) VALUES ('synthetic-admin@demo.amichiamoci.it', 'unused', 1, ?, 1)", [$id]);
    $adminId = $db->insert_id;
    $check($login($email, '2001:db8::123')['people'] === $data['people'], 'Admin accounts must receive the same profile response.');
    $db->execute_query('UPDATE `user` SET is_blocked = 1 WHERE id = ?', [$adminId]);
    $check($login($email, '192.0.2.11')['people'] === $data['people'], 'Portal account status must not affect the profile response.');
    $check($login('unlinked@demo.amichiamoci.it', '192.0.2.12')['people'] === [], 'An unlinked email must receive an empty profile list.');

    $logins = Login::recent($db, 0, 2);
    $check(count($logins) === 2 && $logins[0]['person_id'] === null && $logins[1]['person_id'] === $id, 'The log must include unlinked emails and resolve matching profiles.');
    $older = Login::recent($db, 2, 2);
    $check($older[0]['ip_address'] === '2001:db8::123' && $older[0]['token_id'] === $tokenId && $older[0]['logged_at'] !== '', 'The log must preserve IPv6, token identity, and timestamp when paging.');

    $db->query('SET timestamp = UNIX_TIMESTAMP(CURRENT_TIMESTAMP)');
    $ageSession = static function (int $microseconds) use ($db, $session): void {
        $db->execute_query("UPDATE `web_app_login`
            SET `logged_at` = CURRENT_TIMESTAMP(6) - INTERVAL 31 DAY + INTERVAL ? MICROSECOND
            WHERE `session_hash` = ?", [$microseconds, hash('sha256', $session, true)]);
    };
    $ageSession(1);
    $check($get("my_data?session=$session") === $data, 'A session remains valid until its expiry instant.');
    $ageSession(0);
    $get("my_data?session=$session", StatusCode::Forbidden);
    $post('save_person', $profile, StatusCode::Forbidden);
    $db->query('SET timestamp = DEFAULT');

    $router->SetUser(new User($adminId, 'synthetic-admin@demo.amichiamoci.it', time(), admin: true));
    $router->SetDefaultVariable('api_routes_enabled', true);
    $render = static function (string $path) use ($router, $check): string {
        ob_start();
        try {
            $check($router->Dispatch($path) === StatusCode::Ok, 'The administrator page did not render.');
            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    };
    $html = $render('/staff/api/logins?page=2');
    $check(str_contains($html, 'Accessi più recenti') && str_contains($html, 'btn btn-outline-primary'),
        'The log pagination must use the primary navigation style.');
    $html = $render('/staff/api/logins');
    $check(str_contains($html, "/staff/staff/edit_anagrafica?id=$id")
        && str_contains($html, 'infobyip.com/ip-2001%3Adb8%3A%3A123.html')
        && str_contains($html, 'unlinked@demo.amichiamoci.it') && !str_contains($html, $appToken),
        'The administrator log must link profiles and IP lookups while keeping token secrets out of the page.');
    $html = $render('/staff/api/admin');
    $check(substr_count($html, 'href="/staff/api/logins"') === 2
        && str_contains($html, 'action="/staff/api/delete_token"')
        && str_contains($html, 'name="token_name"')
        && !str_contains($html, $appToken),
        'The token page must link the log from its header and navbar and retain both token actions.');

    $profiles = $post('people?session=invalid', [
        'session' => $repeat['session'],
    ]);
    $check(in_array($id, array_column($profiles, 'id'), true), 'POST must bind form body fields instead of query fields.');

    $router->AddController(SportController::class, '/sport');
    $postRouter->AddController(SportController::class, '/sport');
    $postRouter->SetUser(new User($adminId, 'synthetic-admin@demo.amichiamoci.it', time(), admin: true));
    $writeMatch = static function (string $action, array $fields, StatusCode $expected) use ($postRouter, $check): void {
        $_POST = $fields;
        ob_start();
        try {
            $check($postRouter->Dispatch('/staff/sport/' . $action) === $expected, "Unexpected status for $action.");
        } finally {
            ob_end_clean();
            $_POST = [];
        }
    };

    $matchSport = MatchGame::ById($db, 1)->getSport();
    $check($matchSport->Area === 'Calcio' && $matchSport->getIcon() === '⚽'
        && SportModel::All($db)[0]->Area === 'Calcio'
        && SportModel::ById($db, 1)?->Area === 'Calcio'
        && Team::ById($db, 1)?->Sport->Area === 'Calcio'
        && Tournament::ById($db, 1)?->Sport->Area === 'Calcio',
        'Sport area must be hydrated on sport, team, tournament, and match reads.');
    $board = $render('/staff/sport/match_results?match_id=1');
    $check(str_contains($board, 'id="scoreboard"') && str_contains($board, '⚽'), 'Football scoring must be available even with a customized sport name.');
    $check(!str_contains($board, 'name="winner_team_id"'), 'Forfeit entry must only be available from the match card.');
    $check(str_contains($board, 'id="scoreboard-view"')
        && str_contains($board, 'data-bs-theme="dark"')
        && str_contains($board, '/images/banner.png')
        && !str_contains($board, 'id="portal-header"')
        && substr_count($board, 'data-board-step="1"') === 2
        && !str_contains($board, '+1'),
        'The minimal dark scoreboard must use the two score cards to add one point.');
    $boardDocument = Dom\HTMLDocument::createFromString($board, LIBXML_NOERROR);
    $boardDate = new DateTimeImmutable('now', new DateTimeZone('Europe/Rome'));
    $check($boardDocument->querySelector('#scoreboard header time')?->getAttribute('datetime') === $boardDate->format('Y-m-d')
        && str_contains($boardDocument->querySelector('#scoreboard header')->textContent, 'Fixture sport')
        && str_contains($boardDocument->querySelector('#scoreboard footer')->textContent, MatchGame::ById($db, 1)->Field->Name),
        'The scoreboard must show its sport and current date by the logo and its field in the footer.');
    $member = new User(200, 'Fixture member', time());
    $member->Person = new Person(201, 'Fixture', 'Member', 30);
    $member->Parish = new \Amichiamoci\Models\Parish(1, 'Fixture parish');
    foreach ([$router, $postRouter] as $sportRouter) {
        $sportRouter->SetUser($member);
    }

    $db->query('UPDATE `match` SET `date` = CURRENT_DATE WHERE `id` = 1');
    $db->query('UPDATE `match` SET `date` = NULL WHERE `id` = 3');
    $db->query('UPDATE `match` SET `date` = CURRENT_DATE + INTERVAL 1 DAY WHERE `id` = 4');
    $db->query('UPDATE `match` SET `date` = CURRENT_DATE - INTERVAL 1 DAY WHERE `id` IN (2, 5)');
    $db->query("INSERT INTO `match` (`tournament`, `date`, `home_team`, `away_team`)
        VALUES (1, CURRENT_DATE - INTERVAL 2 DAY, 1, 2)");
    $blankScoreMatch = $db->insert_id;
    MatchGame::PunteggioVuoto($db, $blankScoreMatch);
    $staffCalendar = $render('/staff/sport/tournament?id=1');
    $calendarDocument = Dom\HTMLDocument::createFromString($staffCalendar, LIBXML_NOERROR);
    $todayCard = $calendarDocument->getElementById('match-1');
    $warningByMatch = [
        1 => false,
        2 => false,
        3 => false,
        4 => false,
        5 => true,
        $blankScoreMatch => true,
    ];
    foreach ($warningByMatch as $fixtureMatch => $warn) {
        $fixtureCard = $calendarDocument->getElementById('match-' . $fixtureMatch);
        $check($fixtureCard !== null && $fixtureCard->classList->contains('border-warning') === $warn,
            "Incorrect missing-result warning on match $fixtureMatch.");
    }
    $check($todayCard?->querySelector('header strong + .match-forfeit-trigger') !== null
        && $todayCard->querySelector('header + a.w-100[data-board-open]:not([hidden])')?->textContent !== null
        && trim($todayCard->querySelector('[data-board-open]')->textContent) === 'Segnapunti'
        && $todayCard->querySelector('[data-board-template]') !== null,
        'Today’s match must have a full-width Segnapunti link, preloaded content, and the forfeit action beside the sport.');
    foreach ([3, 4] as $otherMatch) {
        $otherCard = $calendarDocument->getElementById('match-' . $otherMatch);
        $check($otherCard !== null && $otherCard->querySelector('[data-board-open]:not([hidden]), [data-board-template]') === null,
            'Unscheduled and future matches must not show or preload Segnapunti.');
    }
    $check(str_contains($staffCalendar, 'class="form-control match-date-selector"')
        && str_contains($staffCalendar, '/sport/match_results?match_id=1')
        && str_contains($staffCalendar, 'data-board-open')
        && str_contains($staffCalendar, 'aria-controls="match-forfeit-1"')
        && str_contains($staffCalendar, 'id="match-forfeit-1"')
        && str_contains($staffCalendar, 'action="/staff/sport/match_results"')
        && preg_match('/data-single-result\s+disabled/', $staffCalendar)
        && !str_contains($staffCalendar, 'action="/staff/sport/match_delete"'),
        'Users must have match editing controls while the delete action remains administrator-only.');
    $check(str_contains($render('/staff/sport/match_results?match_id=1'), 'id="scoreboard"'), 'A user must be able to operate the scoreboard.');
    $award = ['match_id' => '1', 'winner_team_id' => '2', 'csrf_token' => $_SESSION['account_csrf_token']];
    $schedule = ['match' => '3', 'csrf_token' => $award['csrf_token']];
    $writeMatch('match_date', $schedule + ['date' => '2026-12-01'], StatusCode::Ok);
    $writeMatch('match_time', $schedule + ['time' => '09:00'], StatusCode::Ok);
    $writeMatch('match_field', $schedule + ['field' => '1'], StatusCode::Ok);
    $writeMatch('match_add_score', $schedule, StatusCode::Ok);
    $scoreId = MatchGame::ById($db, 3)->Scores[0]->Id;
    $manualScore = ['score' => (string)$scoreId, 'csrf_token' => $award['csrf_token']];
    $writeMatch('match_edit_score', $manualScore + ['home' => '1', 'guest' => '2'], StatusCode::Ok);
    $writeMatch('match_remove_score', $manualScore, StatusCode::Ok);
    $rescheduled = MatchGame::ById($db, 3);
    $check($rescheduled->Date === '2026-12-01' && $rescheduled->Time === '09:00:00'
        && $rescheduled->Field?->Id === 1 && $rescheduled->Scores === [], 'Staff match changes must persist.');
    $writeMatch('match_results', array_replace($award, ['csrf_token' => 'wrong']), StatusCode::BadRequest);
    $writeMatch('match_results', array_replace($award, ['winner_team_id' => '99']), StatusCode::BadRequest);
    $writeMatch('match_results', $award, StatusCode::SeeOther);
    $forfeit = MatchGame::ById($db, 1);
    $check($forfeit->SquadraVincitriceATavolino()?->Id === 2 && $forfeit->Scores === [], 'An awarded forfeit must hide the normal scores.');
    $awardPage = $render('/staff/sport/match_results?match_id=1');
    $check(str_contains($awardPage, 'Partita assegnata a tavolino.') && !str_contains($awardPage, 'id="scoreboard"'), 'The scoreboard URL for a forfeited match must hide score entry.');
    $check(array_column($get('matches'), 'scores', 'id')[1] === [], 'An awarded forfeit must also hide the normal scores in the API.');
    $check(!Score::SalvaTabellone($db, 1, 0, 1, ['3', '1'], ['4', '1'])
        && !Score::Edit($db, 1, '4', '1') && !Score::Delete($db, 1) && MatchGame::PunteggioVuoto($db, 1) === null,
        'Score writes from stale pages must leave awarded matches untouched.');
    $writeMatch('match_results', array_replace($award, ['winner_team_id' => '0']), StatusCode::SeeOther);
    $check(count(MatchGame::ById($db, 1)->Scores) === 2, 'Revoking the award must restore the original scores.');

    $db->query("INSERT INTO `sport` (`name`, `area`) VALUES ('Fixture basketball', 'Basket')");
    $db->execute_query("UPDATE `tournament` SET `sport` = ? WHERE `id` = 1", [$db->insert_id]);
    $check(preg_match('/data-single-result\s+disabled/', $render('/staff/sport/tournament?id=1')) === 1,
        'Basketball match cards must disable adding a second result.');

    $db->query("INSERT INTO `sport` (`name`, `area`) VALUES ('Fixture volleyball', 'Pallavolo')");
    $volleyball = $db->insert_id;
    $db->execute_query("UPDATE `tournament` SET `sport` = ? WHERE `id` = 1", [$volleyball]);
    $volleyballCalendar = $render('/staff/sport/tournament?id=1');
    $check(str_contains($volleyballCalendar, 'match-result-add') && !str_contains($volleyballCalendar, 'data-single-result'),
        'Volleyball match cards must allow multiple results.');
    $writeMatch('match_board_score', [
        'match_id' => '1',
        'score_change' => json_encode(['position' => 1, 'score_id' => 2, 'previous' => ['2', '0'], 'score' => ['2', '25']]),
        'csrf_token' => $award['csrf_token'],
    ], StatusCode::Ok);
    $check(Score::SalvaTabellone($db, 1, 2, null, null, ['1', '0'])
        && Score::SalvaTabellone($db, 1, 2, null, null, ['1', '0'])
        && !Score::SalvaTabellone($db, 1, 2, null, null, ['0', '1'])
        && !Score::SalvaTabellone($db, 1, 2, 2, ['1', '0'], ['2', '0']),
        'Retries must be idempotent and stale writes must fail.');
    $scores = array_map('strval', MatchGame::ById($db, 1)->Scores);
    $check($scores === ['3 - 1', '2 - 25', '1 - 0'], 'Volleyball scoring must preserve all sets in order.');

    $check(Token::Delete($db, $tokenId), 'The fixture token could not be revoked.');
    $get('event', StatusCode::NotAuthorized);
    $afterRevocation = Login::recent($db, 0, 1)[0];
    $check($afterRevocation['token_id'] === $tokenId && $afterRevocation['token_name'] === null, 'Revocation must preserve login history.');
} finally {
    $db->query("DROP DATABASE `$schema`");
}

echo "API checks passed.\n";
