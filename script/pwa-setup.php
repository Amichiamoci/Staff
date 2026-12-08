<?php

declare(strict_types=1);
setlocale(LC_ALL, 'ita', 'it_IT.utf8');

use Dotenv\Dotenv;

use Amichiamoci\Utils\{Link, Pwa, Security};

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/vendor/autoload.php';

$_ENV += getenv();
$dotenv = Dotenv::createImmutable(paths: dirname(__DIR__));
$dotenv->safeLoad();

define(
    constant_name: "SITE_NAME", 
    value: Security::LoadEnvironmentOrFromFile(var: "SITE_NAME", default: 'Amichiamoci'));

// ====================================================================
// Generate MANIFEST
// ====================================================================

$P = $argv[1] ?? Link::InstallationPath();
$manifest = Pwa::manifest($P);
file_put_contents(
    filename: dirname(path: __DIR__) . '/Public/manifest.json',
    data:     json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT)
);

// ====================================================================
// Generate WORKER
// ====================================================================

ob_start();
require dirname(path: __DIR__) . "/Views/Pwa/worker.js.php";
$worker = ob_get_contents();
ob_end_clean();

file_put_contents(
    filename: dirname(path: __DIR__) . '/Public/js/worker.js',
    data:     $worker
);

// ====================================================================
// Generate OFFLINE PAGE
// ====================================================================

ob_start();
require dirname(path: __DIR__) . "/Views/Pwa/offline.php";
$offline = ob_get_contents();
ob_end_clean();

file_put_contents(
    filename: dirname(path: __DIR__) . '/Public/offline.html',
    data:     $offline
);