<?php

declare(strict_types=1);

use Amichiamoci\Utils\{Link, Pwa};

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/config.php';

// ====================================================================
// Generate MANIFEST
// ====================================================================

$P = $argv[1] ?? Link::InstallationPath();
$manifest = Pwa::manifest();
file_put_contents(
    filename: dirname(path: __DIR__) . '/Public/manifest.json',
    data:     json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)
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