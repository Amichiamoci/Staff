<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use Richie314\SimpleMvc\Http\StatusCode;
use Richie314\SimpleMvc\Routers\Router;

use Amichiamoci\Controllers\HomeController;
use Amichiamoci\Models\{Commissione, Parrocchia, User};

define('SITE_NAME', 'Directory fixture');
define('MAIN_SITE_URL', 'https://example.invalid');
define('RECAPTCHA_PUBLIC_KEY', '');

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

$db = new mysqli('127.0.0.1', 'root', '', 'fixture', (int)$argv[1]);
$db->query('CREATE DATABASE `fixture_directories` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci');
$db->select_db('fixture_directories');
$check = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};
try {
    $db->query('CREATE TABLE `parrocchie` (
        `id`        INT PRIMARY KEY AUTO_INCREMENT,
        `nome`      VARCHAR(256) NOT NULL,
        `indirizzo` VARCHAR(256),
        `website`   VARCHAR(128)
    )');
    $db->query('CREATE TABLE `commissioni` (
        `id`   INT PRIMARY KEY AUTO_INCREMENT,
        `nome` VARCHAR(256) NOT NULL
    )');
    foreach ([
        'staffisti' => ['parrocchia', 'parrocchie'],
        'ruoli_staff' => ['commissione', 'commissioni'],
        'punteggio_parrocchia' => ['parrocchia', 'parrocchie'],
    ] as $table => [$column, $parent]) {
        $cascade = $table === 'punteggio_parrocchia' ? ' ON DELETE CASCADE' : '';
        $db->query("CREATE TABLE `$table` (`$column` INT, FOREIGN KEY (`$column`) REFERENCES `$parent` (`id`)$cascade)");
    }
    $dispatch = static function (string $path, StatusCode $expected, ?array $post = null) use ($db, $check): string {
        $_SERVER['REQUEST_METHOD'] = $post === null ? 'GET' : 'POST';
        $_POST = $post ?? [];
        $router = new Router(pathPrefix: '/fixture', applicationInstallationPath: dirname(__DIR__));
        $router->AddController(HomeController::class, '/');
        $router->SetDbConnection($db);
        $router->SetUser(new User(1, 'Fixture admin', time(), admin: true));
        ob_start();
        try {
            $check($router->Dispatch('/fixture/' . $path) === $expected, 'Unexpected directory response.');
            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    };
    foreach ([
        'parrocchie' => Parrocchia::class,
        'commissioni' => Commissione::class,
    ] as $path => $model) {
        $html = $dispatch($path, StatusCode::Ok);
        $check(str_contains($html, 'Nessun elemento registrato.'), 'Missing empty state.');
        $check(str_contains($html, 'action="/fixture/' . $path . '"'), 'Installation prefix was lost.');
        $post = [
            'csrf_token' => $_SESSION['account_csrf_token'],
            'operation' => 'save',
            'nome' => 'Fixture <name>',
        ];
        $dispatch($path, StatusCode::BadRequest, array_replace($post, [
            'csrf_token' => 'invalid',
        ]));
        foreach (['', '   ', str_repeat('x', 257)] as $name) {
            $dispatch($path, StatusCode::BadRequest, array_replace($post, [
                'nome' => $name,
            ]));
        }
        $dispatch($path, StatusCode::BadRequest, array_replace($post, [
            'operation' => 'unknown',
        ]));
        if ($path === 'parrocchie') {
            $dispatch($path, StatusCode::BadRequest, $post + [
                'website' => 'javascript:alert(1)',
            ]);
            $post += [
                'indirizzo' => 'Via <fixture>',
                'website' => 'https://example.invalid/parish',
            ];
        }
        $dispatch($path, StatusCode::SeeOther, $post);
        $entry = $model::All($db)[0];
        $id = $entry->Id;
        $html = $dispatch($path . '?id=' . $id, StatusCode::Ok);
        $check(str_contains($html, 'Fixture &lt;name&gt;'), 'Directory name was not escaped.');
        if ($path === 'parrocchie') {
            $check(str_contains($html, 'Via &lt;fixture&gt;'), 'Parish address was not loaded or escaped.');
            $check(str_contains($html, 'https://example.invalid/parish'), 'Parish website was not loaded.');
        }
        $dispatch($path, StatusCode::SeeOther, array_replace($post, [
            'id' => (string)$id,
            'nome' => 'Updated fixture',
        ]));
        $check($model::ById($db, $id)->Nome === 'Updated fixture', 'Rename failed.');
        $delete = [
            'csrf_token' => $_SESSION['account_csrf_token'],
            'operation' => 'delete',
            'id' => (string)$id,
        ];
        $dispatch($path, StatusCode::BadRequest, array_replace($delete, [
            'csrf_token' => 'invalid',
        ]));
        $dispatch($path . '?id=' . $id . '&operation=delete', StatusCode::Ok);
        $check($model::ById($db, $id) !== null, 'A GET request deleted an entry.');
        $child = $path === 'parrocchie' ? 'staffisti' : 'ruoli_staff';
        $db->query("INSERT INTO `$child` VALUES ($id)");
        $dispatch($path, StatusCode::SeeOther, $delete);
        $check($model::ById($db, $id) !== null, 'A referenced entry was deleted.');
        $db->query("DELETE FROM `$child`");
        if ($path === 'parrocchie') {
            $db->query("INSERT INTO `punteggio_parrocchia` VALUES ($id)");
            $dispatch($path, StatusCode::SeeOther, $delete);
            $check($model::ById($db, $id) !== null, 'A parish with scores was deleted.');
            $check($db->query('SELECT * FROM `punteggio_parrocchia`')->num_rows === 1, 'Scores were lost.');
            $db->query('DELETE FROM `punteggio_parrocchia`');
        }
        $dispatch($path, StatusCode::SeeOther, $delete);
        $check($model::ById($db, $id) === null, 'An unused entry could not be deleted.');
        $dispatch($path . '?id=' . $id, StatusCode::NotFound);
        $dispatch($path . '?id=0', StatusCode::BadRequest);
    }
    echo "Directory management checks passed.\n";
} finally {
    $db->query('DROP DATABASE `fixture_directories`');
}
