<?php

assert(isset($route) && is_string($route));

require dirname(__DIR__) . '/Shared/PageGroupBanner.php';

$page_group_banner(
    section: 'api',
    navigation: 'Amministrazione API',
    route: $route,
    pages: require __DIR__ . '/pages.php',
    subtitle: $email ?? null,
);
