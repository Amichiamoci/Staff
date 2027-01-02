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
check(str_contains($html, 'Inviti di Google Calendar') && str_contains($html, 'Non configurate'),
    'Administrators must see that the calendar credentials are missing.');
check(!str_contains(request($db, '/', StatusCode::Ok, user: $admin), 'fixture-client-id'), 'Provider settings appeared on home page.');
// Databases created by earlier releases still hold the retired HTTP cron switch.
$db->query("INSERT INTO `settings` (`name`, `enabled`) VALUES ('cron_enable_http', TRUE)");
$html = request($db, '/settings', StatusCode::Ok, user: $admin);
check(!str_contains($html, 'cron_enable_http'), 'The retired HTTP cron switch must not be shown.');
$before = Settings::Read($db);
check(!$before['email_tracking_enabled'], 'Email tracking should default to disabled.');
$form = [
    'name' => 'email_tracking_enabled',
    'enabled' => '1',
];
request($db, '/settings', StatusCode::BadRequest, $form, $admin);
$form['csrf_token'] = $_SESSION['account_csrf_token'];
request($db, '/settings', StatusCode::Ok, $form, $admin);
$before['email_tracking_enabled'] = true;
check(Settings::Read($db) === $before, 'Saving one setting changed other values.');
$form['name'] = 'cron_enable_http';
request($db, '/settings', StatusCode::BadRequest, $form, $admin);

$path = '/duplicate_emails';
check(str_contains($html, $path), 'Admin settings must link to shared email management.');
$shared = 'shared@example.invalid';
$keeper = fixturePerson($db, $shared);
$other = fixturePerson($db, $shared);
$db->execute_query('UPDATE `person` SET `email` = ? WHERE `id` = ?', [' SHARED@example.invalid ', $other]);
$page = request($db, $path, StatusCode::Ok, user: $admin);
foreach ([$keeper, $other] as $id) {
    check(str_contains($page, "id=\"keeper-$id\""), 'Each person sharing the address must be selectable.');
}
$choice = [
    'email' => $shared,
    'keeper' => (string)$keeper,
    'members' => "$keeper,$other",
];
request($db, $path, StatusCode::BadRequest, $choice, $admin);
$choice['csrf_token'] = $_SESSION['account_csrf_token'];
request($db, $path, StatusCode::SeeOther, array_replace($choice, [
    'keeper' => (string)$admin->Person->Id,
]), $admin);
$third = fixturePerson($db, $shared);
request($db, $path, StatusCode::SeeOther, $choice, $admin);
check((int)$db->execute_query('SELECT COUNT(*) FROM `person` WHERE LOWER(TRIM(`email`)) = ?', [$shared])->fetch_column() === 3,
    'A stale group or unrelated keeper must leave all addresses intact.');
$choice['members'] .= ",$third";
request($db, $path, StatusCode::SeeOther, $choice, $admin);
check($db->execute_query('SELECT `email` FROM `person` WHERE `id` = ?', [$keeper])->fetch_column() === $shared
    && (int)$db->execute_query('SELECT COUNT(*) FROM `person` WHERE `id` IN (?, ?) AND `email` IS NULL', [$other, $third])->fetch_column() === 2,
    'Only the chosen person may keep the shared email.');
check(str_contains(request($db, $path, StatusCode::Ok, user: $admin), 'Nessun indirizzo email condiviso.'), 'Resolved groups must disappear.');
foreach ([2, 4, 3, 5, 6] as $count) {
    for ($i = 0; $i < $count; $i++) {
        fixturePerson($db, "group-$count@example.invalid");
    }
}
$page = request($db, $path, StatusCode::Ok, user: $admin);
$document = new DOMDocument();
@$document->loadHTML($page);
$cards = (new DOMXPath($document))->query('//form[.//input[@name="keeper"]]');
check($cards->length === 5, 'Expected one card per shared address.');
foreach ([6, 5, 4, 3, 2] as $index => $count) {
    $card = $cards->item($index);
    check(str_contains($card->textContent, "group-$count@example.invalid"), 'Largest email groups must appear first.');
    $classes = explode(' ', $card->getAttribute('class'));
    check(in_array('border-danger', $classes, true) === ($count >= 5)
        && in_array('border-warning', $classes, true) === ($count === 3 || $count === 4),
        'Shared email card border does not match the group size.');
}
echo "Settings and shared email checks passed.\n";
