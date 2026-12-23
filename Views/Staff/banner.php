<?php

assert(isset($user) && $user instanceof \Amichiamoci\Models\User);
assert(isset($parish_id, $year, $route, $teams_enabled));
assert(is_int($parish_id) && is_int($year) && is_string($route) && is_bool($teams_enabled));

require dirname(__DIR__) . '/Shared/PageGroupBanner.php';

$filters = "parish=$parish_id&year=$year";
$pages = [
    "staff?$filters" => ['Partecipanti', 'person-lines-fill', 'Consulta i partecipanti'],
    "staff/problems?$filters" => ['Problemi iscrizioni', 'person-exclamation', 'Consulta le iscrizioni problematiche'],
    "teams?$filters" => ['Squadre', 'people', 'Consulta le squadre'],
];
if ($user->Admin) {
    $pages['staff/guardians'] = ['Tutori', 'person-check', 'Verifica i tutori degli iscritti all’edizione corrente'];
}
if ($teams_enabled) {
    $pages["teams/new?parish=$parish_id&edition=$year"] = ['Crea squadra', 'person-fill-add', 'Crea una squadra'];
}

$page_group_banner(
    section: '',
    navigation: 'Iscrizioni e squadre',
    route: $route,
    pages: $pages,
);
