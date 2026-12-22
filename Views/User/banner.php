<?php

assert(isset($route) && is_string($route));

require dirname(__DIR__) . '/Shared/PageGroupBanner.php';

$page_group_banner(
    section: 'user',
    navigation: 'Gestione utenti',
    route: $route,
    pages: [
        'all' => ['Utenti', 'people', 'Consulta tutti gli utenti'],
        'new' => ['Nuovo utente', 'person-plus', 'Crea un nuovo utente'],
        'activity' => ['Ultimi accessi', 'clock-history', 'Consulta gli ultimi accessi degli utenti'],
    ],
);
