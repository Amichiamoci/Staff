<?php

use Richie314\SimpleMvc\Http\StatusCode;

use Amichiamoci\Models\User;

require __DIR__ . '/fixture.php';

$db = fixtureDatabase((int)$argv[1]);
foreach (['admin', 'member', 'recent', 'unused'] as $role) {
    $email = "$role@example.invalid";
    $accounts[$role] = User::Create($db, $email, bin2hex(random_bytes(16)), $role === 'admin', fixturePerson($db, $email), 1);
}
$admin = $accounts['admin'];
$member = $accounts['member'];
$db->execute_query(
    'INSERT INTO `user_participation` (`user_id`, `edition_year`, `shirt_size`)
     VALUES (?, YEAR(CURRENT_DATE), ?)',
    [$member->Id, 'M'],
);
foreach ([
    [$member->Id, '2024-12-31', '2024-12-31'],
    [$member->Id, '2025-01-01', '2025-01-01'],
    [$admin->Id, '2025-01-02', '2025-01-05'],
    [$accounts['recent']->Id, '2025-01-03', '2025-01-03'],
] as [$id, $start, $lastHit]) {
    $db->execute_query(
        'INSERT INTO `login_session` (`user_id`, `time_start`, `time_log`, `user_flag`)
         VALUES (?, ?, ?, ?)',
        [$id, $start, $lastHit, 'fixture'],
    );
}
$directory = request($db, '/user/all', StatusCode::Ok, user: $admin);
preg_match_all('/<tr id="user-(\d+)">/', $directory, $rows);
check(array_map('intval', $rows[1]) === [$member->Id, $accounts['recent']->Id, $admin->Id, $accounts['unused']->Id], 'Unexpected account order.');
check(str_contains($directory, 'data-sheet="Utenti"'), 'Missing user export.');
$queries = (int)$db->query("SHOW SESSION STATUS LIKE 'Com_select'")->fetch_row()[1];
$sessions = User::Activity($db);
check((int)$db->query("SHOW SESSION STATUS LIKE 'Com_select'")->fetch_row()[1] === $queries + 1, 'Expected one session query.');
check(count($sessions) === 4 && $sessions[2]->User === $sessions[3]->User
    && $sessions[2]->User->Id === $member->Id && $sessions[2]->User->IsEnrolled(), 'Session profile mismatch.');
check($member->LoginList($db)[0]->User === $member, 'Account history did not reuse its owner.');
$activity = request($db, '/user/activity', StatusCode::Ok, user: $admin);
check(str_contains($activity, 'data-sheet="Accessi"'), 'Missing activity export.');
check(str_contains($activity, 'Fixture Person') && !str_contains($activity, $member->Email), 'Activity must display the profile name.');
request($db, '/user/new', StatusCode::Ok, user: $admin);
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
