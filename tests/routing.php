<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use Amichiamoci\Controllers\{FileController, LoginController};
use Amichiamoci\Models\User;
use Richie314\SimpleVirtualFS\VirtualFilesystem;
use Richie314\SimpleMvc\Http\StatusCode;
use Richie314\SimpleMvc\Routers\Router;

define('SITE_NAME', 'Staff fixture');
define('RECAPTCHA_PUBLIC_KEY', '');
define('MAIN_SITE_URL', 'https://example.invalid');
define('DOMAIN', 'portal.example.invalid:8443');
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__);

$router = new Router(applicationInstallationPath: dirname(__DIR__));
$router->AddController(LoginController::class, '/login');
$router->AddController(FileController::class, '/file');

$_ENV['OIDC_GITHUB_CLIENT_ID'] = 'fixture-client';
$_ENV['OIDC_GITHUB_CLIENT_SECRET'] = bin2hex(random_bytes(16));
$_ENV['OIDC_GOOGLE_CLIENT_ID'] = 'incomplete-client';
ob_start();
$status = $router->Dispatch('/login');
$html = ob_get_clean();
if ($status !== StatusCode::Ok || !str_contains($html, '<form')) {
    throw new RuntimeException('Login form did not render.');
}

$project = json_decode(file_get_contents(dirname(__DIR__) . '/composer.json'), true, flags: JSON_THROW_ON_ERROR);
$version = rawurlencode($project['version']);
if (!str_contains($html, "href=\"/css/staff.css?v=$version\"") || !str_contains($html, "src=\"/js/scoreboard.js?v=$version\"")) {
    throw new RuntimeException('Application assets must use the current application version.');
}

if (!str_contains($html, 'src="/js/darkmode.js"') || !str_contains($html, 'src="/js/jQuery.bsConfirm.js"')) {
    throw new RuntimeException('Theme and confirmation library URLs must omit the application version.');
}

if (!str_contains($html, '/login/oauth?provider=github') || !str_contains($html, '/images/oidc/github.svg') || str_contains($html, 'Accedi con Google')) {
    throw new RuntimeException('Login provider visibility does not match configuration.');
}
$router->AddRouteAction('/login/callback/github', LoginController::class, '_oauthCallback');
if ($router->Dispatch('/login/oauth?provider=github') !== StatusCode::SeeOther ||
    $router->Dispatch('/login/callback/github?error=access_denied&state=' . $_SESSION['oauth_login']['state']) !== StatusCode::SeeOther) {
    throw new RuntimeException('Provider cancellation did not redirect.');
}
ob_start();
$router->Dispatch('/login');
$html = ob_get_clean();
if (!str_contains($html, 'Utente non trovato o credenziali non valide')) {
    throw new RuntimeException('Missing generic login error.');
}

ob_start();
$status = $router->Dispatch('/missing?fixture=private-query');
$html = ob_get_clean();
if ($status !== StatusCode::NotFound || str_contains($html, 'private-query')) {
    throw new RuntimeException('The error view did not handle the request safely.');
}

$fs = new VirtualFilesystem();
$fs->mountLocal('staff', sys_get_temp_dir(), name: 'Locale (Portale)');
$router->SetDefaultVariable('files', $fs);
$user = new User(1, 'Fixture administrator', time(), admin: true);
$router->SetUser($user);
$fixtureDirectory = sys_get_temp_dir() . '/staff-browser-' . bin2hex(random_bytes(12));
mkdir($fixtureDirectory, 0700);
try {
    $fs->mountLocal('drive', $fixtureDirectory, key: random_bytes(32), name: 'Google Drive');
    $fs->write('drive:///sample.txt', 'text fixture');
    $fs->write('drive:///cipher.pdf', 'encrypted fixture');

    ob_start();
    $status = $router->Dispatch('/file/list?source=drive%3A%2F%2F%2F');
    $html = ob_get_clean();
    if ($status !== StatusCode::Ok || !str_contains($html, 'sample.txt') || !str_contains($html, 'cipher.pdf')) {
        throw new RuntimeException('The file browser did not list both files.');
    }
    foreach (['sample.txt' => 'text fixture', 'cipher.pdf' => 'encrypted fixture'] as $name => $expected) {
        ob_start();
        $status = $router->Dispatch('/file/download?name=' . rawurlencode('drive:///' . $name));
        $content = ob_get_clean();
        if ($status !== StatusCode::Ok || $content !== $expected) {
            throw new RuntimeException('The administrator could not download from the encrypted source.');
        }
    }
} finally {
    $fs->delete('drive:///sample.txt');
    $fs->delete('drive:///cipher.pdf');
    rmdir($fixtureDirectory);
}

echo "Routing checks passed.\n";
