<?php

declare(strict_types=1);

use Richie314\SimpleMvc\Http\StatusCode;
use Richie314\SimpleMvc\Routers\Router;

use Amichiamoci\Controllers\{HomeController, SportController, StaffController, TeamsController, UserController};
use Amichiamoci\Models\{Committee, CsiMembership, DocumentType, Edition, Participant, Field, MatchGame, Parish, ParishScore, ParticipationIssue, Person, PersonWithParticipation, Score, ShirtSize, Sport, Team, TeamRoster, Tournament, TournamentType, User};

require __DIR__ . '/fixture.php';
$db = fixtureDatabase((int)$argv[1]);

$parish = Parish::All($db)[0];
$edition = Edition::Current($db);
$person = Person::CreateOrUpdate($db, 'Synthetic', 'Participant', '2000-01-01', 'Fixture', null,
    'fixture@example.invalid', 'SYNTHETIC_PARTICIPANT', 1, '2099-01-01', 'staff:///fixture.pdf');
$guardian = Person::CreateOrUpdate($db, 'Synthetic', 'Guardian', '1970-01-01', 'Fixture', null,
    'guardian@example.invalid', 'SYNTHETIC_GUARDIAN', 1, '2099-01-01', 'staff:///guardian.pdf');
check($person > 0 && $guardian > 0, 'Person creation failed.');
check(Participant::Create($db, $person, $guardian, 'staff:///certificate.pdf', $parish->Id, ShirtSize::M, $edition->Year), 'Participant creation failed.');
$db->execute_query('INSERT INTO `sport` (`name`, `area`) VALUES (?, ?)', ['Fixture sport', 'Calcio']);
$sport = (int)$db->insert_id;
Field::Save($db, null, 'Fixture field', 'Fixture address', 43.5, 10.5);
$field = (int)$db->insert_id;
foreach (['Home fixture', 'Away fixture'] as $name) {
    $db->execute_query('INSERT INTO `team` (`name`, `parish`, `sport`, `edition_year`)
        VALUES (?, ?, ?, ?)', [$name, $parish->Id, $sport, $edition->Year]);
    $teams[] = (int)$db->insert_id;
}
$db->execute_query('INSERT INTO `team_participant` (`team`, `edition_year`, `person_id`) VALUES (?, ?, ?)', [$teams[0], $edition->Year, $person]);
$db->execute_query('INSERT INTO `tournament` (`edition_year`, `name`, `sport`, `tournament_type`)
    VALUES (?, ?, ?, 1)', [$edition->Year, 'Fixture tournament', $sport]);
$tournament = (int)$db->insert_id;
foreach ($teams as $team) {
    $db->execute_query('INSERT INTO `tournament_team` (`tournament`, `team`) VALUES (?, ?)', [$tournament, $team]);
}
$db->execute_query('INSERT INTO `match` (`tournament`, `date`, `time`, `field`, `home_team`, `away_team`)
    VALUES (?, CURRENT_DATE, CURRENT_TIME, ?, ?, ?)', [$tournament, $field, ...$teams]);
$match = (int)$db->insert_id;
$db->execute_query('INSERT INTO `score` (`match`, `home`, `guest`) VALUES (?, ?, ?)', [$match, '2', '1']);
$score = (int)$db->insert_id;
$db->begin_transaction();
try {
    Field::Save($db, $field, 'Fixture field', 'Fixture address', 43.5, 10.5, '12.35');
    $db->execute_query("UPDATE `match`
        SET `date` = '2026-06-01', `time` = '23:30:00'
        WHERE `id` = ?", [$match]);
    foreach (['23:00:00', '23:45:00', '23:45:00', null] as $start) {
        $db->execute_query("INSERT INTO `match` (`tournament`, `date`, `time`, `field`, `home_team`, `away_team`)
            VALUES (?, '2026-06-01', ?, ?, ?, ?)", [$tournament, $start, $field, ...$teams]);
    }
    $estimate = Field::RentalEstimate($db, $edition->Year);
    check($estimate['unscheduled'] === 1 && $estimate['rows'][0]['hours'] === 5, 'Rentals must count peak overlaps in each clock hour.');
    check($estimate['totalCents'] === 6175 && $estimate['missingRates'] === 0, 'Hourly costs must use exact cents.');
    Field::Save($db, $field, 'Fixture field', 'Fixture address', 43.5, 10.5, null);
    check(Field::RentalEstimate($db, $edition->Year)['missingRates'] === 1, 'An unknown rate makes the total partial.');
} finally {
    $db->rollback();
}
// Use a second roster entry to exercise deduplication when both teams share a player.
$user = User::Create($db, 'FiXtUrE_User@demo.amichiamoci.it', bin2hex(random_bytes(16)), true, $guardian, $parish->Id);
$durations = Sport::PLANNING_MINUTES_BY_AREA;
$collisionPath = '/sport/collision_results?' . http_build_query([
    'parish' => $parish->Id,
    'durations' => json_encode($durations, JSON_THROW_ON_ERROR),
    'year' => $edition->Year,
]);
$db->begin_transaction();
try {
    $db->execute_query('INSERT INTO `team_participant` (`team`, `edition_year`, `person_id`)
        VALUES (?, ?, ?)', [$teams[1], $edition->Year, $person]);
    $db->execute_query("UPDATE `match`
        SET `date` = '2026-06-01', `time` = '23:30:00'
        WHERE `id` = ?", [$match]);
    Field::Save($db, null, 'Palestra del Transfer fixture', 'Fixture', 43.514, 10.5);
    $otherField = $db->insert_id;
    $db->execute_query("INSERT INTO `match` (`tournament`, `date`, `time`, `field`, `home_team`, `away_team`)
        VALUES (?, '2026-06-02', '00:17:59', ?, ?, ?)", [$tournament, $otherField, ...$teams]);
    $second = $db->insert_id;
    $db->execute_query("INSERT INTO `sport` (`name`, `area`) VALUES ('Second fixture sport', 'Calcio')");
    $db->execute_query('INSERT INTO `tournament` (`edition_year`, `name`, `sport`, `tournament_type`)
        VALUES (?, ?, ?, 1)', [$edition->Year, 'Second fixture tournament', $db->insert_id]);
    $db->execute_query('UPDATE `match` SET `tournament` = ? WHERE `id` = ?', [$db->insert_id, $second]);
    $search = static fn(int $minutes, ?int $year = null) => MatchGame::CollisionsForParish($db, $parish->Id, $year ?? $edition->Year, [
        'Calcio' => $minutes,
    ]);
    check(!$search(30, $edition->Year - 1), 'Another edition must exclude this match pair.');
    $report = json_decode(request($db, $collisionPath, StatusCode::Ok, user: $user), true, flags: JSON_THROW_ON_ERROR);
    check($report[0]['second_field'] === 'Transfer fixture', 'Collision field label must be normalized.');
    foreach (['first' => $match, 'second' => $second] as $side => $id) {
        $button = $report[0][$side . '_button'];
        check(str_contains($button, '⚽') && str_contains($button, '/sport/match_card?id=' . $id . '"')
            && str_contains($button, 'aria-controls="planning-match-dialog"'), 'Collision match must open its own card and show its sport.');
    }
    $rows = $search(30);
    check(count($rows) === 1 && (int)$rows[0]['gap_seconds'] === 1079, 'Short overnight transfer must appear once.');
    check($rows[0]['second_end'] === '2026-06-02 00:47:59', 'Both sports in one area must use its selected duration.');
    check(!$search(29), 'A medium-distance transfer with enough time should be clear.');
    $db->execute_query("UPDATE `match` SET `time` = '00:18:00' WHERE `id` = ?", [$second]);
    check(!$search(30), 'Exactly 18 minutes clears the shorter transfer rule.');
    Field::Save($db, $otherField, 'Palestra del Transfer fixture', 'Fixture', 43.53, 10.5);
    check(count($search(30)) === 1, 'A longer transfer requires 25 minutes.');
    $db->execute_query("UPDATE `match` SET `time` = '00:25:00' WHERE `id` = ?", [$second]);
    check(!$search(30), 'Exactly 25 minutes clears the longer transfer rule.');
    $db->execute_query('UPDATE `match` SET `field` = NULL WHERE `id` = ?', [$second]);
    check(!$search(31) && count($search(56)) === 1, 'Unknown distance permits an overlap finding only.');
} finally {
    $db->rollback();
}
$db->execute_query('INSERT INTO `parish_score` (`parish`, `edition_year`, `score`) VALUES (?, ?, ?)', [$parish->Id, $edition->Year, '3']);
check(json_decode(request($db, $collisionPath, StatusCode::Ok, user: $user), true) === [], 'One match cannot collide with itself.');
request($db, '/sport/collision_results?parish=' . $parish->Id . '&durations=%7B%7D', StatusCode::BadRequest, user: $user);
$lockDb = new mysqli('127.0.0.1', 'root', '', getenv('MYSQL_DATABASE') ?: 'fixture', (int)$argv[1]);
try {
    $lockDb->execute_query('SELECT GET_LOCK(?, 0)', ['match-collisions-' . $user->Id]);
    request($db, $collisionPath, StatusCode::TooManyRequests, user: $user);
} finally {
    $lockDb->close();
}
check($user->Email === 'fixture_user@demo.amichiamoci.it'
    && $db->execute_query('SELECT `email` FROM `user` WHERE `id` = ?', [$user->Id])->fetch_column() === 'fixture_user@demo.amichiamoci.it',
    'Account email must be normalized and stored in lowercase.');
$candidates = Person::AccountCandidates($db, 'fixture@example.invalid');
check($candidates[0]->Id === $person, 'Matching email people must rank first among staff-link candidates.');
check($user->Person->Id === $guardian && $user->Parish->Id === $parish->Id
    && $user->Committees === [] && $user->ShirtSize === null && !$user->IsEnrolled(),
    'A user must load its person, parish, and empty current-edition profile directly.');
$db->query("INSERT INTO `committee` (`name`) VALUES ('Fixture committee')");
$committee = (int)$db->insert_id;
check(User::Participate($db, $user->Id, $edition->Year, 'M', [$committee]), 'User enrollment failed.');
check(User::ById($db, $user->Id)->IsEnrolled(), 'A shirt-assigned current staff member must count as enrolled.');
try {
    $db->execute_query('INSERT INTO `user_participation` (`user_id`, `edition_year`, `shirt_size`) VALUES (?, ?, ?)', [$user->Id, $edition->Year, 'M']);
    throw new RuntimeException('The database accepted duplicate user enrollment for one edition.');
} catch (mysqli_sql_exception $error) {
    check($error->getCode() === 1062, 'A user can only have one enrollment row per edition.');
}

foreach ([Committee::class, CsiMembership::class, DocumentType::class, Edition::class, Participant::class,
    Field::class, MatchGame::class, Parish::class, Person::class, PersonWithParticipation::class,
    Score::class, Sport::class, Team::class, Tournament::class, TournamentType::class, User::class] as $model) {
    $model::All($db);
}
check(Person::ById($db, $person)->TaxCode === 'SYNTHETIC_PARTICIPANT', 'Person row mapping failed.');
check(Participant::ByKey($db, $edition->Year, $person)->GuardianId === $guardian, 'Guardian mapping failed.');
check(count(TeamRoster::ById($db, $teams[0])->RosterMembers) === 1, 'Team roster mapping failed.');
check(MatchGame::ById($db, $match)->Field->Name === 'Fixture field', 'Field mapping failed.');
check(Score::ById($db, $score)->Away === '1', 'Score mapping failed.');
check(User::ById($db, $user->Id)->Committees === ['Fixture committee'], 'User committee mapping failed.');
check(count(ParishScore::All($db, (int)date('Y'))) === 1, 'Parish score mapping failed.');
foreach ([ShirtSize::XL, ShirtSize::XL, ShirtSize::XXS] as $i => $size) {
    $id = fixturePerson($db, "shirt-$i@example.invalid");
    check(Participant::Create($db, $id, $guardian, 'staff:///fixture.pdf', $parish->Id, $size, $edition->Year), 'Shirt fixture enrollment failed.');
}
$shirts = Parish::Shirts($db, $parish->Id, $edition->Year);
check(array_column($shirts, 'size') === ['XXS', 'M', 'XL']
    && array_map('intval', array_column($shirts, 'number')) === [1, 1, 2], 'Parish shirt sizes or counts are incorrect.');
ParticipationIssue::ByParish($db, (int)date('Y'), $parish->Id);
ShirtSize::List($db, (int)date('Y'));
ShirtSize::List($db, (int)date('Y'), true);
$_SERVER['REQUEST_METHOD'] = 'GET';
$router = new Router(applicationInstallationPath: dirname(__DIR__));
$router->SetDbConnection($db);
$router->SetUser(User::ById($db, $user->Id));
$router->AddController(HomeController::class, '/');
$router->AddController(UserController::class, '/user');
$router->AddController(StaffController::class, '/staff');
$router->AddController(TeamsController::class, '/teams');
$router->AddController(SportController::class, '/sport');
foreach ([
    '/staff?parish=' . $parish->Id,
    '/staff/problems?parish=' . $parish->Id . '&year=' . $edition->Year,
    '/staff/anagrafiche?year=' . $edition->Year,
    '/staff/iscrivi?id=' . $person,
    '/staff/new_anagrafica',
    '/staff/edit_anagrafica?id=' . $person,
    '/staff/modifica_iscrizione?year=' . $edition->Year . '&person_id=' . $person,
    '/user/all',
    '/staff/edizione',
    '/staff/t_shirts',
    '/staff/church_leaderboard',
    '/staff/csi',
    '/staff/get_involved',
    '/teams?parish=' . $parish->Id,
    '/teams/new?parish=' . $parish->Id,
    '/teams/edit?id=' . $teams[0],
    '/teams/details?id=' . $teams[0],
    '/sport/collisions',
    '/sport/campi',
    '/sport/rental_estimate',
    '/sport/campo_edit?id=' . $field,
    '/sport/tournament_create',
    '/sport/tournament?id=' . $tournament,
] as $path) {
    ob_start();
    try {
        check($router->Dispatch($path) === StatusCode::Ok, "Renamed view or data contract failed for $path.");
    } finally {
        ob_end_clean();
    }
}
foreach ($db->query("SHOW FULL TABLES WHERE Table_type = 'VIEW'")->fetch_all(MYSQLI_NUM) as [$view]) {
    $db->query("SELECT * FROM `$view` LIMIT 1");
}
echo "Schema and route integration checks passed.\n";
