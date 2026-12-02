<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use Richie314\SimpleMvc\Http\StatusCode;
use Richie314\SimpleMvc\Routers\Router;

use Amichiamoci\Controllers\EmailController;
use Amichiamoci\Models\{Email, User};
use Amichiamoci\Utils\Email as EmailSender;

define('SITE_NAME', 'Staff fixture');
define('MAIN_SITE_URL', 'https://example.invalid');
define('DOMAIN', 'example.invalid');
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__);

$db = new mysqli('127.0.0.1', 'root', '', getenv('MYSQL_DATABASE') ?: 'fixture', (int)$argv[1]);
$schema = 'fixture_email_' . bin2hex(random_bytes(8));
$db->query("CREATE DATABASE `$schema`");
$db->select_db($schema);
register_shutdown_function(static fn() => $db->query("DROP DATABASE `$schema`"));

$db->query('CREATE TABLE email (
    id INT PRIMARY KEY, `recipient` VARCHAR(64) NOT NULL, subject VARCHAR(128),
    sent DATETIME NOT NULL, opened DATETIME, `tracking_enabled` BOOL NOT NULL
)');
for ($id = 1; $id <= 505; $id++) {
    $db->execute_query("INSERT INTO `email`
        VALUES (?, 'archive+fixture@example.invalid', CONCAT('Sample ', ?),
            DATE_ADD('2026-01-01', INTERVAL ? MINUTE), NULL, TRUE)", [$id, $id, $id]);
}
$db->query("INSERT INTO email VALUES
    (506, 'other@example.invalid', 'Same time', '2026-01-01 08:25:00', NULL, FALSE),
    (507, 'archive+fixture@example.invalid', 'Older imported email', '2025-12-31 00:00:00', NULL, TRUE)");

$db->query(file_get_contents(dirname(__DIR__) . '/Database/views/08_email_history.sql'));

$recent = Email::All($db);
$history = Email::All($db, 'archive+fixture@example.invalid');
if (count($recent) !== 500 || $recent[0]->Id !== 506 || $recent[1]->Id !== 505
    || count($history) !== 506 || $history[0]->Id !== 505 || $history[505]->Id !== 507
    || Email::Recipients($db) !== ['archive+fixture@example.invalid', 'other@example.invalid']
) {
    throw new RuntimeException('Email ordering, limit or recipient selection is incorrect.');
}

$dispatch = static function (string $path, bool $admin = true) use ($db): array {
    $router = new Router(applicationInstallationPath: dirname(__DIR__));
    $router->AddController(EmailController::class, '/email');
    $router->SetDbConnection($db);
    if ($admin) {
        $router->SetUser(new User(1, 'Fixture administrator', time(), admin: true));
    }
    ob_start();
    $status = $router->Dispatch($path);
    return [$status, ob_get_clean()];
};

[$status, $html] = $dispatch('/email/history?recipient=archive%2Bfixture%40example.invalid');
if ($status !== StatusCode::Ok || !preg_match('/value="archive\+fixture@example\.invalid"\s+selected\b/', $html)
    || !str_contains($html, 'Older imported email') || str_contains($html, 'Same time')
) {
    throw new RuntimeException('The selected recipient history was not rendered correctly.');
}

[$status, $html] = $dispatch('/email/send');
if ($status !== StatusCode::Ok || !str_contains($html, 'src="/quill/quill.js"')
    || !str_contains($html, 'href="/quill/quill.snow.css"')
    || !is_file(dirname(__DIR__) . '/Public/quill/quill.js') || !str_contains($html, 'name="csrf_token"')
) {
    throw new RuntimeException('The compose form did not include its editor and CSRF token.');
}

$procedures = file_get_contents(dirname(__DIR__) . '/Database/procedures/email.sql');
foreach (explode('//', $procedures) as $procedure) {
    if (str_starts_with(trim($procedure), 'CREATE PROCEDURE OpenedEmail(')) {
        $db->query($procedure);
        break;
    }
}

$tracked = EmailSender::Render(title: 'Fixture', content: 'Fixture', id: 505);
$untracked = EmailSender::Render(title: 'Fixture', content: 'Fixture');
if (!str_contains($tracked, '/email/heartbeat?id=505"') || str_contains($untracked, '/email/heartbeat')) {
    throw new RuntimeException('Email rendering did not distinguish unsigned tracking links from untracked messages.');
}
[$status, $pixel] = $dispatch('/email/heartbeat?id=505', admin: false);
if ($status !== StatusCode::Ok || !str_contains($pixel, '<svg')) {
    throw new RuntimeException('The tracking link did not return the image.');
}
$opened = $db->query('SELECT `id`
    FROM `email`
    WHERE `opened` IS NOT NULL
    ORDER BY `id`')->fetch_all(MYSQLI_ASSOC);
if (array_map('intval', array_column($opened, 'id')) !== [505]) {
    throw new RuntimeException('The tracking link did not record an opening for its email.');
}

$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = ['to' => 'recipient@example.invalid', 'subject' => 'Fixture', 'body' => 'Fixture'];
[$status] = $dispatch('/email/send');
if ($status !== StatusCode::BadRequest) {
    throw new RuntimeException('A send request without a CSRF token was accepted.');
}

echo "Email management checks passed.\n";
