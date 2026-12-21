<?php

use PHPMailer\PHPMailer\PHPMailer;

use Amichiamoci\Controllers\ApiController;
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
$api = new ReflectionClass(ApiController::class);
$mailer = new PHPMailer();
$mailer->CharSet = 'UTF-8';
foreach ([
    'register' => 'Conferma e accedi',
    'recover' => 'Scegli una nuova password',
] as $purpose => $action) {
    $url = "https://app.example.invalid/a&b/#$purpose=" . bin2hex(random_bytes(32));
    $body = $api->getMethod('accountLinkEmail')->invoke($api->newInstanceWithoutConstructor(), $purpose, $url);
    $html = Email::Render($action, $body, inlineBanner: true);
    if (substr_count($html, 'href="' . htmlspecialchars($url) . '"') !== 2
        || !str_contains($html, 'src="cid:staff-banner"')
        || !str_contains($html, $action)
        || !str_contains($html, '2 ore')
        || !str_contains($html, 'una sola volta')
        || !str_contains($mailer->html2text($body), $url)) {
        throw new RuntimeException("Invalid $purpose email content or callback.");
    }
}
echo "Welcome and account email checks passed.\n";
