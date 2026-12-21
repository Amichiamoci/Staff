<?php

declare(strict_types=1);

use Richie314\SimpleMvc\Http\StatusCode;
use Richie314\SimpleMvc\Routers\Router;
use Richie314\SimpleVirtualFS\VirtualFilesystem;

use Amichiamoci\Controllers\{ApiController, EmailController, EventController, HomeController, LoginController, SportController, StatsController, UserController};
use Amichiamoci\Models\{Person, User};
use Amichiamoci\Utils\Database;

require dirname(__DIR__) . '/vendor/autoload.php';

define('SITE_NAME', 'Staff fixture');
define('MAIN_SITE_URL', 'https://example.invalid');
define('RECAPTCHA_PUBLIC_KEY', '');
define('DOMAIN', 'example.invalid');
$_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__);
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

function fixtureDatabase(int $port): mysqli
{
    $db = new mysqli('127.0.0.1', 'root', '', getenv('MYSQL_DATABASE') ?: 'fixture', $port);
    $name = 'fixture_' . bin2hex(random_bytes(8));
    $db->query("CREATE DATABASE `$name`");
    register_shutdown_function(static fn() => $db->query("DROP DATABASE `$name`"));
    $db->select_db($name);

    // DELIMITER belongs to the command-line client.
    $sql = preg_replace('/^DELIMITER .*$/m', '', Database::GetSchema());
    $db->multi_query(preg_replace('/;?\h*\/\/\h*$/m', ';', $sql));
    while ($db->more_results()) {
        $db->next_result();
    }
    Database::ConfigureConnection($db);
    return $db;
}

function check(bool $valid, string $message): void
{
    if (!$valid) {
        throw new RuntimeException($message);
    }
}

function fixturePerson(mysqli $db, string $email): int
{
    return Person::CreateOrUpdate($db, 'Fixture', 'Person', '2000-01-01', 'Fixture', null,
        $email, bin2hex(random_bytes(8)), 1, '2099-01-01', 'staff:///fixture.pdf');
}

function request(mysqli $db, string $path, StatusCode $expected, ?array $post = null, ?User $user = null): string
{
    $_SERVER['REQUEST_METHOD'] = $post === null ? 'GET' : 'POST';
    $_SERVER['CONTENT_TYPE'] = 'application/x-www-form-urlencoded';
    $_POST = $post ?? [];
    $router = new Router(applicationInstallationPath: dirname(__DIR__));
    foreach ([
        '/' => HomeController::class,
        '/stats' => StatsController::class,
        '/sport' => SportController::class,
        '/login' => LoginController::class,
        '/api' => ApiController::class,
        '/email' => EmailController::class,
        '/events' => EventController::class,
        '/user' => UserController::class,
    ] as $base => $controller) {
        $router->AddController($controller, $base);
    }
    $router->SetDbConnection($db);
    $router->SetDefaultVariable('api_routes_enabled', true);
    $router->SetDefaultVariable('files', new VirtualFilesystem());
    if ($user !== null) {
        $router->SetUser($user);
    }
    ob_start();
    try {
        $status = $router->Dispatch($path);
        check($status === $expected, strtok($path, '?') . " returned {$status->value}, expected {$expected->value}.");
        return ob_get_contents();
    } finally {
        ob_end_clean();
    }
}
