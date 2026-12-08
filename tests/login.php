<?php

use Richie314\SimpleMvc\Http\StatusCode;

use Amichiamoci\Models\User;

require __DIR__ . '/fixture.php';

$db = fixtureDatabase((int)$argv[1]);
$email = 'account@example.invalid';
$password = bin2hex(random_bytes(16));
$user = User::Create($db, $email, $password, false, fixturePerson($db, $email), 1);
check(!User::Login($db, $email, 'incorrect', 'Fixture', '127.0.0.1'), 'Invalid password accepted.');
$loginPage = request($db, '/login', StatusCode::Ok);
check(!str_contains($loginPage, 'data-install-offer'), 'Login page must not prompt for installation.');
request($db, '/login', StatusCode::SeeOther, [
    'email' => strtoupper($email),
    'password' => $password,
]);
check(User::LoadFromSession()?->Id === $user->Id, 'Session lost its user.');
$home = request($db, '/', StatusCode::Ok, user: $user);
check(str_contains($home, 'data-install-offer="'), 'The home page must offer installation after login.');
$statistics = request($db, '/statistics', StatusCode::Ok, user: $user);
check(!str_contains($statistics, 'data-install-offer'), 'An authenticated secondary page must not prompt for installation.');
check(User::LoginWithProviderEmail($db, strtoupper($email), 'Fixture', '127.0.0.1'), 'Active provider login rejected.');
check(User::LoadFromSession()?->Id === $user->Id, 'Provider login lost its session.');
check(!User::LoginWithProviderEmail($db, 'missing@example.invalid', 'Fixture', '127.0.0.1'), 'Unknown provider account accepted.');
$db->execute_query('UPDATE `user`
    SET `is_blocked` = 1
    WHERE `id` = ?', [$user->Id]);
check(!User::LoginWithProviderEmail($db, $email, 'Fixture', '127.0.0.1'), 'Blocked provider account accepted.');
echo "Login checks passed.\n";
