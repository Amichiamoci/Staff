<?php

assert(isset($route) && is_string($route));

require dirname(__DIR__) . '/Shared/PageGroupBanner.php';

$page_group_banner(
    section: 'email',
    navigation: 'Gestione email',
    route: $route,
    pages: [
        '' => ['Ultime 500 email', 'envelope', 'Consulta le ultime 500 email'],
        'history' => ['Storico per destinatario', 'envelope-at', 'Consulta le email inviate a un destinatario'],
        'send' => ['Invia email', 'envelope-arrow-up-fill', 'Scrivi e invia una nuova email'],
    ],
);
