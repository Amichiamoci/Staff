<?php

use Richie314\SimpleMvc\Http\StatusCode;

use Amichiamoci\Models\User;

require __DIR__ . '/fixture.php';

$db = fixtureDatabase((int)$argv[1]);
$db->query("INSERT INTO `email` (`recipient`, `subject`) VALUES ('fixture@example.invalid', 'Example subject')");
$id = $db->insert_id;
$admin = new User(1, 'Fixture admin', time(), admin: true);
$html = request($db, '/email/history?recipient=fixture%40example.invalid', StatusCode::Ok, user: $admin);
check(str_contains($html, 'Example subject'), 'Recipient history omitted the email.');
request($db, '/email/heartbeat?id=' . $id, StatusCode::Ok);
check($db->query('SELECT `opened` FROM `email`')->fetch_column() !== null, 'Tracking failed.');
request($db, '/email/send', StatusCode::BadRequest, [
    'to' => 'recipient@example.invalid',
    'subject' => 'Example',
    'body' => 'Example',
], $admin);
echo "Email checks passed.\n";
