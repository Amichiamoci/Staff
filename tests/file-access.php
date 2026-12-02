<?php

declare(strict_types=1);

use Richie314\SimpleMvc\Http\StatusCode;
use Richie314\SimpleMvc\Routers\Router;
use Richie314\SimpleVirtualFS\VirtualFilesystem;

use Amichiamoci\Controllers\FileController;
use Amichiamoci\Models\{EventParticipant, Parish, Person, ShirtSize, User};

require __DIR__ . '/fixture.php';

$_SERVER['REQUEST_METHOD'] = 'GET';
$db = fixtureDatabase((int)$argv[1]);
$year = (int)date('Y');
$id = Person::CreateOrUpdate($db, 'Fixture', 'Person', '2000-01-01', 'Fixture', null,
    'person@example.invalid', 'FIXTURE', 1, '2099-01-01', 'drive:///document.pdf');
EventParticipant::Create($db, $id, null, 'drive:///certificate.pdf', 1, ShirtSize::M, $year);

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
    $check("/file/certificate?year=$year&person_id=$id", StatusCode::NotFound);
    $user->ShirtSize = ShirtSize::M;
    $user->Parish = new Parish(2, 'Other');
    $check("/file/certificate?year=$year&person_id=$id", StatusCode::NotFound);
    $user->Parish = new Parish(1, 'Fixture');
    $check("/file/certificate?year=$year&person_id=$id", StatusCode::Ok, 'certificate fixture');
    $check("/file/document?id=$id", StatusCode::NotFound);

    $router->SetUser(new User(103, 'Admin fixture', time(), admin: true));
    $check("/file/certificate?year=$year&person_id=$id", StatusCode::Ok, 'certificate fixture');
    $check('/file/certificate?year=' . ($year - 1) . "&person_id=$id", StatusCode::NotFound);
    $check("/file/document?id=$id", StatusCode::Ok, 'document fixture');
    $check('/file/document?id=999', StatusCode::NotFound);
    $check('/file/download?name=drive%3A%2F%2F%2Fdocument.pdf', StatusCode::Ok, 'document fixture');
} finally {
    foreach (glob($directory . '/*') as $file) {
        unlink($file);
    }
    rmdir($directory);
}

echo "File authorization checks passed.\n";
