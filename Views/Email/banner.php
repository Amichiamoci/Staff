<?php

assert(isset($route, $title) && is_string($route) && is_string($title));

$section = 'email';
$navigation = 'Gestione email';
$heading = $title;
$pages = [
    '' => ['Ultime 500 email', 'envelope', 'Consulta le ultime 500 email'],
    'history' => ['Storico per destinatario', 'envelope-at', 'Consulta le email inviate a un destinatario'],
    'send' => ['Invia email', 'envelope-arrow-up-fill', 'Scrivi e invia una nuova email'],
];
require dirname(__DIR__) . '/Shared/AdminBanner.php';
