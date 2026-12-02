<?php

declare(strict_types=1);

use Richie314\SimpleMvc\Http\StatusCode;
use Richie314\SimpleMvc\Routers\Router;

use Amichiamoci\Controllers\HomeController;
use Amichiamoci\Models\{Committee, Parish, User};

require __DIR__ . '/fixture.php';

if (($argv[2] ?? '') === '--non-admin') {
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = [
        'operation' => 'delete',
        'id' => '1',
    ];
    $router = new Router(applicationInstallationPath: dirname(__DIR__));
    $router->AddController(HomeController::class, '/');
    $router->SetUser(new User(2, 'Fixture ordinary user', time()));
    ob_start();
    register_shutdown_function(static function (): void {
        ob_end_clean();
        exit(http_response_code() === 401 ? 0 : 1);
    });
    $router->Dispatch('/' . $argv[3]);
    exit(1);
}

$db = fixtureDatabase((int)$argv[1]);
$admin = new User(1, 'Fixture admin', time(), admin: true);
foreach ([
    '/parrocchie' => Parish::class,
    '/commissioni' => Committee::class,
] as $path => $model) {
    request($db, $path, StatusCode::Ok, user: $admin);
    $form = [
        'operation' => 'save',
        'nome' => 'Fixture <name>',
        'csrf_token' => $_SESSION['account_csrf_token'],
    ];
    request($db, $path, StatusCode::SeeOther, $form, $admin);
    $html = request($db, $path, StatusCode::Ok, user: $admin);
    check(str_contains($html, 'Fixture &lt;name&gt;'), 'Directory name did not render safely.');
    $id = array_column($model::All($db), 'Id', 'Name')['Fixture <name>'];
    request($db, $path, StatusCode::SeeOther, [
        'operation' => 'delete',
        'id' => $id,
        'csrf_token' => $form['csrf_token'],
    ], $admin);
    check($model::ById($db, $id) === null, 'Unused entry was not removed.');
}
echo "Directory checks passed.\n";
