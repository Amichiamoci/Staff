<?php

declare(strict_types=1);

use Google\Client as GoogleClient;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\{HandlerStack, Middleware};
use GuzzleHttp\Psr7\Response;

use Richie314\SimpleMvc\Http\StatusCode;

use Amichiamoci\Models\{Edition, Event, InvitationSummary, Participant, ShirtSize, User};
use Amichiamoci\Utils\EventCalendar;

require __DIR__ . '/fixture.php';

$db = fixtureDatabase((int)$argv[1]);
$year = (int)date('Y');
$group = 'fixture@googlegroups.com';

// Addresses
$adminPerson = fixturePerson($db, 'admin@example.invalid');
$admin = User::Create($db, 'admin@example.invalid', bin2hex(random_bytes(16)), true, $adminPerson, 1);
$blocked = User::Create($db, 'blocked@example.invalid', bin2hex(random_bytes(16)), false, fixturePerson($db, 'blocked@example.invalid'), 1);
$db->execute_query('UPDATE `user` SET `is_blocked` = TRUE WHERE `id` = ?', [$blocked->Id]);
// Staff who take part, also as guardians, with a personal address other than the one of their account.
$helperPerson = fixturePerson($db, 'personal@example.invalid');
$helper = User::Create($db, 'helper@example.invalid', bin2hex(random_bytes(16)), false, $helperPerson, 1);
$inactivePerson = fixturePerson($db, 'inactive@example.invalid');
User::Create($db, 'inactive@example.invalid', bin2hex(random_bytes(16)), false, $inactivePerson, 1);
$helped = fixturePerson($db, 'admin@example.invalid');
foreach ([$admin, $blocked, $helper] as $user) {
    $db->execute_query('INSERT INTO `user_participation` (`user_id`, `edition_year`) VALUES (?, ?)', [$user->Id, $year]);
}
$guardian = fixturePerson($db, 'guardian@example.invalid');
$minor = fixturePerson($db, 'minor@example.invalid');
$sibling = fixturePerson($db, 'minor@example.invalid');
$invalid = fixturePerson($db, 'valid@example.invalid');
$db->execute_query('UPDATE `person` SET `email` = ? WHERE `id` = ?', [' MINOR@example.invalid ', $sibling]);
$db->execute_query('UPDATE `person` SET `email` = ? WHERE `id` = ?', ['not an address', $invalid]);
$former = fixturePerson($db, 'former@example.invalid');
$db->execute_query('INSERT INTO `edition` (`year`) VALUES (?), (?)', [$year - 1, $year + 1]);
foreach ([[$minor, $guardian, $year], [$sibling, $guardian, $year], [$invalid, null, $year], [$adminPerson, null, $year], [$helperPerson, null, $year], [$inactivePerson, null, $year], [$helped, $helperPerson, $year], [$former, null, $year - 1]] as [$person, $tutor, $edition]) {
    check(Participant::Create($db, $person, $tutor, null, 1, ShirtSize::M, $edition), 'Enrollment failed.');
}
check(Edition::GroupAddresses($db, $year) === [
    'participants' => ['guardian@example.invalid', 'inactive@example.invalid', 'minor@example.invalid'],
    'staff' => ['admin@example.invalid', 'helper@example.invalid'],
], 'Expected distinct valid addresses of participants and guardians, apart from the staff enrolled in the edition.');
$page = request($db, '/staff/group_addresses', StatusCode::Ok, user: $admin);
check(str_contains($page, 'guardian@example.invalid, inactive@example.invalid, minor@example.invalid'), 'The page must list the addresses ready to paste.');
check(str_contains($page, 'admin@example.invalid, helper@example.invalid')
    && str_contains($page, '<option') && str_contains($page, "download=\"amichiamoci-staff-$year.vcf\""),
    'Administrators must get the staff list, the years and the contacts file.');
$page = request($db, '/staff/group_addresses', StatusCode::Ok, user: $helper);
check(str_contains($page, 'admin@example.invalid, helper@example.invalid') && str_contains($page, 'data-contacts='),
    'All staff must get the staff list and the contacts file.');
check(!str_contains($page, 'guardian@example.invalid') && !str_contains($page, 'minor@example.invalid')
    && !str_contains($page, 'inactive@example.invalid') && !str_contains($page, 'Iscritti e tutori'),
    'Only administrators may see the addresses of participants and guardians.');
$contacts = Edition::StaffContacts($db, $year);
check(array_column($contacts, 'email') === ['admin@example.invalid', 'helper@example.invalid']
    && $contacts[0] === [
        'name' => 'Fixture',
        'surname' => 'Person',
        'birthday' => '2000-01-01',
        'email' => 'admin@example.invalid',
        'phone' => null,
    ], 'The contacts must hold the details of the staff enrolled in the edition.');
$page = request($db, '/staff/group_addresses?year=' . ($year - 1), StatusCode::Ok, user: $admin);
check(str_contains($page, 'former@example.invalid') && !str_contains($page, 'guardian@example.invalid')
    && !str_contains($page, 'data-contacts='), 'Each year must show only its own addresses.');
request($db, '/staff/group_addresses?year=' . ($year - 5), StatusCode::NotFound, user: $admin);

// Edition form
$route = '/staff/edizione';
request($db, $route, StatusCode::Ok, user: $admin);
$form = [
    'anno' => $year,
    'motto' => 'Fixture',
    'google_group' => ' Fixture@GoogleGroups.com ',
];
request($db, $route, StatusCode::BadRequest, $form, $admin);
$form['csrf_token'] = $_SESSION['account_csrf_token'];
request($db, $route, StatusCode::BadRequest, ['google_group' => 'not an address'] + $form, $admin);
check(Edition::FromYear($db, $year)->GoogleGroup === null, 'An invalid request must not change the edition.');
check(str_contains(request($db, $route, StatusCode::Ok, $form, $admin), $group), 'The saved group must appear on the page.');
check(Edition::FromYear($db, $year)->GoogleGroup === $group, 'The group address must be saved normalized.');
request($db, $route, StatusCode::Ok, ['google_group' => ''] + $form, $admin);
check(Edition::FromYear($db, $year)->GoogleGroup === null, 'An empty field must remove the group.');

// Invitation window
$schedule = static function (string $name, string $offset, int $edition) use ($db): int {
    $db->execute_query('INSERT INTO `event` (`name`) VALUES (?)', [$name]);
    $id = (int)$db->insert_id;
    $db->execute_query("INSERT INTO `edition_event` (`event_id`, `edition_year`, `parish`, `starts_at`)
        VALUES (?, ?, 1, CURRENT_TIMESTAMP + INTERVAL $offset)", [$id, $edition]);
    return $id;
};
$soon = $schedule('Soon', '47 HOUR', $year);
$schedule('Later', '49 HOUR', $year);
$schedule('Started', '-1 HOUR', $year);
$schedule('Edition without group', '47 HOUR', $year + 1);
check(Event::PendingInvitations($db) === [], 'An edition without a group must not invite anyone.');
$db->execute_query('UPDATE `edition` SET `google_group` = ? WHERE `year` = ?', [$group, $year]);
$pending = Event::PendingInvitations($db);
check(array_map('intval', array_column($pending, 'id')) === [$soon], 'Only events starting within two days may be invited.');

// Calendar request
$requests = [];
$json = ['Content-Type' => 'application/json'];
$stack = HandlerStack::create(new MockHandler([
    new Response(200, $json, '{}'),
    new Response(409, $json, '{"error":{"code":409,"message":"Duplicate"}}'),
    new Response(200, $json, '{}'),
    new Response(403, $json, '{"error":{"code":403,"message":"Forbidden"}}'),
]));
$stack->push(Middleware::history($requests));
$client = new GoogleClient();
$client->setHttpClient(new HttpClient(['handler' => $stack]));
$client->setAccessToken(['access_token' => 'fixture', 'expires_in' => 3600, 'created' => time()]);
$calendar = new EventCalendar($client);
$calendar->Invite($pending[0], $group);
$calendar->Invite($pending[0], $group);
$calendar->Invite([
    'registration_label' => Event::REGISTRATION_LABELS[0],
    'description' => 'Fixture',
] + $pending[0], $group);
try {
    $calendar->Invite($pending[0], $group);
    $refused = false;
} catch (Google\Service\Exception) {
    $refused = true;
}
check($refused, 'A refused invitation must be reported.');
check(str_ends_with($requests[0]['request']->getUri()->getPath(), '/calendars/primary/events')
    && $requests[0]['request']->getUri()->getQuery() === 'sendUpdates=all', 'Google must notify the group.');
[$entry, $repeated, $withSignup] = array_map(
    static fn(int $index): array => json_decode((string)$requests[$index]['request']->getBody(), true, flags: JSON_THROW_ON_ERROR),
    [0, 1, 2],
);
$start = new DateTimeImmutable($pending[0]['starts_at']);
check($entry['attendees'] === [['email' => $group]] && $entry['guestsCanSeeOtherGuests'] === false
    && $entry['guestsCanInviteOthers'] === false, 'The group must be the only guest, without access to the guest list.');
check($entry['start'] === ['dateTime' => $start->format('Y-m-d\TH:i:s'), 'timeZone' => 'Europe/Rome']
    && $entry['end']['dateTime'] === $start->modify('+2 hours')->format('Y-m-d\TH:i:s'), 'Incorrect event time.');
check(preg_match('/\A[a-v0-9]{5,1024}\z/', $entry['id']) === 1 && $entry['id'] === $repeated['id'],
    'Repeating an invitation must reuse a valid identifier.');
check($entry['description'] === '' && str_starts_with($withSignup['description'], "Fixture\n\n")
    && str_contains($withSignup['description'], "Se vuoi partecipare faccelo sapere a https://app.amichiamoci.it/eventi/$soon/partecipa"),
    'Only events with registrations must link the signup form.');

Event::MarkInvited($db, $soon, $year);
check(Event::PendingInvitations($db) === [], 'An invited event must not be invited again.');
$summary = InvitationSummary::Read($db);
check($summary->GoogleGroup === $group && $summary->InvitedEvents === 1 && $summary->PendingEvents === 0,
    'The settings must show the group and the invited events.');
echo "Event invitation checks passed.\n";
