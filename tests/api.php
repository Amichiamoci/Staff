<?php

use Richie314\SimpleMvc\Http\StatusCode;

use Amichiamoci\Models\Api\Token;
use Amichiamoci\Models\{Event, Participant, ShirtSize, User};

require __DIR__ . '/fixture.php';

$db = fixtureDatabase((int)$argv[1]);
request($db, '/api/events', StatusCode::NotAuthorized);
$app = Token::New($db, 'Fixture');
$_SERVER['HTTP_APP_BEARER'] = $app->Key;
$edition = json_decode(request($db, '/api/edition', StatusCode::Ok), true, flags: JSON_THROW_ON_ERROR);
check(isset($edition['edition']['year']), 'Current edition details are missing.');
request($db, '/api/event', StatusCode::NotFound);
$email = str_repeat('a', 60) . '@' . str_repeat('b', 59) . '.invalid';
$person = fixturePerson($db, $email);
Participant::Create($db, $person, null, null, 1, ShirtSize::M, (int)date('Y'));
final class FixtureAccountMail
{
    public static array $bodies = [];
    public static bool $success = true;

    public static function Send(string $to, string $subject, string $body): bool
    {
        self::$bodies[] = $body;
        return self::$success;
    }

    public static function link(string $purpose): array
    {
        check((bool)preg_match("~https://app.example.invalid/site/#$purpose=([a-f0-9]{64})~", end(self::$bodies), $matches), 'Missing callback.');
        return [
            'token' => $matches[1],
        ];
    }
}

class_alias(FixtureAccountMail::class, Amichiamoci\Utils\Email::class);
$account = [
    'email' => $email,
];
$credentials = $account + [
    'password' => bin2hex(random_bytes(16)),
];
$base = [
    'url_base' => 'https://app.example.invalid/site',
];
request($db, '/api/login', StatusCode::BadRequest, $account);
request($db, '/api/register', StatusCode::BadRequest, [
    'email' => 'x' . $email,
] + $credentials + $base);
request($db, '/api/login', StatusCode::Forbidden, $credentials);
request($db, '/api/register', StatusCode::BadRequest, $credentials + [
    'url_base' => 'http://app.example.invalid/site',
]);
FixtureAccountMail::$success = false;
request($db, '/api/register', StatusCode::ServerError, $credentials + $base);
check(!$db->query('SELECT * FROM `web_app_user`')->num_rows, 'Failed delivery left an account.');
FixtureAccountMail::$success = true;
request($db, '/api/register', StatusCode::Ok, [
    'email' => ' ' . strtoupper($email) . ' ',
] + $credentials + $base);
$link = FixtureAccountMail::link('register');
request($db, '/api/login', StatusCode::Forbidden, $credentials);
$db->query('UPDATE `web_app_verification_token`
    SET `issued_at` = CURRENT_TIMESTAMP(6) - INTERVAL 2 HOUR');
request($db, '/api/verify', StatusCode::Forbidden, $link);
request($db, '/api/register', StatusCode::Ok, $credentials + $base);
$link = FixtureAccountMail::link('register');
$other = Token::New($db, 'Other fixture');
$_SERVER['HTTP_APP_BEARER'] = $other->Key;
request($db, '/api/verify', StatusCode::Forbidden, $link);
$_SERVER['HTTP_APP_BEARER'] = $app->Key;
request($db, '/api/reset_password', StatusCode::Forbidden, $link);
$verified = json_decode(request($db, '/api/verify', StatusCode::Ok, $link), true, flags: JSON_THROW_ON_ERROR);
check($verified['email'] === $account['email'] && isset($verified['people'][0], $verified['session']), 'Invalid verification response.');
request($db, '/api/verify', StatusCode::Forbidden, $link);
$change = $account + [
    'new_password' => bin2hex(random_bytes(16)),
];
request($db, '/api/change_password', StatusCode::Forbidden, $change);
request($db, '/api/change_password', StatusCode::Ok, $change + [
    'old_password' => $credentials['password'],
]);
request($db, '/api/login', StatusCode::Forbidden, $credentials);
request($db, '/api/recover_password', StatusCode::Ok, $account + $base);
$reset = FixtureAccountMail::link('recover');
request($db, '/api/verify', StatusCode::Forbidden, $reset);
request($db, '/api/reset_password', StatusCode::BadRequest, $reset);
request($db, '/api/reset_password', StatusCode::Ok, $reset + [
    'new_password' => $credentials['password'],
]);
request($db, '/api/reset_password', StatusCode::Forbidden, $reset);
$oidc = [
    'email' => 'openid@example.invalid',
    'trusted_source' => 'OpenID',
];
$count = count(FixtureAccountMail::$bodies);
request($db, '/api/register', StatusCode::Ok, $credentials + $base);
request($db, '/api/recover_password', StatusCode::Ok, $base + [
    'email' => 'missing@example.invalid',
]);
request($db, '/api/login', StatusCode::BadRequest, $oidc + $credentials);
check(count(FixtureAccountMail::$bodies) === $count, 'Unexpected account email.');
request($db, '/api/login', StatusCode::Ok, $oidc);
request($db, '/api/login', StatusCode::Ok, $oidc);
check(count(FixtureAccountMail::$bodies) === $count + 1, 'Expected one welcome email.');
$pending = [
    'email' => 'pending@example.invalid',
];
request($db, '/api/register', StatusCode::Ok, $pending + $credentials + $base);
$pendingLink = FixtureAccountMail::link('register');
request($db, '/api/login', StatusCode::Ok, $pending + $oidc);
request($db, '/api/verify', StatusCode::Forbidden, $pendingLink);
request($db, '/api/login', StatusCode::Forbidden, $pending + $credentials);
request($db, '/api/login', StatusCode::Ok, $account + $oidc);
$session = json_decode(request($db, '/api/login', StatusCode::Ok, $credentials), true, flags: JSON_THROW_ON_ERROR)['session'];

$admin = new User(1, 'admin@example.invalid', time(), admin: true);
Token::Authenticate($db, $app->Key, '192.0.2.42');
Token::Authenticate($db, $app->Key, '192.0.2.42');
Token::New($db, 'Unused fixture');
Token::Authenticate($db, $app->Key, '2001:db8::1');
Token::Authenticate($db, $other->Key, '192.0.2.42');
$usage = Token::Usage($db);
check($usage['byIp']['192.0.2.42'] === 3 && $usage['byIp']['other'] >= 1, 'Incorrect request grouping by IP.');
check(array_sum($usage['byToken']) === array_sum($usage['byIp'])
    && array_key_first($usage['byToken']) === $app->Id, 'Incorrect token ranking.');
check(count($usage['recent']) <= 5 && $usage['recent'][0]['last_usage'] === max(array_column($usage['recent'], 'last_usage')), 'Incorrect recent activity.');
$pages = [
    'admin' => 'Token dell’applicazione web',
    'users' => 'Utenti dell’applicazione web',
    'logins' => 'Accessi all’applicazione web',
];
foreach ($pages as $route => $heading) {
    $html = request($db, "/api/$route", StatusCode::Ok, user: $admin);
    check(str_contains($html, ">$heading</h1>"), 'Incorrect API heading.');
    check(preg_match('~<nav[^>]+aria-label="Amministrazione API"[^>]*>(.*?)</nav>~s', $html, $banner) === 1, 'Missing API banner.');
    check(preg_match('~<nav[^>]+id="portal-nav"[^>]*>(.*?)</nav>~s', $html, $navbar) === 1, 'Missing portal navbar.');
    foreach (array_keys($pages) as $path) {
        $href = 'href="/api/' . $path . '"';
        check(str_contains($banner[1], $href) && str_contains($navbar[1], $href), 'Missing API navigation link.');
    }
    check(preg_match('~href="/api/' . $route . '"[^>]*aria-current="page"~', $banner[1]) === 1, 'Incorrect active API link.');
    if ($route === 'admin') {
        foreach (['Token API', 'Utenti App', 'Accesso App'] as $label) {
            check(str_contains($navbar[1], $label), 'Missing API navbar label.');
        }
        check(!str_contains($navbar[1], 'API dell’applicazione web'), 'Unexpected navbar heading.');
        check(strpos($html, 'data-bs-target="#usage-' . $app->Id . '"') < strpos($html, 'id="usage-title"'), 'Usage cards must follow token controls.');
        check(str_contains($html, 'Token più utilizzati') && str_contains($html, 'Origini più attive')
            && str_contains($html, 'Ultima attività per token e IP')
            && str_contains($html, '#' . $app->Id . ' Fixture'), 'Missing usage rankings.');
        check(str_contains($html, 'data-bs-target="#usage-' . $app->Id . '"'), 'Missing usage control.');
        check(preg_match('~id="usage-' . $app->Id . '".*?<tbody>(.*?)</tbody>~s', $html, $modal) === 1
            && str_contains($modal[1], 'data-copy-feedback="IP copiato"')
            && preg_match('~ip-192\.0\.2\.42\.html".*?</th>\s*<td>2</td>\s*<td>\d{2}/\d{2}/\d{4} \d{2}:\d{2}:\d{2}</td>~s', $modal[1]), 'Incorrect API usage.');
        check(str_contains($html, 'Nessuna richiesta registrata.') && !str_contains($html, $app->Key), 'Incorrect token disclosure or empty usage.');
    }
    if ($route === 'users') {
        check(str_contains($html, $oidc['email']), 'Missing web user.');
    }
}
$history = request($db, '/api/users?email=' . rawurlencode($email), StatusCode::Ok, user: $admin);
check(str_contains($history, 'Usato il') && !str_contains($history, $link['token']), 'Incorrect verification history.');
$logins = request($db, '/api/logins?email=' . rawurlencode($email), StatusCode::Ok, user: $admin);
check(str_contains($logins, $account['email']) && !str_contains($logins, $oidc['email']), 'Incorrect login history.');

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
    'session' => $verified['session'],
]));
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
