<?php

use Richie314\SimpleMvc\Http\StatusCode;

use Amichiamoci\Models\{DashboardStatistics, User};

require __DIR__ . '/fixture.php';

$db = fixtureDatabase((int)$argv[1]);
$email = 'member@example.invalid';
$user = User::Create($db, $email, bin2hex(random_bytes(16)), false, fixturePerson($db, $email), 1);
request($db, '/', StatusCode::Ok, user: $user);
$readiness = DashboardStatistics::RegistrationReadiness($db, (int)date('Y'), 1);
check(is_array($readiness['rows']), 'Missing dashboard data.');
echo "Dashboard checks passed.\n";
