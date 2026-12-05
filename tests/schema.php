<?php

declare(strict_types=1);

use Richie314\SimpleMvc\Http\StatusCode;
use Richie314\SimpleMvc\Routers\Router;

use Amichiamoci\Controllers\{HomeController, SportController, StaffController, TeamsController, UserController};
use Amichiamoci\Models\{Committee, CsiMembership, DocumentType, Edition, EventParticipant, Field, MatchGame, Parish, ParishScore, ParticipationIssue, Person, PersonWithParticipation, Score, ShirtSize, Sport, Team, TeamRoster, Tournament, TournamentType, User};

require __DIR__ . '/fixture.php';
$db = fixtureDatabase((int)$argv[1]);

$parish = Parish::All($db)[0];
$edition = Edition::Current($db);
$person = Person::CreateOrUpdate($db, 'Synthetic', 'Participant', '2000-01-01', 'Fixture', null,
    'fixture@example.invalid', 'SYNTHETIC_PARTICIPANT', 1, '2099-01-01', 'staff:///fixture.pdf');
$guardian = Person::CreateOrUpdate($db, 'Synthetic', 'Guardian', '1970-01-01', 'Fixture', null,
    'guardian@example.invalid', 'SYNTHETIC_GUARDIAN', 1, '2099-01-01', 'staff:///guardian.pdf');
check($person > 0 && $guardian > 0, 'Person creation failed.');
check(EventParticipant::Create($db, $person, $guardian, 'staff:///certificate.pdf', $parish->Id, ShirtSize::M, $edition->Year), 'Participant creation failed.');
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
$db->execute_query('INSERT INTO `parish_score` (`parish`, `edition_year`, `score`) VALUES (?, ?, ?)', [$parish->Id, $edition->Year, '3']);
$user = User::Create($db, 'FiXtUrE_User@demo.amichiamoci.it', bin2hex(random_bytes(16)), true, $guardian, $parish->Id);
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

foreach ([Committee::class, CsiMembership::class, DocumentType::class, Edition::class, EventParticipant::class,
    Field::class, MatchGame::class, Parish::class, Person::class, PersonWithParticipation::class,
    Score::class, Sport::class, Team::class, Tournament::class, TournamentType::class, User::class] as $model) {
    $model::All($db);
}
check(Person::ById($db, $person)->TaxCode === 'SYNTHETIC_PARTICIPANT', 'Person row mapping failed.');
check(EventParticipant::ByKey($db, $edition->Year, $person)->GuardianId === $guardian, 'Guardian mapping failed.');
check(count(TeamRoster::ById($db, $teams[0])->RosterMembers) === 1, 'Team roster mapping failed.');
check(MatchGame::ById($db, $match)->Field->Name === 'Fixture field', 'Field mapping failed.');
check(Score::ById($db, $score)->Away === '1', 'Score mapping failed.');
check(User::ById($db, $user->Id)->Committees === ['Fixture committee'], 'User committee mapping failed.');
check(count(ParishScore::All($db, (int)date('Y'))) === 1, 'Parish score mapping failed.');
foreach ([ShirtSize::XL, ShirtSize::XL, ShirtSize::XXS] as $i => $size) {
    $id = fixturePerson($db, "shirt-$i@example.invalid");
    check(EventParticipant::Create($db, $id, $guardian, 'staff:///fixture.pdf', $parish->Id, $size, $edition->Year), 'Shirt fixture enrollment failed.');
}
$shirts = $parish->Shirts($db, (int)date('Y'));
check(array_column($shirts, 'size') === ['XXS', 'M', 'XL']
    && array_map('intval', array_column($shirts, 'number')) === [1, 1, 2], 'Parish shirt sizes or counts are incorrect.');
check(User::ShirtsForParish($db, $parish->Id, (int)date('Y')) === $shirts, 'The staff shirt lookup differs from the parish lookup.');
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
    '/staff?church=' . $parish->Id,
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
    '/teams?church=' . $parish->Id,
    '/teams/new?church=' . $parish->Id,
    '/teams/edit?id=' . $teams[0],
    '/teams/details?id=' . $teams[0],
    '/sport/campi',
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
