<?php

declare(strict_types=1);

use Richie314\SimpleMvc\Http\StatusCode;

use Amichiamoci\Models\{Participant, ShirtSize, User};

require __DIR__ . '/fixture.php';

$db = fixtureDatabase((int)$argv[1]);
$year = (int)date('Y');
$email = 'family@example.invalid';
$guardian = fixturePerson($db, $email);
$admin = User::Create($db, $email, bin2hex(random_bytes(16)), true, $guardian, 1);
$minor = fixturePerson($db, $email);
$other = fixturePerson($db, 'other@example.invalid');
$alone = fixturePerson($db, 'alone@example.invalid');
$db->execute_query('UPDATE `person`
    SET `birth_date` = CURRENT_DATE - INTERVAL 12 YEAR
    WHERE `id` IN (?, ?)', [$minor, $alone]);
foreach ([$minor, $other, $alone] as $id) {
    check(Participant::Create($db, $id, null, null, 1, ShirtSize::M, $year), 'Enrollment failed.');
}
$html = request($db, '/staff/guardians', StatusCode::Ok, user: $admin);
check(substr_count($html, 'data-guardian="') === 1 && str_contains($html, 'data-guardian="' . $guardian . '"')
    && str_contains($html, 'Nessun suggerimento'), 'Incorrect guardian suggestions.');
$payload = [
    'year' => $year,
    'person_id' => $minor,
    'guardian_id' => $guardian,
];
$route = '/staff/link_guardian';
request($db, $route, StatusCode::BadRequest, $payload, $admin);
$payload['csrf_token'] = $_SESSION['account_csrf_token'];
foreach ([
    'person_id' => $other,
    'guardian_id' => $other,
    'year' => $year - 1,
] as $field => $value) {
    request($db, $route, StatusCode::BadRequest, [
        $field => $value,
    ] + $payload, $admin);
}
request($db, $route, StatusCode::Ok, $payload, $admin);
request($db, $route, StatusCode::BadRequest, $payload, $admin);
check(Participant::ByKey($db, $year, $minor)->GuardianId === $guardian
    && Participant::ByKey($db, $year, $alone)->GuardianId === null, 'Incorrect guardian link.');
$db->execute_query('INSERT INTO `edition` (`year`) VALUES (?)', [$year - 1]);
check(Participant::Create($db, $alone, $guardian, null, 1, ShirtSize::M, $year - 1), 'Previous enrollment failed.');
$review = array_column(Participant::GuardianReview($db), null, 'person_id');
check(count($review) === 3 && (int)$review[$alone]['guardian_id'] === $guardian, 'Missing previous guardian suggestion.');
$adult = fixturePerson($db, 'alone@example.invalid');
$preferred = fixturePerson($db, 'alone@example.invalid');
$younger = fixturePerson($db, 'alone@example.invalid');
$db->execute_query('UPDATE `person`
    SET `birth_date` = CURRENT_DATE - INTERVAL 25 YEAR
    WHERE `id` IN (?, ?)', [$adult, $preferred]);
$db->execute_query('UPDATE `person`
    SET `birth_date` = CURRENT_DATE - INTERVAL 25 YEAR + INTERVAL 1 DAY
    WHERE `id` = ?', [$younger]);
$rows = Participant::GuardianReview($db);
check(count($rows) === 3 && (int)array_column($rows, 'guardian_id', 'person_id')[$alone] === $preferred,
    'Expected one row per participant and the highest eligible email match before a previous guardian.');
$db->execute_query('UPDATE `participant`
    SET `guardian` = ?
    WHERE `person_id` = ? AND `edition_year` = ?', [$other, $alone, $year]);
request($db, $route, StatusCode::BadRequest, [
    'person_id' => $alone,
] + $payload, $admin);
check(Participant::ByKey($db, $year, $alone)->GuardianId === $other, 'Overwrote a concurrent assignment.');
check((int)array_column(Participant::GuardianReview($db), 'guardian_id', 'person_id')[$alone] === $other,
    'An existing guardian must take precedence over suggestions.');
echo "Guardian checks passed.\n";
