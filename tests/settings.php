<?php

use Richie314\SimpleMvc\Http\StatusCode;

use Amichiamoci\Models\{Settings, User};

require __DIR__ . '/fixture.php';

$db = fixtureDatabase((int)$argv[1]);
$email = 'admin@example.invalid';
$admin = User::Create($db, $email, bin2hex(random_bytes(16)), true, fixturePerson($db, $email), 1);
$_ENV['OIDC_GOOGLE_CLIENT_ID'] = 'fixture-client-id';
$_ENV['OIDC_GOOGLE_CLIENT_SECRET'] = bin2hex(random_bytes(16));
$html = request($db, '/settings', StatusCode::Ok, user: $admin);
check(str_contains($html, 'fixture-client-id'), 'Administrator cannot see enabled provider.');
check(!str_contains($html, $_ENV['OIDC_GOOGLE_CLIENT_SECRET']), 'Settings page exposed a provider secret.');
check(!str_contains(request($db, '/', StatusCode::Ok, user: $admin), 'fixture-client-id'), 'Provider settings appeared on home page.');
$before = Settings::Read($db);
check(!$before['cron_enable_http'], 'HTTP cron should default to disabled.');
$form = [
    'name' => 'cron_enable_http',
    'enabled' => '1',
];
request($db, '/settings', StatusCode::BadRequest, $form, $admin);
$form['csrf_token'] = $_SESSION['account_csrf_token'];
request($db, '/settings', StatusCode::Ok, $form, $admin);
$before['cron_enable_http'] = true;
check(Settings::Read($db) === $before, 'Saving one setting changed other values.');
echo "Settings checks passed.\n";
