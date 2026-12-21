<?php

assert(isset($title, $route) && is_string($title) && is_string($route));
assert(!isset($email) || is_string($email));

$section = 'api';
$navigation = 'Amministrazione API';
$heading = $title;
$subtitle = $email ?? null;
$pages = require __DIR__ . '/pages.php';
require dirname(__DIR__) . '/Shared/AdminBanner.php';
