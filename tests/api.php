<?php

use Richie314\SimpleMvc\Http\StatusCode;

use Amichiamoci\Models\Api\Token;
use Amichiamoci\Models\{Event, EventParticipant, ShirtSize, User};

require __DIR__ . '/fixture.php';

$db = fixtureDatabase((int)$argv[1]);
request($db, '/api/events', StatusCode::NotAuthorized);
$app = Token::New($db, 'Fixture');
$_SERVER['HTTP_APP_BEARER'] = $app->Key;
$edition = json_decode(request($db, '/api/edition', StatusCode::Ok), true, flags: JSON_THROW_ON_ERROR);
check(isset($edition['edition']['year']), 'Current edition details are missing.');
request($db, '/api/event', StatusCode::NotFound);
$person = fixturePerson($db, 'person@example.invalid');
EventParticipant::Create($db, $person, null, null, 1, ShirtSize::M, (int)date('Y'));
$session = json_decode(request($db, '/api/login', StatusCode::Ok, [
    'email' => 'person@example.invalid',
]), true, flags: JSON_THROW_ON_ERROR)['session'];

$admin = new User(1, 'admin@example.invalid', time(), admin: true);
$staff = new User(2, 'staff@example.invalid', time());
request($db, '/events/admin', StatusCode::Ok, user: $admin);
$schedule = [
    'name' => 'Fixture lunch',
    'start' => '2099-01-01T12:00',
    'parish' => 1,
    'registration_label' => 'Segnala partecipazione',
    'show_food_needs' => 1,
];
request($db, '/events/admin', StatusCode::BadRequest, $schedule, $admin);
$schedule['csrf_token'] = $_SESSION['account_csrf_token'];
request($db, '/events/admin', StatusCode::SeeOther, $schedule, $admin);
request($db, '/events/admin', StatusCode::BadRequest, $schedule, $admin);
$event = json_decode(request($db, '/api/events', StatusCode::Ok), true, flags: JSON_THROW_ON_ERROR)[0];
check($event['registration_label'] === 'Segnala partecipazione' && $event['show_food_needs'] == 1, 'Wrong signup form.');
$id = $event['id'];
$details = '/events/details?id=' . $id;
$entry = [
    'session' => $session,
    'event_id' => $id,
    'person_id' => $person,
];
$route = '/api/register_event';
request($db, $route, StatusCode::Forbidden, array_replace($entry, [
    'person_id' => fixturePerson($db, 'other@example.invalid'),
]));
request($db, $route, StatusCode::BadRequest, $entry + [
    'attendees' => 0,
]);
request($db, $route, StatusCode::Forbidden, array_replace($entry, [
    'session' => 'invalid',
]));
request($db, $route, StatusCode::Ok, $entry);
check(Event::Registrations($db, $id)[0]['attendees'] == 1, 'Default headcount failed.');
request($db, $route, StatusCode::Ok, $entry + [
    'attendees' => 3,
    'food_needs' => 'Fixture <note>',
]);
$rows = Event::Registrations($db, $id);
check(count($rows) === 1 && $rows[0]['attendees'] == 3 && $rows[0]['parish_id'] == 1
    && $rows[0]['created_at'], 'Replacement or parish attribution failed.');
$html = request($db, $details, StatusCode::Ok, user: $staff);
check(str_contains($html, 'Fixture &lt;note&gt;'), 'Staff list omitted the dietary note.');
request($db, '/events/admin', StatusCode::BadRequest, [
    'csrf_token' => $schedule['csrf_token'],
    'withdraw' => $id,
], $admin);
unset($schedule['name']);
$schedule['id'] = $id;
$schedule['registration_label'] = 'Iscrivi la tua squadra';
unset($schedule['show_food_needs']);
request($db, $details, StatusCode::SeeOther, $schedule, $staff);
$event = json_decode(request($db, '/api/events', StatusCode::Ok), true, flags: JSON_THROW_ON_ERROR)[0];
check($event['registration_label'] === 'Iscrivi la tua squadra' && $event['show_food_needs'] == 0, 'Wrong team form.');
request($db, $route, StatusCode::Ok, $entry + [
    'food_needs' => 'Hidden fixture note',
]);
$schedule['registration_label'] = '';
request($db, $details, StatusCode::SeeOther, $schedule, $staff);
request($db, $route, StatusCode::Forbidden, $entry);
$html = request($db, $details, StatusCode::Ok, user: $staff);
check(str_contains($html, 'Person Fixture') && !str_contains($html, 'Hidden fixture note')
    && !str_contains($html, '/events/delete_registration'), 'Closed dashboard or staff permissions incorrect.');
$event = Event::Schedule($db, $id)[0];
check($event['registration_label'] === null && !$event['registration'], 'Closed signup form still available.');
$schedule['registration_label'] = 'Segnala partecipazione';
$schedule['start'] = '2000-01-01T12:00';
$schedule['description'] = '**Pranzo**';
request($db, $details, StatusCode::SeeOther, $schedule, $staff);
request($db, $route, StatusCode::Forbidden, $entry);
check(Event::Schedule($db, $id)[0]['description'] === '**Pranzo**', 'Markdown was lost.');
$delete = '/events/delete_registration';
$html = request($db, $details, StatusCode::Ok, user: $admin);
check(str_contains($html, $delete), 'Missing admin removal action.');
$form = [
    'id' => $id,
    'person_id' => $person,
];
request($db, $delete, StatusCode::BadRequest, $form, $admin);
request($db, $delete, StatusCode::SeeOther, $form + [
    'csrf_token' => $schedule['csrf_token'],
], $admin);
check(Event::Registrations($db, $id) === [], 'Registration still exists.');
Token::Delete($db, $app->Id);
request($db, '/api/events', StatusCode::NotAuthorized);
echo "API and event integration checks passed.\n";
