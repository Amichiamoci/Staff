<?php

declare(strict_types=1);

use Amichiamoci\Utils\Database;
use Amichiamoci\Utils\Security;

// ====================================================================
// Command-line setup
// ====================================================================

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/vendor/autoload.php';

$_ENV += getenv();
$database = $argv[1] ?? Security::LoadEnvironmentOrFromFile('MYSQL_DATABASE', 'amichiamoci');
if ($argc > 2 || !preg_match('/^[A-Za-z0-9_][A-Za-z0-9_-]{0,63}$/D', $database)) {
    fwrite(STDERR, "Usage: php script/mock-database.php [database-name] > /tmp/portale-mock.sql\n");
    exit(1);
}

// ====================================================================
// Tax code generation
// ====================================================================

/** Computes a codice fiscale for the synthetic ASCII names and Italian birthplaces below. */
function codiceFiscale(string $first, string $last, DateTimeImmutable $birth, bool $female, string $placeCode): string
{
    $nameCode = static function (string $name, bool $isFirstName): string {
        $name = strtoupper($name);
        $consonants = preg_replace('/[AEIOU]/', '', $name);
        $vowels = preg_replace('/[^AEIOU]/', '', $name);
        if ($isFirstName && strlen($consonants) >= 4) {
            return $consonants[0] . $consonants[2] . $consonants[3];
        }
        return substr($consonants . $vowels . 'XXX', 0, 3);
    };

    $monthCode = 'ABCDEHLMPRST'[(int)$birth->format('n') - 1];
    $dayCode = sprintf('%02d', (int)$birth->format('j') + ($female ? 40 : 0));
    $body = $nameCode($last, false) . $nameCode($first, true)
        . $birth->format('y') . $monthCode . $dayCode . $placeCode;

    $oddValues = [1, 0, 5, 7, 9, 13, 15, 17, 19, 21, 2, 4, 18, 20, 11, 3, 6, 8, 12, 14, 16, 10, 22, 25, 24, 23];
    $sum = 0;
    foreach (str_split($body) as $index => $character) {
        $value = ctype_digit($character) ? (int)$character : ord($character) - ord('A');
        $sum += $index % 2 === 0 ? $oddValues[$value] : $value;
    }
    return $body . chr(ord('A') + $sum % 26);
}

// ====================================================================
// SQL insert formatting
// ====================================================================

/** Builds inserts from fixed schema identifiers and fixture values. */
function insert(string $table, array $row): string
{
    $columns = array_map(static fn(string $column): string => "`$column`", array_keys($row));
    $values = array_map(static fn(null|int|string $value): string => match (true) {
        $value === null => 'NULL',
        is_int($value) => (string)$value,
        default => "CONVERT(X'" . bin2hex($value) . "' USING utf8mb4)",
    }, $row);
    return 'INSERT INTO `' . $table . '` (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $values) . ');';
}

// ====================================================================
// Database setup and current edition
// ====================================================================

$now = new DateTimeImmutable('now', new DateTimeZone('Europe/Rome'));
$today = $now->setTime(0, 0);
$year = (int)$now->format('Y');
$statements = [
    "SET time_zone = '" . $now->format('P') . "';",
    'START TRANSACTION;',
    "INSERT INTO `edition` (`year`, `motto`)
     VALUES ($year, 'Edizione di prova'), (" . ($year - 1) . ", 'Edizione di prova precedente')
     ON DUPLICATE KEY UPDATE `motto` = VALUES(`motto`);",
    "UPDATE `parish` SET `name` = 'Parrocchia1' WHERE `id` = 1;",
    "UPDATE `settings` SET `enabled` = TRUE WHERE `name` = 'tournaments_enabled';",
];

// ====================================================================
// Parishes
// ====================================================================

for ($parish = 2; $parish <= 12; $parish++) {
    $statements[] = insert('parish', ['id' => $parish, 'name' => "Parrocchia$parish"]);
}

// ====================================================================
// Test accounts and credentials
// ====================================================================

$accounts = [
    ['mock_admin@demo.amichiamoci.it', 'admin attivo'],
    ['mock_staff@demo.amichiamoci.it', 'staff attivo'],
    ['mock_staff_incompleto@demo.amichiamoci.it', 'staff senza partecipazione'],
    ['mock_bloccato@demo.amichiamoci.it', 'staff bloccato'],
    ['mock_utente@demo.amichiamoci.it', 'account staff senza partecipazione'],
];
$credentials = [];
$passwords = [];
foreach ($accounts as $index => [$email, $status]) {
    $id = $index + 1;
    $password = bin2hex(random_bytes(12));
    $passwords[$id] = password_hash($password, PASSWORD_DEFAULT);
    $credentials[] = "$email\t$password\t$status";
}

// ====================================================================
// Synthetic people and user accounts
// ====================================================================

$firstNames = ['Maria', 'Giovanni', 'Marta', 'Pietro', 'Elisabetta', 'Matteo', 'Lucia', 'Andrea', 'Sara', 'Davide', 'Chiara', 'Luca'];
$surnames = ['Rossi', 'Russo', 'Ferrari', 'Esposito', 'Bianchi', 'Conti', 'Galli', 'Fontana', 'Marini', 'Costa', 'Moretti'];
$birthplaces = [['Livorno', 'E625'], ['Pisa', 'G702'], ['Cecina', 'C415']];
$shirts = ['S', 'M', 'L', 'XL'];
$peopleCount = 185;
for ($id = 1; $id <= $peopleCount; $id++) {
    $first = $firstNames[($id - 1) % count($firstNames)];
    $last = $surnames[($id - 1) % count($surnames)];
    [$city, $placeCode] = $birthplaces[($id - 1) % count($birthplaces)];
    $age = $id <= count($accounts) ? 32 : 12 + $id % 24;
    $birth = $today->modify("-$age years")->modify('-' . ($id - 1) . ' days');
    $email = $id <= count($accounts)
        ? $accounts[$id - 1][0]
        : ($id % 7 === 0 ? null : "profilo$id@demo.amichiamoci.it");
    $statements[] = insert('person', [
        'id' => $id,
        'name' => $first,
        'surname' => $last,
        'birth_date' => $birth->format('Y-m-d'),
        'birth_place' => $city,
        'email' => $email,
        'tax_code' => codiceFiscale($first, $last, $birth, $id % 2 === 1, $placeCode),
        'document_type' => 1,
        'document' => $id % 5 === 0 ? '' : "staff:///documenti/mock-$id.pdf",
        'document_expiry' => $id % 5 === 0 ? null : $today->modify($id % 7 === 0 ? '-1 month' : '+2 years')->format('Y-m-d'),
    ]);
    if ($id <= count($accounts)) {
        $statements[] = insert('user', [
            'id' => $id,
            'email' => $accounts[$id - 1][0],
            'password' => $passwords[$id],
            'is_admin' => (int)($id === 1),
            'is_blocked' => (int)($id === 4),
            'person_id' => $id,
            'parish' => $id,
        ]);
        if ($id <= 4 && $id !== 3) {
            $statements[] = insert('user_participation', [
                'user_id' => $id,
                'edition_year' => $year,
                'shirt_size' => $shirts[$id - 1],
            ]);
        }
        continue;
    }

    // The first 36 players fill twelve three-person team rosters.
    $playerIndex = $id - count($accounts) - 1;
    $onTeam = $playerIndex < 36;
    $enrollment = [
        'person_id' => $id,
        'parish' => $onTeam ? intdiv($playerIndex, 3) + 1 : 1 + $playerIndex % 12,
        'shirt_size' => $shirts[$id % count($shirts)],
        'guardian' => $age < 18 && $id % 3 !== 0 ? 1 + $id % count($accounts) : null,
        'medical_certificate' => $id % 4 === 0 ? null : "staff:///certificati/mock-$id.pdf",
    ];
    // Include current-only, returning, past-only and never-enrolled profiles.
    if ($onTeam || $id % 4 < 2) {
        $statements[] = insert('event_participant', $enrollment + [
            'edition_year' => $year,
        ]);
    }
    if ($id % 4 === 1 || $id % 4 === 2) {
        $statements[] = insert('event_participant', $enrollment + [
            'edition_year' => $year - 1,
        ]);
    }
}

// ====================================================================
// Staff roles
// ====================================================================

$statements[] = insert('committee', ['id' => 1, 'name' => 'Tornei']);
$statements[] = insert('user_role', [
    'committee' => 1,
    'user_id' => 2,
    'edition_year' => $year,
]);

// ====================================================================
// Scheduled events and their registrations
// ====================================================================

$events = [
    ['Festa Iniziale', 'Segnala partecipazione', true, 1, 16],
    ['Festa Finale', 'Segnala partecipazione', true, 7, 18],
    ['Caccia al tesoro', 'Iscrivi la tua squadra', false, 2, 10],
    ['Cena con delitto', 'Iscrivi la tua squadra', true, 4, 20],
];
$endOfYear = $today->setDate($year, 12, 31);
$foodNeeds = ['Senza glutine', 'Allergia alle noci', 'Pasto vegetariano'];
foreach ($events as $index => [$name, $label, $showFoodNeeds, $daysAhead, $hour]) {
    $eventId = $index + 1;
    $start = min($today->modify("+$daysAhead days"), $endOfYear)->setTime($hour, 0);
    $statements[] = insert('event', [
        'id' => $eventId,
        'name' => $name,
    ]);
    $statements[] = insert('edition_event', [
        'event_id' => $eventId,
        'edition_year' => $year,
        'parish' => $eventId,
        'starts_at' => $start->format('Y-m-d H:i:s'),
        'registration_label' => $label,
        'show_food_needs' => (int)$showFoodNeeds,
    ]);
    for ($person = 6 + $index; $person <= $peopleCount; $person += 3) {
        $statements[] = insert('event_registration', [
            'event_id' => $eventId,
            'edition_year' => $year,
            'person_id' => $person,
            'attendees' => $label === 'Iscrivi la tua squadra' ? 3 + $person % 5 : 1 + $person % 4,
            'food_needs' => $showFoodNeeds && $person % 5 === 0 ? $foodNeeds[intdiv($person, 15) % count($foodNeeds)] : null,
            'created_at' => min($now, $start)->modify("-$person minutes")->format('Y-m-d H:i:s'),
        ]);
    }
}

// ====================================================================
// Sports, teams and match fixtures
// ====================================================================

foreach ([1 => 'Calcio', 2 => 'Pallavolo', 3 => 'Basket'] as $sport => $label) {
    $statements[] = insert('sport', ['id' => $sport, 'name' => $label, 'area' => $label]);
    $statements[] = insert('tournament', ['id' => $sport, 'edition_year' => $year, 'name' => "Torneo $label", 'sport' => $sport, 'tournament_type' => 1]);
    $statements[] = insert('field', ['id' => $sport, 'name' => "Campo $label", 'address' => 'Indirizzo di prova']);

    // ----------------------------------------------------------------
    // Teams and registrations
    // ----------------------------------------------------------------

    $firstTeam = ($sport - 1) * 4 + 1;
    for ($team = $firstTeam; $team < $firstTeam + 4; $team++) {
        $statements[] = insert('team', ['id' => $team, 'name' => "Parrocchia$team $label", 'parish' => $team, 'sport' => $sport, 'edition_year' => $year]);
        $statements[] = insert('tournament_team', ['tournament' => $sport, 'team' => $team]);
        $firstMember = 6 + ($team - 1) * 3;
        for ($member = $firstMember; $member < $firstMember + 3; $member++) {
            $statements[] = insert('team_participant', ['team' => $team, 'edition_year' => $year, 'person_id' => $member]);
        }
    }

    // ----------------------------------------------------------------
    // Match schedule and scores
    // ----------------------------------------------------------------

    $played = match ($label) {
        'Calcio' => [['2', '1']],
        'Pallavolo' => [['25', '19'], ['21', '25'], ['15', '12']],
        'Basket' => [['61', '58']],
    };
    $fixtures = [
        [$now, 0, 1, [], false],
        [$now->modify('+2 hours'), 2, 3, [], false],
        [$now->modify('+4 hours'), 1, 2, [], false],
        [$now->modify('+6 hours'), 0, 3, [], false],
        [$today->modify('-1 day')->setTime(17, 0), 0, 2, [], true],
        [$today->modify('-1 day')->setTime(18, 30), 1, 3, $played, false],
    ];
    foreach ([$today->modify('+1 day'), $today->modify('+2 days')] as $day) {
        foreach ([[9, 0, 1], [11, 2, 3], [14, 0, 2], [16, 1, 3], [18, 1, 2], [20, 0, 3]] as [$hour, $home, $away]) {
            $fixtures[] = [$day->setTime($hour, 30), $home, $away, [], false];
        }
    }
    foreach ($fixtures as $index => [$kickoff, $home, $away, $scores, $forfeit]) {
        $id = ($sport - 1) * count($fixtures) + $index + 1;
        $statements[] = insert('match', [
            'id' => $id,
            'tournament' => $sport,
            'date' => $kickoff->format('Y-m-d'),
            'time' => $kickoff->format('H:i:s'),
            'field' => $sport,
            'home_team' => $firstTeam + $home,
            'away_team' => $firstTeam + $away,
            'forfeit_winner_team' => $forfeit ? $firstTeam + $home : null,
        ]);
        foreach ($scores as [$homeScore, $awayScore]) {
            $statements[] = insert('score', ['match' => $id, 'home' => $homeScore, 'guest' => $awayScore]);
        }
    }
}

// ====================================================================
// SQL output and login details
// ====================================================================

echo "CREATE DATABASE `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci;\nUSE `$database`;\n";
echo Database::GetSchema(), "\n", implode("\n", $statements), "\nCOMMIT;\n";
fwrite(STDERR, "Database: $database\nUsername\tPassword\tStato\n" . implode("\n", $credentials) . "\n");
