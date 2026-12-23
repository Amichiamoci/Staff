<?php

use Richie314\SimpleMvc\Http\StatusCode;

use Amichiamoci\Models\{DashboardStatistics, Participant, ShirtSize, User};

require __DIR__ . '/fixture.php';

$db = fixtureDatabase((int)$argv[1]);
$email = 'member@example.invalid';
$user = User::Create($db, $email, bin2hex(random_bytes(16)), false, fixturePerson($db, $email), 1);
$statistics = request($db, '/stats', StatusCode::Ok, user: $user);
check(!str_contains($statistics, 'data-install-offer'), 'An authenticated secondary page must not prompt for installation.');
$readiness = DashboardStatistics::RegistrationReadiness($db, (int)date('Y'), 1);
check(is_array($readiness['rows']), 'Missing dashboard data.');
$year = (int)date('Y') - 2;
$db->execute_query('INSERT INTO `edition` (`year`) VALUES (?), (?)', [$year, $year + 1]);
$person = fixturePerson($db, 'participant@example.invalid');
foreach ([$year, $year + 1] as $edition) {
    check(Participant::Create($db, $person, null, 'staff:///fixture.pdf', 1, ShirtSize::M, $edition), 'Fixture enrollment failed.');
}
foreach ([
    ["$year-08-31", $year, 1],
    ["$year-09-01", $year, 0],
    ["$year-09-02", $year, 0],
    ["$year-09-02", $year + 1, 1],
    [null, $year, 0],
] as [$expiry, $edition, $expired]) {
    $db->execute_query('UPDATE `person` SET `document_expiry` = ? WHERE `id` = ?', [$expiry, $person]);
    $readiness = DashboardStatistics::RegistrationReadiness($db, $edition, 1);
    check($readiness['issues']['Documenti scaduti'] === $expired, 'Incorrect document expiry count.');
    check($readiness['rows'][0]['values'] === [1 - $expired, 0, 0, $expired], 'Incorrect enrollment readiness.');
}
foreach (['certificate', 'guardian', 'document'] as $problem) {
    $id = fixturePerson($db, "$problem@example.invalid");
    $db->execute_query(
        'UPDATE `person`
         SET `birth_date` = ?, `document_expiry` = ?
         WHERE `id` = ?',
        [$problem === 'document' ? '2000-01-01' : (date('Y') - 12) . '-01-01', "$year-08-31", $id],
    );
    $certificate = $problem === 'certificate' ? null : 'staff:///fixture.pdf';
    check(Participant::Create($db, $id, null, $certificate, 1, ShirtSize::M, $year), 'Overlap fixture enrollment failed.');
}
$readiness = DashboardStatistics::RegistrationReadiness($db, $year, 1);
check($readiness['rows'][0]['values'] === [1, 1, 1, 1], 'Each enrollment must appear once with its worst issue.');
check(array_values($readiness['issues']) === [1, 2, 3], 'Individual issue totals must include overlapping issues.');
$participants = request($db, "/staff?parish=1&year=$year", StatusCode::Ok, user: $user);
check(str_contains($participants, 'Partecipanti: 4') && !str_contains($participants, 'Documento scaduto!'), 'Participant list mixed with registration issues.');
$problems = request($db, $readiness['rows'][0]['url'], StatusCode::Ok, user: $user);
check(str_contains($problems, 'Iscrizioni con problemi: 3/4')
    && substr_count($problems, 'Documento scaduto!') === 3
    && !str_contains($problems, 'data-contact-name'), 'Incorrect registration issues for the selected edition.');
request($db, '/staff/problems?parish=999999', StatusCode::NotFound, user: $user);
$active = [];
foreach (['A', 'B', 'Inactive'] as $name) {
    $db->execute_query('INSERT INTO `sport` (`name`, `area`)
        VALUES (?, ?)', [$name, 'Calcio']);
    if ($name !== 'Inactive') {
        $active[] = $db->insert_id;
        $db->execute_query('INSERT INTO `tournament` (`edition_year`, `name`, `sport`, `tournament_type`)
            VALUES (?, ?, ?, 1)', [$year, "Tournament $name", $db->insert_id]);
    }
}
$chart = request($db, "/stats/dashboard_chart?chart=tournaments&year=$year", StatusCode::Ok, user: $user);
$groups = json_decode($chart, true, flags: JSON_THROW_ON_ERROR)['groups'];
check(array_column($groups, 'id') === $active && array_column($groups, 'name') === ['A', 'B'], 'Expected separate active sports within one area.');
check($groups[0]['rows'][0]['label'] === 'Tournament A' && $groups[1]['rows'][0]['values'] === [0, 0, 0], 'Missing tournaments without fixtures.');
check(DashboardStatistics::TournamentReadiness($db, $year - 1) === [], 'Inactive edition includes tournaments.');
echo "Dashboard checks passed.\n";
