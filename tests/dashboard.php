<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use Richie314\SimpleMvc\Http\StatusCode;
use Richie314\SimpleMvc\Routers\Router;

use Amichiamoci\Controllers\HomeController;
use Amichiamoci\Models\{DashboardStatistics, Parish, Person, User};

define('SITE_NAME', 'Dashboard fixture');
define('MAIN_SITE_URL', 'https://example.invalid');
$_SERVER['REQUEST_METHOD'] = 'GET';

$db = new mysqli('127.0.0.1', 'root', '', getenv('MYSQL_DATABASE') ?: 'fixture', (int)$argv[1]);
$schema = 'fixture_dashboard_' . bin2hex(random_bytes(8));
$db->query("CREATE DATABASE `$schema`");
$db->select_db($schema);
register_shutdown_function(static fn() => $db->query("DROP DATABASE `$schema`"));

$db->query('CREATE TABLE settings (name VARCHAR(64), enabled BOOLEAN)');
$db->query("INSERT INTO settings VALUES ('participants_enabled', FALSE), ('teams_enabled', TRUE)");
$db->query('CREATE TABLE `edition` (`year` YEAR PRIMARY KEY)');
$db->query('CREATE TABLE `parish` (id INT, `name` VARCHAR(64), `address` VARCHAR(64), website VARCHAR(64))');
$db->query('CREATE TABLE `event_participant` (
    `person_id` INT, `edition_year` INT, `parish` INT, `shirt_size` VARCHAR(8)
)');
$db->query('CREATE TABLE `user` (`id` INT, `person_id` INT, `parish` INT)');
$db->query('CREATE TABLE `user_participation` (`user_id` INT, `edition_year` INT, `shirt_size` VARCHAR(8))');
$db->query('CREATE TABLE `sport` (id INT, area VARCHAR(16))');
$db->query('CREATE TABLE `tournament` (id INT, `edition_year` INT, `name` VARCHAR(64), `sport` INT)');
$db->query('CREATE TABLE `match` (
    id INT, `tournament` INT, `date` DATE, `time` TIME, `field` INT, `forfeit_winner_team` INT
)');
$db->query('CREATE TABLE `score` (`match` INT)');
$db->query('CREATE VIEW `live_match` AS
    SELECT `id`, `date`, `time`
    FROM `match`
    WHERE FALSE');
$db->query('CREATE TABLE `today_birthday` (`name` VARCHAR(32), `surname` VARCHAR(32), `age` INT)');
$db->query('ALTER TABLE `edition` ADD motto VARCHAR(64)');
$db->multi_query(file_get_contents(dirname(__DIR__) . '/Database/views/10_dashboard.sql'));
while ($db->more_results()) {
    $db->next_result();
}

$currentYear = (int)date('Y');
$db->execute_query('INSERT INTO `edition` (`year`) VALUES (2024), (2025), (?), (?)', [$currentYear, $currentYear + 1]);
$db->query("INSERT INTO `parish` VALUES (1, 'Fixture parish', NULL, NULL), (2, 'Other parish', NULL, NULL)");
$db->query("INSERT INTO `event_participant` VALUES (101, 2024, 1, 'S'), (101, 2025, 1, 'M'),
    (102, 2025, 1, 'unknown'), (103, 2025, 2, 'S')");
$db->query('INSERT INTO `user` VALUES (201, 301, 1), (202, 302, 2)');
$db->query("INSERT INTO `user_participation` VALUES (201, 2025, 'XL'), (202, 2025, NULL), (201, 2024, 'L')");
$db->query("INSERT INTO `sport` VALUES (1, 'Calcio'), (2, 'Pallavolo'), (3, 'Basket')");
$db->query("INSERT INTO `tournament` VALUES (1, 2025, 'Fixture tournament', 1), (2, 2025, 'Empty tournament', 2),
    (3, 2024, 'Older tournament', 1), (4, 2025, 'Fixture basket tournament', 3)");
$db->query("INSERT INTO `match` VALUES (1, 1, NULL, NULL, NULL, NULL),
    (2, 1, '2025-06-01', '12:00:00', 1, NULL), (3, 1, NULL, NULL, NULL, NULL), (4, 1, NULL, NULL, NULL, 1)");
$db->query('INSERT INTO `score` VALUES (3), (3)');
$db->query("CREATE PROCEDURE ParishIssues(IN parish_id INT, IN year_filter YEAR)
    SELECT 102 AS id, 2025 AS `year`, 'Fixture participant' AS `full_name`, 'SYNTHETIC' AS `tax_code`, 'M' AS `sex`,
        'Mancante' AS `document`, NULL AS `document_expiry`,
        'Mancante' AS `certificate`, 'Mancante' AS `guardian`,
        NULL AS `age`, NULL AS email, NULL AS `phone`
    WHERE parish_id = 1 AND year_filter = 2025");

$check = static function (mixed $actual, mixed $expected, string $message): void {
    if ($actual !== $expected) {
        throw new RuntimeException($message);
    }
};

try {
    $readiness = DashboardStatistics::RegistrationReadiness($db, 2025, 1);
    $check(array_column($readiness['rows'], 'values'), [[1, 1]], 'Readiness counted issues instead of enrollments.');
    $check(array_values($readiness['issues']), [1, 1, 1], 'Readiness did not group overlapping document flags.');
    $check(count(DashboardStatistics::RegistrationReadiness($db, 2025, null)['rows']), 2, 'Admin readiness omitted a parish.');
    $history = DashboardStatistics::Participation($db, 2025);
    $check(array_column($history, 'values'), [[1, 1, 0], [3, 2, 1]], 'History did not deduplicate people.');
    $check($history[1]['label'], '2025 (finora)', 'Current-year history omitted its label.');

    $shirts = DashboardStatistics::ShirtDemand($db, 2025, 1);
    $check(array_column($shirts, 'label'), ['M', 'XL', 'Da assegnare'], 'Shirt demand did not order sizes or isolate unknown sizes.');
    $check(array_column($shirts, 'values'), [[1, 0], [0, 1], [1, 0]], 'Shirt demand mixed parish, edition, or role totals.');
    $globalShirts = DashboardStatistics::ShirtDemand($db, 2025, null);
    $check(array_column($globalShirts, 'values', 'label')['Da assegnare'], [1, 1], 'Missing staff sizes were excluded.');
    $tournaments = DashboardStatistics::TournamentReadiness($db, 2025);
    $check(array_keys($tournaments), ['Calcio', 'Pallavolo', 'Basket'], 'Tournament readiness did not split sport areas.');
    $check(array_column($tournaments['Calcio'], 'values'), [[1, 1, 2]], 'Tournament readiness misclassified scores or forfeits.');
    $check(array_column($tournaments['Pallavolo'], 'values'), [[0, 0, 0]], 'Tournament readiness omitted an empty tournament.');
    $check($tournaments['Basket'][0]['url'], '/sport/tournament?id=4', 'Basket readiness omitted its tournament link.');

    $render = static function (string $path, User $user) use ($db): array {
        $router = new Router(pathPrefix: '/fixture', applicationInstallationPath: dirname(__DIR__));
        $router->AddController(HomeController::class, '/');
        $router->SetDbConnection($db);
        $router->SetUser($user);

        ob_start();
        try {
            return [$router->Dispatch('/fixture' . $path), ob_get_contents()];
        } finally {
            ob_end_clean();
        }
    };

    $user = new User(1, 'Fixture user', time());
    $user->Person = new Person(301, 'Fixture', 'User', 30);
    $user->Parish = new Parish(1, 'Fixture parish');
    [$status, $home] = $render('/', $user);
    $check($status, StatusCode::Ok, 'The parameterless dashboard did not render.');
    $check(substr_count($home, 'data-dashboard-chart='), 2, 'The user dashboard omitted charts.');
    $document = Dom\HTMLDocument::createFromString($home, LIBXML_NOERROR, 'UTF-8');
    $check(trim($document->querySelector('main h1')->textContent), (string)$currentYear, 'An edition without a motto did not show only its year.');
    foreach (['readiness', 'tournaments'] as $filter) {
        $card = $document->getElementById("dashboard-$filter");
        $check($card?->querySelector('select option[selected]')?->getAttribute('value'), (string)$currentYear, 'A chart did not default to the current edition.');
        $check($card?->querySelector('form[action]'), null, 'A chart still had a submit action.');
    }
    $check($document->querySelector('#dashboard-history'), null, 'Participation history was still shown on the dashboard.');
    $check($document->querySelector('#dashboard-shirts'), null, 'Shirt demand was still shown on the dashboard.');
    $check($document->querySelectorAll('#dashboard-tournaments select')->length, 2, 'The tournament card omitted the area selector.');
    $check(str_contains($home, 'aria-labelledby="chart-details-tournaments"'), true, 'The tournament card omitted its labeled modal.');
    $check(str_contains($home, 'Fixture tournament'), false, 'The home response embedded chart data.');
    $check(
        $document->querySelector('main > header + section[aria-labelledby="today-birthdays"] + .dashboard-cards') !== null
            && strpos($home, 'id="dashboard-tournaments"') < strpos($home, 'Anagrafiche senza email'),
        true,
        'The new chart group moved outside the existing and email cards.',
    );
    $check(str_contains($home, 'Nessun compleanno oggi.'), true, 'The birthday banner omitted the empty state.');
    $check($document->querySelector('section[aria-labelledby="live-matches"]'), null, 'The live banner was shown without live matches.');
    $db->query("INSERT INTO `today_birthday` VALUES ('Fixture <nome>', 'Cognome', 18)");
    $check(str_contains($home, 'email-stats-chart'), false, 'The demographics charts remained on the dashboard.');

    $admin = new User(2, 'Fixture admin', time(), admin: true);
    $admin->Person = new Person(302, 'Fixture', 'Admin', 30);
    $admin->Parish = new Parish(2, 'Other parish');
    [$status, $adminHome] = $render('/', $admin);
    $check($status, StatusCode::Ok, 'The admin dashboard did not render.');
    $check(str_contains($adminHome, 'Fixture &lt;nome&gt;'), true, 'The banner omitted or failed to escape a birthday name.');
    $check(str_contains($adminHome, 'Email duplicate') || str_contains($adminHome, 'Stato CRON'), false, 'Admin cards remained on the home dashboard.');
    $db->query("UPDATE settings SET enabled = TRUE WHERE name = 'participants_enabled'");
    $db->execute_query('UPDATE `edition` SET motto = ? WHERE `year` = ?', ['Fixture <motto>', $currentYear]);
    [$status, $adminHome] = $render('/', $admin);
    $check($status, StatusCode::Ok, 'The dashboard did not render for open registrations.');
    $adminPage = Dom\HTMLDocument::createFromString($adminHome, LIBXML_NOERROR, 'UTF-8');
    $heading = $adminPage->querySelector('main h1');
    $check(trim($heading->textContent), "$currentYear: Fixture <motto>", 'The dashboard omitted or did not escape the current motto.');
    [$status, $home] = $render('/', $user);
    $check($status, StatusCode::Ok, 'The ordinary user dashboard did not render.');
    $check(substr_count($home, 'data-dashboard-chart='), 2, 'The ordinary user dashboard omitted parish readiness data.');

    [$status, $body] = $render('/dashboard_chart?chart=readiness&year=2025', $user);
    $check($status, StatusCode::Ok, 'The staff readiness request did not load.');
    $data = json_decode($body, true, flags: JSON_THROW_ON_ERROR);
    $check(array_column($data['rows'], 'url'), ['/staff?church=1&year=2025'], 'The staff endpoint exposed another parish or edition.');
    [$status, $body] = $render('/dashboard_chart?chart=readiness&year=2025', $user);
    $check($status, StatusCode::Ok, 'A user could not read parish readiness data.');
    $check(array_column(json_decode($body, true, flags: JSON_THROW_ON_ERROR)['rows'], 'url'), ['/staff?church=1&year=2025'], 'Readiness data escaped the user’s parish.');
    [$status, $body] = $render('/dashboard_chart?chart=shirts&year=2024', $user);
    $check($status, StatusCode::Ok, 'Shirt demand did not load by year.');
    $check(array_column(json_decode($body, true, flags: JSON_THROW_ON_ERROR)['rows'], 'label'), ['S', 'L'], 'Shirt demand ignored its edition filter.');
    [$status, $body] = $render('/dashboard_chart?chart=history&year=2024', $user);
    $check($status, StatusCode::Ok, 'Participation history did not load.');
    $check(
        array_column(json_decode($body, true, flags: JSON_THROW_ON_ERROR)['rows'], 'label'),
        ['2024', '2025', "$currentYear (finora)"],
        'History was cut off early or included a future edition.',
    );
    [$status, $body] = $render('/dashboard_chart?chart=tournaments&year=2025', $user);
    $check($status, StatusCode::Ok, 'Tournament readiness did not load.');
    $check(array_keys(json_decode($body, true, flags: JSON_THROW_ON_ERROR)['groups']), ['Calcio', 'Pallavolo', 'Basket'], 'Tournament areas were missing from the endpoint.');
    [$status] = $render('/dashboard_chart?chart=shirts&year=1901', $user);
    $check($status, StatusCode::NotFound, 'An unknown edition was accepted.');
    [$status, $statistics] = $render('/statistics', $user);
    $check($status, StatusCode::Ok, 'The statistics page did not render.');
    $check(str_contains($statistics, 'id="stats-chart"') && str_contains($statistics, 'id="email-stats-chart"'), true, 'The statistics page omitted relocated charts.');
    $statisticsPage = Dom\HTMLDocument::createFromString($statistics, LIBXML_NOERROR, 'UTF-8');
    $historyCard = $statisticsPage->querySelector('#dashboard-history');
    $check($historyCard !== null, true, 'The statistics page omitted participation history.');
    $check($historyCard?->querySelector('select'), null, 'History displayed a year selector.');
    $check(str_contains($statistics, 'aria-labelledby="chart-details-history"'), true, 'Participation history omitted its details modal.');
    $check($statisticsPage->querySelector('#dashboard-shirts select') !== null, true, 'The statistics page omitted the shirt demand edition selector.');
    $check(str_contains($statistics, 'aria-labelledby="chart-details-shirts"'), true, 'The shirt demand chart omitted its details modal.');
    $db->execute_query('DELETE FROM `edition` WHERE `year` = ?', [$currentYear]);
    [$status, $home] = $render('/', $user);
    $check($status, StatusCode::Ok, 'The dashboard did not render without a current edition.');
    $document = Dom\HTMLDocument::createFromString($home, LIBXML_NOERROR, 'UTF-8');
    $check(trim($document->querySelector('main h1')->textContent), 'Panoramica', 'The heading did not fall back without a current edition.');
} finally {
    $db->query('DROP PROCEDURE ParishIssues');
}

echo "Dashboard statistics checks passed.\n";
