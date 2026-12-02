<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use Richie314\SimpleMvc\Http\StatusCode;
use Richie314\SimpleMvc\Routers\Router;
use Richie314\SimpleVirtualFS\VirtualFilesystem;

use Amichiamoci\Controllers\FileController;
use Amichiamoci\Models\{Parish, Person, ShirtSize, User};

define('SITE_NAME', 'Staff fixture');
define('MAIN_SITE_URL', 'https://example.invalid');
$_SERVER['REQUEST_METHOD'] = 'GET';

$db = new mysqli('127.0.0.1', 'root', '', getenv('MYSQL_DATABASE') ?: 'fixture', (int)($argv[1] ?? 0));
$db->query("CREATE TEMPORARY TABLE `person_extended` AS
    SELECT 11 AS id, 'Sample' AS `name`, 'Person' AS `surname`, 25 AS `age`, 'SYNTHETIC' AS `tax_code`,
    '01/01/2000' AS `birth_date`, 'Fixture' AS `birth_place`, 1 AS `document_type`,
    'drive:///document.pdf' AS `document`");
$year = (int)date('Y');
$db->query('CREATE TEMPORARY TABLE `event_participant` (`person_id` INT, `edition_year` YEAR, `medical_certificate` VARCHAR(255))');
$db->query("INSERT INTO `event_participant` VALUES (11, $year, 'drive:///certificate.pdf'), (11, " . ($year - 1) . ", NULL)");
$db->query("CREATE PROCEDURE GetParticipant(IN requested_year YEAR, IN requested_person INT)
    SELECT i.person_id AS id, 'Sample' AS `name`, 'Person' AS `surname`, 1 AS `parish_id`,
    'Fixture' AS `parish`, i.edition_year AS `year`, 'M' AS `shirt_size`, NULL AS `guardian_id`, i.`medical_certificate`
    FROM `event_participant` i
    WHERE i.edition_year = requested_year AND i.person_id = requested_person");

$directory = sys_get_temp_dir() . '/staff-access-' . bin2hex(random_bytes(12));
mkdir($directory, 0700);
try {
    $files = new VirtualFilesystem();
    $files->mountLocal('drive', $directory, key: random_bytes(32));
    foreach (['document', 'certificate'] as $name) {
        $uri = "drive:///$name.pdf";
        $files->write($uri, "$name fixture");
    }

    $router = new Router(applicationInstallationPath: dirname(__DIR__));
    $router->AddController(FileController::class, '/file');
    $router->SetDbConnection($db);
    $router->SetDefaultVariable('files', $files);

    $user = new User(101, 'User fixture', time());
    $user->Person = new Person(201, 'Person', 'Fixture', 30);
    $user->Parish = new Parish(1, 'Fixture');
    $user->ShirtSize = ShirtSize::M;
    $router->SetUser($user);

    $check = static function (string $path, StatusCode $expected, ?string $body = null) use ($router): void {
        ob_start();
        $status = $router->Dispatch($path);
        $response = ob_get_clean();
        if ($status !== $expected || ($body !== null && $response !== $body)) {
            throw new RuntimeException("Unexpected response for $path: {$status->name}");
        }
    };

    $user->ShirtSize = null;
    $check("/file/certificate?year=$year&person_id=11", StatusCode::NotFound);
    $user->ShirtSize = ShirtSize::M;
    $user->Parish = new Parish(2, 'Other');
    $check("/file/certificate?year=$year&person_id=11", StatusCode::NotFound);
    $user->Parish = new Parish(1, 'Fixture');
    $check("/file/certificate?year=$year&person_id=11", StatusCode::Ok, 'certificate fixture');
    $check('/file/document?id=11', StatusCode::NotFound);

    $router->SetUser(new User(103, 'Admin fixture', time(), admin: true));
    $check("/file/certificate?year=$year&person_id=11", StatusCode::Ok, 'certificate fixture');
    $check('/file/certificate?year=' . ($year - 1) . '&person_id=11', StatusCode::NotFound);
    $check('/file/document?id=11', StatusCode::Ok, 'document fixture');
    $check('/file/document?id=999', StatusCode::NotFound);
    $check('/file/download?name=drive%3A%2F%2F%2Fdocument.pdf', StatusCode::Ok, 'document fixture');
} finally {
    foreach (glob($directory . '/*') as $file) {
        unlink($file);
    }
    rmdir($directory);
    $db->query('DROP PROCEDURE GetParticipant');
}

echo "File authorization checks passed.\n";
