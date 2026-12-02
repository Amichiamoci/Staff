<?php

use Amichiamoci\Models\User;

require __DIR__ . '/fixture.php';

$db = fixtureDatabase((int)$argv[1]);
$email = 'account@example.invalid';
$password = bin2hex(random_bytes(16));
$user = User::Create($db, $email, $password, false, fixturePerson($db, $email), 1);
check(!User::Login($db, $email, 'incorrect', 'Fixture', '127.0.0.1'), 'Invalid password accepted.');
check(User::Login($db, strtoupper($email), $password, 'Fixture', '127.0.0.1'), 'Valid login rejected.');
check(User::LoadFromSession()?->Id === $user->Id, 'Session lost its user.');
echo "Login checks passed.\n";
