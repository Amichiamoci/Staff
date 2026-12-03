<?php

use Amichiamoci\Controllers\UserController;
use Amichiamoci\Models\User;
use Amichiamoci\Utils\Email;

require dirname(__DIR__) . '/vendor/autoload.php';

define('SITE_NAME', 'Fixture staff');
define('MAIN_SITE_URL', 'https://example.invalid');
unset($_ENV['DOMAIN_FILE'], $_ENV['DOMAIN']);
$controllerClass = new ReflectionClass(UserController::class);
$controller = $controllerClass->newInstanceWithoutConstructor();
$controllerClass->getProperty('PathPrefix')->setValue($controller, '/staff');
$welcome = $controllerClass->getMethod('welcome_email');
$user = new User(1, 'fixture@example.invalid', 0);
$password = 'fixture<&>';
foreach ([null, 'invalid/path', "portal.example.invalid\n"] as $domain) {
    if ($domain !== null) {
        $_ENV['DOMAIN'] = $domain;
    }
    $body = $welcome->invoke($controller, $user, $password);
    $html = Email::Render('Creazione utente', $body, inlineBanner: true);
    if (!str_contains($html, htmlspecialchars($password)) || !str_contains($html, $user->Email)
        || !str_contains($html, 'src="cid:staff-banner"')
        || str_contains($body, 'href=') !== ($domain === "portal.example.invalid\n")
        || ($domain === "portal.example.invalid\n" && !str_contains($body, 'https://portal.example.invalid/staff'))) {
        throw new RuntimeException('Welcome email content or portal link is incorrect.');
    }
}
echo "Welcome email checks passed.\n";
