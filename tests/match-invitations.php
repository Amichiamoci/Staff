<?php

declare(strict_types=1);

use Google\Client as GoogleClient;
use Google\Service\Exception as GoogleException;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\{HandlerStack, Middleware};
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use Psr\Http\Message\RequestInterface;

use Amichiamoci\Models\{Field, InvitationSummary, MatchGame, Participant, ShirtSize};
use Amichiamoci\Utils\{EventCalendar, MatchInvitations};

require __DIR__ . '/fixture.php';

$db = fixtureDatabase((int)$argv[1]);
$year = (int)date('Y');

// Two teams share a player and two players share an address.
$players = [];
foreach (['home', 'shared', 'away', 'away', 'bad', 'late'] as $name) {
    $players[] = $person = fixturePerson($db, "$name@example.invalid");
    check(Participant::Create($db, $person, null, null, 1, ShirtSize::M, $year), 'Enrollment failed.');
}
$db->execute_query('UPDATE `person` SET `email` = ? WHERE `id` = ?', [' AWAY@example.invalid ', $players[3]]);
$db->execute_query('UPDATE `person` SET `email` = ? WHERE `id` = ?', ['not an address', $players[4]]);
$db->query("INSERT INTO `sport` (`name`, `area`) VALUES ('Calcio a 5', 'Calcio')");
$sport = (int)$db->insert_id;
Field::Save($db, null, 'Campo', 'Via Fixture', 43.5, 10.5);
$field = (int)$db->insert_id;
$teams = [];
foreach (['Home', 'Away', 'Empty', 'Empty too'] as $name) {
    $db->execute_query('INSERT INTO `team` (`name`, `parish`, `sport`, `edition_year`)
        VALUES (?, 1, ?, ?)', [$name, $sport, $year]);
    $teams[] = (int)$db->insert_id;
}
$enroll = static fn(int $team, int $person) => $db->execute_query('INSERT INTO `team_participant` (`team`, `edition_year`, `person_id`)
    VALUES (?, ?, ?)', [$team, $year, $person]);
foreach ([[0, 0], [0, 1], [1, 1], [1, 2], [1, 3], [1, 4]] as [$team, $player]) {
    $enroll($teams[$team], $players[$player]);
}
$db->execute_query('INSERT INTO `tournament` (`edition_year`, `name`, `sport`, `tournament_type`)
    VALUES (?, ?, ?, 1)', [$year, 'Torneo', $sport]);
$tournament = (int)$db->insert_id;
$schedule = static function (string $offset, int $home = 0, int $away = 1) use ($db, $tournament, $field, $teams): int {
    $db->execute_query("INSERT INTO `match` (`tournament`, `date`, `time`, `field`, `home_team`, `away_team`)
        VALUES (?, DATE(CURRENT_TIMESTAMP + INTERVAL $offset), TIME(CURRENT_TIMESTAMP + INTERVAL $offset), ?, ?, ?)",
        [$tournament, $field, $teams[$home], $teams[$away]]);
    return (int)$db->insert_id;
};
$move = static fn(int $match, string $offset) => $db->execute_query("UPDATE `match`
    SET `date` = DATE(CURRENT_TIMESTAMP + INTERVAL $offset), `time` = TIME(CURRENT_TIMESTAMP + INTERVAL $offset)
    WHERE `id` = ?", [$match]);

// A calendar kept in memory
$entries = [];
$failure = null;
$google = static function (RequestInterface $request) use (&$entries, &$failure) {
    $respond = static fn(int $code, array $body = []) => Create::promiseFor(
        new Response($code, ['Content-Type' => 'application/json'], json_encode((object)$body, JSON_THROW_ON_ERROR)));
    if ($failure !== null) {
        return $respond($failure, ['error' => ['code' => $failure, 'message' => 'Fixture']]);
    }
    $id = basename($request->getUri()->getPath());
    $body = json_decode((string)$request->getBody(), true);
    switch ($request->getMethod()) {
        case 'POST':
            if (isset($entries[$body['id']])) {
                return $respond(409, ['error' => ['code' => 409, 'message' => 'Duplicate']]);
            }
            $entries[$body['id']] = ['status' => 'confirmed'] + $body;
            return $respond(200, $entries[$body['id']]);
        case 'PUT':
            $entries[$id] = $body;
            return $respond(200, $body);
        case 'DELETE':
            $entries[$id]['status'] = 'cancelled';
            return $respond(204);
        default:
            return isset($entries[$id]) ? $respond(200, $entries[$id]) : $respond(404, ['error' => ['code' => 404, 'message' => 'Missing']]);
    }
};
$requests = [];
$stack = HandlerStack::create($google);
$stack->push(Middleware::history($requests));
$client = new GoogleClient();
$client->setHttpClient(new HttpClient(['handler' => $stack]));
$client->setAccessToken(['access_token' => 'fixture', 'expires_in' => 3600, 'created' => time()]);
$calendar = new EventCalendar($client);
$log = new TestHandler();
$logger = new Logger('fixture', [$log]);
$run = static function (?string $test = null) use ($db, $logger, $calendar, &$requests): array {
    $requests = [];
    $invitations = new MatchInvitations($db, $logger, $test);
    if (!$invitations->IsEmpty()) {
        $invitations->Apply($calendar);
    }
    foreach ($requests as ['request' => $request]) {
        check($request->getMethod() === 'GET' || $request->getUri()->getQuery() === 'sendUpdates=all', 'Google must notify the players.');
    }
    return array_map(static fn(array $call): string => $call['request']->getMethod(), $requests);
};
$entry = static function (int $match) use ($db, &$entries): ?array {
    $id = $db->execute_query('SELECT `calendar_id` FROM `match_invitation` WHERE `match_id` = ?', [$match])->fetch_column();
    return $id ? $entries[$id] : null;
};

// Creation
$match = $schedule('26 HOUR');
$schedule('50 HOUR');
$schedule('-1 HOUR');
$schedule('26 HOUR', 2, 3);
$summary = static function () use ($db): array {
    $summary = InvitationSummary::Read($db);
    return [$summary->InvitedMatches, $summary->PendingMatches];
};
check($summary() === [0, 1], 'A match to invite must appear as pending.');
check($run() === ['POST'], 'Only matches with players that start within two days may be invited.');
$created = $entry($match);
check(array_column($created['attendees'], 'email') === ['away@example.invalid', 'home@example.invalid', 'shared@example.invalid'],
    'Each valid address must be invited once.');
check($created['guestsCanSeeOtherGuests'] === false && $created['guestsCanInviteOthers'] === false, 'Players must not see each other.');
$start = new DateTimeImmutable($db->execute_query('SELECT TIMESTAMP(`date`, `time`) FROM `match` WHERE `id` = ?', [$match])->fetch_column());
check($created['summary'] === '⚽ Home - Away' && $created['description'] === 'https://www.google.com/maps/search/?api=1&query=43.5,10.5' && $created['location'] === 'Campo, Via Fixture'
    && $created['start'] === ['dateTime' => $start->format('Y-m-d\TH:i:s'), 'timeZone' => 'Europe/Rome']
    && $created['end']['dateTime'] === $start->modify('+30 minutes')->format('Y-m-d\TH:i:s'), 'Incorrect match details.');
check($summary() === [1, 0], 'An invited match must appear as such.');
check($run() === [], 'An unchanged match must not notify anyone again.');

// Changes
$id = $created['id'];
$entries[$id]['attendees'][1]['responseStatus'] = 'accepted';
$move($match, '5 DAY');
$enroll($teams[0], $players[5]);
$db->execute_query('DELETE FROM `team_participant` WHERE `person_id` = ?', [$players[1]]);
check($run() === ['GET', 'PUT'] && $entry($match)['id'] === $id, 'A moved match must keep its entry, even beyond the two days.');
check($entry($match)['attendees'] === [
    ['email' => 'away@example.invalid'],
    ['email' => 'home@example.invalid', 'responseStatus' => 'accepted'],
    ['email' => 'late@example.invalid'],
], 'An update must follow the teams and keep the replies.');
check($entry($match)['start']['dateTime'] > $created['start']['dateTime'] && $run() === [], 'The new time must be saved once.');
MatchGame::ImpostaCampo($db, $match, null);
check($run() === ['GET', 'PUT'] && $entry($match)['location'] === ''
    && $entry($match)['description'] === '', 'A removed field must disappear from the entry.');
$entries[$id]['status'] = 'cancelled';
$move($match, '4 DAY');
check($run() === ['GET', 'POST'] && $entry($match)['id'] !== $id, 'An entry deleted by hand must be created again.');

// Cancellations
$id = $entry($match)['id'];
MatchGame::ImpostaOrario($db, $match, null);
check($run() === ['DELETE'] && $entries[$id]['status'] === 'cancelled' && $run() === [], 'An unscheduled match must be cancelled once.');
$move($match, '20 HOUR');
check($run() === ['POST'] && $entry($match)['id'] !== $id, 'A match scheduled again must get a new entry.');
$db->execute_query('UPDATE `match` SET `forfeit_winner_team` = `home_team` WHERE `id` = ?', [$match]);
check($run() === ['DELETE'], 'A match awarded before its start must be cancelled.');
MatchGame::ImpostaTavolino($db, $match, null);
$run();
$db->execute_query('UPDATE `match_invitation` SET `starts_at` = CURRENT_TIMESTAMP - INTERVAL 1 MINUTE WHERE `match_id` = ?', [$match]);
$move($match, '-1 MINUTE');
check($run() === [], 'A match that started must keep its entry.');
$move($match, '3 DAY');
check($run() === ['GET', 'PUT'], 'A match postponed after its start must be updated.');
$id = $entry($match)['id'];
MatchGame::Delete($db, $match);
check($run() === ['DELETE'] && $entries[$id]['status'] === 'cancelled', 'A deleted match must be cancelled.');

// Interrupted runs and refusals
$match = $schedule('10 HOUR');
$run();
$db->execute_query('UPDATE `match_invitation` SET `fingerprint` = NULL WHERE `match_id` = ?', [$match]);
$id = $entry($match)['id'];
check($run() === ['POST', 'GET', 'PUT'] && $entry($match)['id'] === $id && $run() === [], 'An interrupted creation must not be repeated.');
$others = array_map($schedule, array_fill(0, 11, '30 HOUR'));
$failure = 400;
check(count($run()) === 11 && $log->hasErrorRecords(), 'An error on one match must not stop the others.');
$failure = 403;
try {
    $run();
    $refused = false;
} catch (GoogleException) {
    $refused = true;
}
check($refused && count($requests) === 1, 'A usage limit must stop the run.');
$failure = null;
check($run() === array_fill(0, 9, 'POST') && $run() === ['POST', 'POST'] && $run() === [], 'New invitations must be spread over the runs.');

// Test address
$real = $entries;
$tested = $schedule('12 HOUR');
$move($match, '11 HOUR');
MatchGame::Delete($db, $others[0]);
check($run('test@example.invalid') === ['POST'] && array_intersect_key($entries, $real) === $real
    && $entry($tested)['attendees'] === [['email' => 'test@example.invalid']], 'A trial must not reach the players or their entries.');
check($summary()[1] === 1, 'A trial must not count as an invitation to the players.');
$trial = $entry($tested)['id'];
check($run() === ['DELETE', 'GET', 'PUT', 'POST'] && $entry($tested)['id'] !== $trial && count($entry($tested)['attendees']) === 3,
    'After the trial, the players must get their own invitation.');
echo "Match invitation checks passed.\n";
