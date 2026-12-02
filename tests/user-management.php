<?php

use Richie314\SimpleMvc\Http\StatusCode;

use Amichiamoci\Models\User;

require __DIR__ . '/fixture.php';

$db = fixtureDatabase((int)$argv[1]);
foreach (['admin', 'member'] as $role) {
    $email = "$role@example.invalid";
    $accounts[$role] = User::Create($db, $email, bin2hex(random_bytes(16)), $role === 'admin', fixturePerson($db, $email), 1);
}
$admin = $accounts['admin'];
$member = $accounts['member'];
request($db, "/user/view?id=$admin->Id", StatusCode::NotAuthorized, user: $member);
request($db, "/user/view?id=$member->Id", StatusCode::Ok, user: $admin);
$form = [
    'target_id' => $member->Id,
];
request($db, '/user/ban', StatusCode::BadRequest, $form, $admin);
$form['csrf_token'] = $_SESSION['account_csrf_token'];
request($db, '/user/ban', StatusCode::Ok, $form, $admin);
check(User::ById($db, $member->Id)->IsBanned, 'Account still enabled.');
request($db, '/user/restore', StatusCode::Ok, $form, $admin);
check(!User::ById($db, $member->Id)->IsBanned, 'Account still blocked.');
echo "Account checks passed.\n";
