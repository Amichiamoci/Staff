<?php

require dirname(__DIR__) . '/vendor/autoload.php';

$P = '/staff';
$year = 2026;
$editions = [(object)[
    'Year' => 2025,
]];
$sports = [(object)[
    'Id' => 1,
    'Name' => 'Calcio',
]];
$fields = [new \Amichiamoci\Models\Field(7, 'PALESTRA del Campo A')];
assert((new \Amichiamoci\Models\Field(8, 'Cortile dei Campino'))->normalizedName() === 'Campo 8');
assert((new \Amichiamoci\Models\Field(9, 'Palestrina del Delta'))->normalizedName() === 'Palestrina Delta');
assert((new \Amichiamoci\Models\Team(13, 'Basket Under', '', 1, 'Basket', 1))->normalizedName() === 'Squadra 13');
$fixture = [
    'id' => 23,
    'date' => '2026-06-01',
    'time' => '10:00:00',
    'field_id' => 7,
    'field_name' => 'Campino dei Campo A',
    'sport_name' => 'Calcio',
    'sport_area' => 'calcio',
    'tournament_id' => 3,
    'tournament_name' => 'Coppa',
    'home_points' => 0,
    'away_points' => 0,
    'home_id' => 13,
    'away_id' => 17,
    'home' => 'CALCIO Rossi Under',
    'away' => 'Pallavolo Basket Blu Over',
];
$matches = [$fixture, array_replace($fixture, [
    'home' => 'Verdi',
    'home_points' => 2,
    'away_points' => 1,
    'sport_name' => 'Basket',
    'sport_area' => 'basket',
    'time' => '10:14:00',
]), array_replace($fixture, [
    'date' => null,
    'time' => null,
    'field_id' => null,
    'home' => '<Riserva>',
    'home_points' => -1,
    'away_points' => 3,
])];
$selectedDate = $fixture['date'];
$sport = null;
$planningSports = $sports;
unset($sports);
ob_start();
require dirname(__DIR__) . '/Views/Sport/field-availability.php';
$html = ob_get_clean();
assert(substr_count($html, '<td colspan="2">') === 2);
assert(str_contains($html, '🏀') && str_contains($html, '⚽'));
assert(str_contains($html, 'rowspan="2"') && !str_contains($html, 'Campo da definire'));
assert(str_contains($html, '>10:15</th>') && !str_contains($html, '>10:30</th>'));
assert(!str_contains($html, 'undated') && !str_contains($html, '&lt;Riserva&gt;'));
assert(str_contains($html, '<iframe') && str_contains($html, 'col-xs-6 col-sm-4'));
assert(substr_count($html, 'fw-bold text-decoration-underline') === 1);
assert(substr_count($html, 'data-planning-match') === 2);
assert(preg_match('~fw-bold text-decoration-underline">Verdi</span>~', $html) === 1);
assert(str_contains($html, 'type="date"') && str_contains($html, 'value="2026-06-01"'));
assert(!str_contains($html, 'Edizione'));
$matches = [array_replace($fixture, [
    'date' => null,
]), array_replace($fixture, [
    'time' => null,
])];
ob_start();
require dirname(__DIR__) . '/Views/Sport/field-availability.php';
$html = ob_get_clean();
assert(str_contains($html, 'Nessuna partita per questa data.') && !str_contains($html, '<table'));

$matches = [array_replace($fixture, [
    'sport_area' => 'Pallavolo',
    'time' => '23:31:00',
])];
$selectedDate = '2026-06-02';
ob_start();
require dirname(__DIR__) . '/Views/Sport/field-availability.php';
$html = ob_get_clean();
assert(substr_count($html, '<table ') === 1 && substr_count($html, '🏐') === 1);
assert(str_contains($html, '>00:15</th>') && !str_contains($html, '>23:45</th>'));
assert(str_contains($html, 'date=2026-06-01'));

$selectedDate = $fixture['date'];
$matches = [$fixture, array_replace($fixture, [
    'time' => '11:00:00',
]), array_replace($fixture, [
    'time' => '12:15:00',
])];
ob_start();
require dirname(__DIR__) . '/Views/Sport/field-availability.php';
$html = ob_get_clean();
assert(substr_count($html, '>...</th>') === 1);
assert(str_contains($html, '>10:30</th>') && str_contains($html, '>10:45</th>'));
assert(!str_contains($html, '>11:30</th>') && str_contains($html, '>12:15</th>'));

$sports = $planningSports;
$sport = 1;
$matches = [$fixture, array_replace($fixture, [
    'time' => '10:00:59',
]), array_replace($fixture, [
    'time' => '18:00:00',
    'tournament_id' => 4,
    'tournament_name' => 'Finali',
]), array_replace($fixture, [
    'date' => '2026-06-07',
]), array_replace($fixture, [
    'date' => '2026-06-08',
]), array_replace($fixture, [
    'date' => null,
])];
ob_start();
require dirname(__DIR__) . '/Views/Sport/planning.php';
$html = ob_get_clean();
assert(str_contains($html, '>Rossi</span>') && str_contains($html, '>Blu</span>'));
assert(preg_match('~<button\s+type="button"\s+data-planning-match="/staff/sport/match_card\?id=23"~', $html) === 1);
assert(!str_contains($html, 'href="/staff/sport/match_card'));
assert(str_contains($html, '/staff/sport/match_card?id=23') && !str_contains($html, '/teams/details'));
assert(str_contains($html, 'href="?year=2025&amp;sport=1"'));
assert(substr_count($html, 'data-bs-toggle="dropdown"') === 2);
assert(substr_count($html, '<tbody class="table-group-divider border-dark border-3">') === 4);
$firstSlot = explode('</tbody>', explode('<tbody', $html, 2)[1], 2)[0];
assert(substr_count($firstSlot, '>10:00</td>') === 3 && substr_count($firstSlot, '<tr>') === 2);
assert(str_contains($html, '>Campo A</td>'));
assert(substr_count($html, '<table ') === 3);
assert(substr_count($html, 'scope="colgroup"') === 4);
assert(!str_contains($html, '06/06/2026') && str_contains($html, '07/06/2026'));
assert(!str_contains($html, '13/06/2026') && !str_contains($html, '14/06/2026'));
assert(substr_count($html, 'Coppa') === 1 && substr_count($html, 'Finali') === 1);
assert(substr_count($html, '--bs-table-bg: hsl(0 ') === 15);
assert(substr_count($html, '--bs-table-bg: hsl(180 ') === 3);
assert(str_contains($html, '>10:00</td>') && str_contains($html, '>18:00</td>'));
assert(!str_contains($html, '18:00:00'));
assert(strpos($html, '>10:00</td>') < strpos($html, '>18:00</td>'));
assert(substr_count($html, '<colgroup span="1">') === 8);
assert(!str_contains($html, 'rowspan='));
assert(substr_count($html, '<td class="table-secondary"></td>') === 8);
assert(str_contains($html, '02/06/2026') && str_contains($html, '12/06/2026'));
assert(!str_contains($html, 'Settimana del'));
assert(strpos($html, '07/06/2026') < strpos($html, '08/06/2026'));
assert(strpos($html, '08/06/2026') < strpos($html, 'Data da definire'));
assert(preg_match('~02/06/2026\s*<br />\s*<small class="text-secondary">\(Martedì\)</small>~', $html) === 1);
assert(preg_match('~07/06/2026\s*<br />\s*<small class="text-secondary">\(Domenica\)</small>~', $html) === 1);
echo "Planning checks passed.\n";
