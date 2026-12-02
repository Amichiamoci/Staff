<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use Richie314\SimpleMvc\Http\StatusCode;
use Richie314\SimpleMvc\Routers\Router;

use Amichiamoci\Controllers\{HomeController, SportController, StaffController, TeamsController, UserController};
use Amichiamoci\Models\{Committee, CsiMembership, DocumentType, Edition, EventParticipant, Field, MatchGame, Parish, ParishScore, ParticipationIssue, Person, PersonWithParticipation, Score, ShirtSize, Sport, Team, TeamRoster, Tournament, TournamentType, User};
use Amichiamoci\Utils\Database;

define('SITE_NAME', 'Schema fixture');
define('MAIN_SITE_URL', 'https://example.invalid');
define('RECAPTCHA_PUBLIC_KEY', '');

$db = new mysqli('127.0.0.1', 'root', '', getenv('MYSQL_DATABASE') ?: 'fixture', (int)$argv[1]);
$schema = 'fixture_schema_' . bin2hex(random_bytes(8));
$db->query("CREATE DATABASE `$schema` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci");
$db->select_db($schema);
Database::ConfigureConnection($db);
$check = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};
$load = static function (string $sql) use ($db): void {
    // DELIMITER is a client command, so remove it before sending SQL to mysqli.
    $sql = preg_replace('/^DELIMITER .*$/m', '', $sql);
    $sql = preg_replace('/;?\h*\/\/\h*$/m', ';', $sql);
    $db->multi_query($sql);
    do {
        $result = $db->store_result();
        if ($result !== false) {
            $result->free();
        }
    } while ($db->more_results() && $db->next_result());
};

try {
    $load(Database::GetSchema());
    $parish = Parish::All($db)[0];
    $edition = Edition::Current($db);
    $person = Person::CreateOrUpdate($db, 'Synthetic', 'Participant', '2000-01-01', 'Fixture', null,
        'fixture@example.invalid', 'SYNTHETIC_PARTICIPANT', 1, '2099-01-01', 'staff:///fixture.pdf');
    $guardian = Person::CreateOrUpdate($db, 'Synthetic', 'Guardian', '1970-01-01', 'Fixture', null,
        'guardian@example.invalid', 'SYNTHETIC_GUARDIAN', 1, '2099-01-01', 'staff:///guardian.pdf');
    $check($person > 0 && $guardian > 0, 'Person creation failed.');
    $check(EventParticipant::Create($db, $person, $guardian, 'staff:///certificate.pdf', $parish->Id, ShirtSize::M, $edition->Year), 'Participant creation failed.');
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
    $check($user->Email === 'fixture_user@demo.amichiamoci.it'
        && $db->execute_query('SELECT `email` FROM `user` WHERE `id` = ?', [$user->Id])->fetch_column() === 'fixture_user@demo.amichiamoci.it',
        'Account email must be normalized and stored in lowercase.');
    $candidates = Person::AccountCandidates($db, 'fixture@example.invalid');
    $check($candidates[0]->Id === $person, 'Matching email people must rank first among staff-link candidates.');
    $check($user->Person->Id === $guardian && $user->Parish->Id === $parish->Id
        && $user->Committees === [] && $user->ShirtSize === null && !$user->IsEnrolled(),
        'A user must load its person, parish, and empty current-edition profile directly.');
    $db->query("INSERT INTO `committee` (`name`) VALUES ('Fixture committee')");
    $committee = (int)$db->insert_id;
    $check(User::Participate($db, $user->Id, $edition->Year, 'M', [$committee]), 'User enrollment failed.');
    $check(User::ById($db, $user->Id)->IsEnrolled(), 'A shirt-assigned current staff member must count as enrolled.');
    try {
        $db->execute_query('INSERT INTO `user_participation` (`user_id`, `edition_year`, `shirt_size`) VALUES (?, ?, ?)', [$user->Id, $edition->Year, 'M']);
        throw new RuntimeException('The database accepted duplicate user enrollment for one edition.');
    } catch (mysqli_sql_exception $error) {
        $check($error->getCode() === 1452, 'A user can only have one enrollment row per edition.');
    }

    foreach ([Committee::class, CsiMembership::class, DocumentType::class, Edition::class, EventParticipant::class,
        Field::class, MatchGame::class, Parish::class, Person::class, PersonWithParticipation::class,
        Score::class, Sport::class, Team::class, Tournament::class, TournamentType::class, User::class] as $model) {
        $model::All($db);
    }
    $check(Person::ById($db, $person)->TaxCode === 'SYNTHETIC_PARTICIPANT', 'Person row mapping failed.');
    $check(EventParticipant::ByKey($db, $edition->Year, $person)->GuardianId === $guardian, 'Guardian mapping failed.');
    $check(count(TeamRoster::ById($db, $teams[0])->RosterMembers) === 1, 'Team roster mapping failed.');
    $check(MatchGame::ById($db, $match)->Field->Name === 'Fixture field', 'Field mapping failed.');
    $check(Score::ById($db, $score)->Away === '1', 'Score mapping failed.');
    $check(User::ById($db, $user->Id)->Committees === ['Fixture committee'], 'User committee mapping failed.');
    $check(count(ParishScore::All($db, (int)date('Y'))) === 1, 'Parish score mapping failed.');
    $shirts = $parish->Shirts($db, (int)date('Y'));
    $check(array_column($shirts, 'size') === ['M'] && (int)$shirts[0]['number'] === 1, 'Parish shirt sizes or counts are incorrect.');
    $check(User::ShirtsForParish($db, $parish->Id, (int)date('Y')) === $shirts, 'The staff shirt lookup differs from the parish lookup.');
    ParticipationIssue::ByParish($db, (int)date('Y'), $parish->Id);
    ShirtSize::List($db, (int)date('Y'));
    ShirtSize::List($db, (int)date('Y'), true);
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $router = new Router(applicationInstallationPath: dirname(__DIR__));
    $router->SetDbConnection($db);
    $router->SetUser(new User($user->Id, 'Fixture admin', time(), admin: true));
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
            $check($router->Dispatch($path) === StatusCode::Ok, "Renamed view or data contract failed for $path.");
        } finally {
            ob_end_clean();
        }
    }
    $check(array_column($db->query("SHOW INDEX FROM `edition` WHERE `Key_name` = 'PRIMARY'")->fetch_all(MYSQLI_ASSOC), 'Column_name') === ['year'], 'Edition must be keyed by its year.');
    $check(array_column($db->query("SHOW INDEX FROM `event_participant` WHERE `Key_name` = 'PRIMARY'")->fetch_all(MYSQLI_ASSOC), 'Column_name') === ['edition_year', 'person_id'], 'Participant must have the year/person composite primary key.');
    $check(array_column($db->query("SHOW INDEX FROM `user` WHERE `Key_name` = 'PRIMARY'")->fetch_all(MYSQLI_ASSOC), 'Column_name') === ['id'], 'User accounts must retain their integer primary key.');
    $check(array_column($db->query("SHOW INDEX FROM `email` WHERE `Key_name` = 'email_sent'")->fetch_all(MYSQLI_ASSOC), 'Column_name') === ['sent'], 'Email history must have a sent timestamp index.');
    $check(array_column($db->query('SELECT `size` FROM `shirt_size` ORDER BY FIELD(`size`, \'XS\', \'S\', \'M\', \'L\', \'XL\', \'XXL\', \'3XL\')')->fetch_all(MYSQLI_NUM), 0) === ['XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL'], 'The fixed shirt size catalog is incorrect.');
    $check(count($db->query('SHOW COLUMNS FROM `shirt_size`')->fetch_all(MYSQLI_ASSOC)) === 1, 'The shirt size catalog must contain only the size column.');
    try {
        $db->query("INSERT INTO `shirt_size` (`size`) VALUES ('XXS')");
        throw new RuntimeException('The fixed shirt size catalog accepted a new size.');
    } catch (mysqli_sql_exception $exception) {
        $check($exception->getCode() === 1644, 'Adding a shirt size failed for an unexpected reason.');
    }
    try {
        $db->execute_query('INSERT INTO `event_participant` (`person_id`, `edition_year`, `parish`, `shirt_size`) VALUES (?, ?, ?, ?)', [$guardian, $edition->Year, $parish->Id, 'XXS']);
        throw new RuntimeException('The database accepted a shirt size outside the catalog.');
    } catch (mysqli_sql_exception $error) {
        $check($error->getCode() === 1452, 'Unknown shirt sizes must be rejected by the foreign key.');
    }
    $check(!property_exists($edition, 'Id') && !property_exists(EventParticipant::ByKey($db, $edition->Year, $person), 'Id'), 'Natural-key models must not expose surrogate IDs.');
    $check(!class_exists(Amichiamoci\Models\Staff::class) && !isset($user->Staff) && !property_exists($user, 'RealName') && !property_exists($user, 'PersonId'), 'User profiles must not expose a separate staff object or duplicate identity fields.');
    try {
        EventParticipant::Create($db, $person, null, null, $parish->Id, ShirtSize::S, $edition->Year);
        throw new RuntimeException('The database accepted a duplicate participant key.');
    } catch (mysqli_sql_exception $error) {
        $check($error->getCode() === 1062, 'The duplicate participant must be rejected by the primary key.');
    }
    $previous = Edition::New($db, $edition->Year - 1, 'Previous fixture edition');
    $check(EventParticipant::Create($db, $person, null, null, $parish->Id, ShirtSize::S, $previous->Year), 'The same person must be allowed to participate in another year.');
    EventParticipant::UpdateCertificate($db, $previous->Year, $person, 'staff:///previous.pdf');
    $check(EventParticipant::ByKey($db, $edition->Year, $person)->Certificate === 'staff:///certificate.pdf', 'A certificate update affected a different year.');
    foreach ([[$previous->Year, $person], [$edition->Year, $guardian]] as [$year, $personId]) {
        try {
            $db->execute_query('INSERT INTO `team_participant` (`team`, `edition_year`, `person_id`)
                VALUES (?, ?, ?)', [$teams[1], $year, $personId]);
            throw new RuntimeException('The database accepted a cross-year or missing participant membership.');
        } catch (mysqli_sql_exception $error) {
            $check($error->getCode() === 1452, 'Team membership must be rejected by its composite foreign keys.');
        }
    }
    $check(!Team::Create($db, 'Invalid fixture', $parish->Id, $sport, (string)$guardian, $edition->Year), 'A team accepted a person who does not participate in its year.');
    $check((int)$db->query("SELECT COUNT(*) FROM `team` WHERE `name` = 'Invalid fixture'")->fetch_column() === 0, 'Invalid membership left a partially created team.');
    $check(!Team::Create($db, 'Invalid update', $parish->Id, $sport, (string)$guardian, $edition->Year, team_id: $teams[0]), 'An invalid team update was accepted.');
    $check(Team::ById($db, $teams[0])->Name === 'Home fixture' && Team::ById($db, $teams[0])->PersonIds === [$person], 'A rejected update lost team data or memberships.');
    $check(EventParticipant::Delete($db, $previous->Year, $person) && EventParticipant::Exists($db, $person, $edition->Year), 'Deleting one year affected another participant key.');
    $check($db->execute_query('SELECT 1
        FROM `team_participant`
        WHERE `team` = ? AND `edition_year` = ? AND `person_id` = ?', [$teams[0], $edition->Year, $person])->fetch_row() !== null, 'Deleting a different year removed a current membership.');
    foreach ($db->query("SHOW FULL TABLES WHERE Table_type = 'VIEW'")->fetch_all(MYSQLI_NUM) as [$view]) {
        $db->query("SELECT * FROM `$view` LIMIT 1");
    }
    echo "Full schema and model integration checks passed.\n";
} finally {
    $db->query("DROP DATABASE `$schema`");
}
