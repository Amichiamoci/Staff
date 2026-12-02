<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use Amichiamoci\Models\User;

$db = new mysqli('127.0.0.1', 'root', '', getenv('MYSQL_DATABASE') ?: 'fixture', (int)$argv[1]);
$db->query('SET NAMES utf8mb4 COLLATE utf8mb4_general_ci');
$db->query('CREATE TEMPORARY TABLE `user` (
    id INT PRIMARY KEY, email VARCHAR(64) UNIQUE, password VARCHAR(255), is_admin BOOL, is_blocked BOOL,
    person_id INT, parish INT
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$db->query('CREATE TEMPORARY TABLE `login_session` (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT)');
$db->query('CREATE TEMPORARY TABLE `parish` (id INT PRIMARY KEY, name VARCHAR(100), address VARCHAR(100), website VARCHAR(100))');
$db->query("INSERT INTO `parish` VALUES (1, 'Fixture parish', NULL, NULL)");
$db->query('CREATE TEMPORARY TABLE `current_user_profile` (
    `user_id` INT, `id` INT, `person_id` INT, `name` VARCHAR(100), `surname` VARCHAR(100), `age` INT,
    `tax_code` VARCHAR(64), `birth_date` DATE, `birth_place` VARCHAR(100), `phone` VARCHAR(16), `email` VARCHAR(64),
    `sex` VARCHAR(1), `document_type` INT, `document_type_name` VARCHAR(64), `document_expiry` DATE, `document` VARCHAR(100),
    `parish_id` INT, `parish` VARCHAR(100), `parish_address` VARCHAR(100), `parish_website` VARCHAR(100),
    `committee_list` VARCHAR(100), `shirt_size` VARCHAR(10)
)');
$db->query("INSERT INTO `current_user_profile` VALUES
    (1, 1, 1, 'Fixture', 'Admin', 30, 'FIXTURE', '1990-01-01', 'Fixture', NULL, NULL, 'X', 1, 'ID', NULL, '', 1, 'Fixture parish', 'Fixture address', 'https://example.invalid', '', NULL),
    (2, 2, 2, 'Fixture', 'Blocked', 30, 'FIXTURE2', '1990-01-01', 'Fixture', NULL, NULL, 'X', 1, 'ID', NULL, '', 1, 'Fixture parish', 'Fixture address', 'https://example.invalid', '', NULL)");
$db->query('CREATE PROCEDURE StartSession(IN userId INT, IN flag VARCHAR(64), IN ip VARCHAR(32))
    BEGIN
        INSERT INTO `login_session` (user_id) VALUES (userId);
        SELECT LAST_INSERT_ID() AS session_id;
    END');

try {
    $password = bin2hex(random_bytes(16));
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $db->execute_query("INSERT INTO `user` (`id`, `email`, `password`, `is_admin`, `is_blocked`, `person_id`, `parish`) VALUES (1, 'sampleaccount@demo.amichiamoci.it', ?, 0, 0, 1, 1), (2, 'blocked@demo.amichiamoci.it', ?, 0, 1, 2, 1)", [$hash, $hash]);
    $login = static fn(string $name, string $secret): bool => User::Login($db, $name, $secret, 'Fixture', '127.0.0.1');

    if ($login('missing@demo.amichiamoci.it', $password) || $login('blocked@demo.amichiamoci.it', $password) || $login('sampleaccount@demo.amichiamoci.it', 'invalid')) {
        throw new RuntimeException('Login accepted an invalid account or password.');
    }
    if (!$login('SAMPLEACCOUNT@DEMO.AMICHiamoci.IT', $password) || ($_SESSION[User::$USER_ID] ?? null) !== 1 || ($_SESSION[User::$USER_EMAIL] ?? null) !== 'sampleaccount@demo.amichiamoci.it') {
        throw new RuntimeException('A valid account could not log in across collations.');
    }
    $cachedUser = User::LoadFromSession();
    if ($cachedUser?->Person->Name !== 'Fixture' || $cachedUser->Parish->Address !== 'Fixture address'
        || $cachedUser->Parish->Website !== 'https://example.invalid') {
        throw new RuntimeException('Login did not cache the complete person and parish profile in the session.');
    }
    session_destroy();
} finally {
    $db->query('DROP PROCEDURE StartSession');
}

echo "Login checks passed.\n";
