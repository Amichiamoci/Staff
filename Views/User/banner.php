<?php

assert(isset($route, $heading) && is_string($route) && is_string($heading));

$section = 'user';
$navigation = 'Gestione utenti';
$pages = [
    'all' => ['Utenti', 'people', 'Consulta tutti gli utenti'],
    'new' => ['Nuovo utente', 'person-plus', 'Crea un nuovo utente'],
    'activity' => ['Ultimi accessi', 'clock-history', 'Consulta gli ultimi accessi degli utenti'],
];
require dirname(__DIR__) . '/Shared/AdminBanner.php';
