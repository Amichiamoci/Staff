<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use Richie314\SimpleMvc\Http\StatusCode;
use Richie314\SimpleMvc\Routers\Router;

use Amichiamoci\Controllers\{StaffController, UserController};
use Amichiamoci\Models\User;

define('SITE_NAME', 'Portal fixture');
define('MAIN_SITE_URL', 'https://example.invalid');
define('RECAPTCHA_PUBLIC_KEY', '');
$_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__);

$db = new mysqli('127.0.0.1', 'root', '', getenv('MYSQL_DATABASE') ?: 'fixture', (int)$argv[1]);
$schema = 'fixture_users_' . bin2hex(random_bytes(8));
$db->query("CREATE DATABASE `$schema`");
$db->select_db($schema);
register_shutdown_function(static fn() => $db->query("DROP DATABASE `$schema`"));

$db->query('CREATE TABLE `user` (
    id INT PRIMARY KEY, email VARCHAR(64), is_admin BOOL, is_blocked BOOL DEFAULT 0,
    person_id INT, parish INT
)');
$db->query("INSERT INTO `user` VALUES
    (1, 'admin@demo.amichiamoci.it', 1, 0, 1, 9),
    (2, 'member@demo.amichiamoci.it', 0, 0, 2, 9),
    (3, 'unlinked@demo.amichiamoci.it', 0, 0, 3, 9)");
$db->query('CREATE TABLE `login_session` (
    id INT AUTO_INCREMENT PRIMARY KEY, user_id INT, time_start DATETIME,
    time_log DATETIME, user_flag VARCHAR(64), device_ip VARCHAR(32)
)');
$db->query("INSERT INTO `login_session` (user_id, time_start, time_log, user_flag, device_ip) VALUES
    (2, '2000-01-01 10:00:00', '2000-01-01 11:15:00', 'device fixture', '192.0.2.1'),
    (3, '2000-01-02 10:00:00', '2000-01-02 10:00:00', 'device fixture', NULL)");
$db->query('CREATE TEMPORARY TABLE `current_user_profile` (
    `user_id` INT, `id` INT, `person_id` INT, `name` VARCHAR(100), `surname` VARCHAR(100), `age` INT,
    `tax_code` VARCHAR(32), `birth_date` DATE, `birth_place` VARCHAR(100), `phone` VARCHAR(16), `email` VARCHAR(64),
    `sex` VARCHAR(1), `document_type` INT, `document_type_name` VARCHAR(64), `document_expiry` DATE, `document` VARCHAR(100),
    `parish_id` INT, `parish` VARCHAR(100), `parish_address` VARCHAR(100), `parish_website` VARCHAR(100),
    `committee_list` VARCHAR(100), `shirt_size` VARCHAR(10)
)');
$db->query("INSERT INTO `current_user_profile` VALUES
    (1, 1, 1, 'Admin', 'Fixture', 30, 'FIXTURECF0000001', '1990-01-01', 'Fixture', NULL, NULL, 'X', 1, 'ID', NULL, '', 9, 'Parish fixture', 'Address fixture', 'https://example.invalid', '', NULL),
    (2, 2, 2, 'Staff', '<fixture>', 30, 'FIXTURECF0000002', '1990-01-01', 'Fixture', NULL, 'member@demo.amichiamoci.it', 'X', 1, 'ID', NULL, '', 9, 'Parish fixture', 'Address fixture', 'https://example.invalid', 'Outreach', 'M'),
    (3, 3, 3, 'Historical', 'fixture', 40, 'FIXTURECF0000003', '1980-01-01', 'Fixture', NULL, NULL, 'X', 1, 'ID', NULL, '', 9, 'Parish fixture', 'Address fixture', 'https://example.invalid', '', NULL)");
$db->query('CREATE TEMPORARY TABLE `parish` (id INT PRIMARY KEY, name VARCHAR(100), address VARCHAR(100), website VARCHAR(100))');
$db->query("INSERT INTO `parish` VALUES (9, 'Parish fixture', 'Address fixture', 'https://example.invalid')");
$db->query('CREATE TEMPORARY TABLE users_extended (
    id INT, email VARCHAR(64), last_seen_time DATETIME, is_admin BOOL, is_blocked BOOL,
    `person_id` INT, parish INT, full_name VARCHAR(100)
)');
$db->query("INSERT INTO users_extended VALUES
    (2, 'member@demo.amichiamoci.it', '2000-01-01 11:15:00', 0, 0, 2, 9, 'Staff <fixture>'),
    (3, 'unlinked@demo.amichiamoci.it', NULL, 0, 0, 3, 9, 'Historical fixture')");
$db->query(file_get_contents(dirname(__DIR__) . '/Database/views/09_user_sessions.sql'));

$procedures = [
    'BanUser' => 'IN account_id INT) UPDATE `user` SET is_blocked = 1 WHERE id = account_id',
    'RestoreUser' => 'IN account_id INT) UPDATE `user` SET is_blocked = 0 WHERE id = account_id',
];
$created = [];
try {
    foreach ($procedures as $name => $definition) {
        $db->query("CREATE PROCEDURE $name($definition");
        $created[] = $name;
    }

    $dispatch = static function (User $user, string $path, ?array $post = null) use ($db): array {
        $_SERVER['REQUEST_METHOD'] = $post === null ? 'GET' : 'POST';
        $_POST = $post ?? [];
        $router = new Router(pathPrefix: '/portal', applicationInstallationPath: dirname(__DIR__));
        $router->AddController(UserController::class, '/user');
        $router->AddController(StaffController::class, '/staff');
        $router->SetDbConnection($db);
        $router->SetUser($user);
        ob_start();
        $status = $router->Dispatch('/portal' . $path);
        return [$status, ob_get_clean()];
    };

    $admin = new User(1, 'admin@demo.amichiamoci.it', time(), admin: true);
    $member = new User(2, 'member@demo.amichiamoci.it', time());
    $loadedMember = User::ById($db, 2);
    if ($loadedMember?->Parish->Address !== 'Address fixture'
        || $loadedMember->Parish->Website !== 'https://example.invalid') {
        throw new RuntimeException('The user profile did not hydrate the complete parish without a separate profile lookup.');
    }
    [$status, $html] = $dispatch($member, '/user/me');
    if ($status !== StatusCode::Ok || !str_contains($html, 'Staff &lt;fixture&gt;')
        || !str_contains($html, 'Parish fixture') || !str_contains($html, 'Outreach')
        || !str_contains($html, '75 min')
        || str_contains($html, 'Gestione account') || str_contains($html, 'device fixture')
    ) {
        throw new RuntimeException('The account page did not show the merged person and parish profile with login history.');
    }

    [$status] = $dispatch($member, '/user/view?id=3');
    if ($status !== StatusCode::NotAuthorized) {
        throw new RuntimeException('A regular user could open another account.');
    }

    [$status, $html] = $dispatch($admin, '/user/activity');
    $latest = strpos($html, '/portal/user/view?id=3');
    $earlier = strpos($html, '/portal/user/view?id=2');
    if ($status !== StatusCode::Ok || $latest === false || $earlier === false || $latest >= $earlier) {
        throw new RuntimeException('The activity page did not show the newest login first with account links.');
    }

    [$status, $html] = $dispatch($admin, '/user/all');
    if ($status !== StatusCode::Ok || !str_contains($html, 'member@demo.amichiamoci.it')
        || !str_contains($html, 'Parish fixture') || !str_contains($html, 'Outreach')
        || str_contains($html, 'Nessuna associazione')
    ) {
        throw new RuntimeException('The accounts directory did not show the merged user and staff profile.');
    }

    [$status, $html] = $dispatch($admin, '/user/view?id=2');
    $token = $_SESSION['account_csrf_token'];
    if ($status !== StatusCode::Ok || !str_contains($html, 'action="/portal/user/ban"')
        || str_contains($html, 'action="/portal/user/restore"')
    ) {
        throw new RuntimeException('An enabled account did not show only the block action.');
    }

    [$status] = $dispatch($admin, '/user/ban', ['target_id' => '2']);
    if ($status !== StatusCode::BadRequest || User::ById($db, 2)->IsBanned) {
        throw new RuntimeException('A block request without the account form token was accepted.');
    }

    [$status] = $dispatch($admin, '/user/ban', ['target_id' => '1', 'csrf_token' => $token]);
    if ($status !== StatusCode::BadRequest || User::ById($db, 1)->IsBanned) {
        throw new RuntimeException('An administrator could block their own account.');
    }

    [$status, $html] = $dispatch($admin, '/user/ban', ['target_id' => '2', 'csrf_token' => $token]);
    if ($status !== StatusCode::Ok || !User::ById($db, 2)->IsBanned
        || !str_contains($html, 'action="/portal/user/restore"') || str_contains($html, 'action="/portal/user/ban"')
    ) {
        throw new RuntimeException('Blocking an account did not update its status and available action.');
    }

    [$status] = $dispatch($admin, '/user/restore', ['target_id' => '2', 'csrf_token' => $token]);
    if ($status !== StatusCode::Ok || User::ById($db, 2)->IsBanned) {
        throw new RuntimeException('Restoring an account did not enable it.');
    }
} finally {
    foreach ($created as $name) {
        $db->query("DROP PROCEDURE $name");
    }
}

echo "Account management checks passed.\n";
