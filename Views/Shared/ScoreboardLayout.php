<?php

use Amichiamoci\Utils\ExternalAssets;
use Amichiamoci\Utils\Link;

assert(isset($RenderBody) && is_callable($RenderBody));
assert(isset($P) && is_string($P));
assert(isset($title) && is_string($title));

?>
<!doctype html>
<html
    lang="it"
    data-bs-theme="dark"
>
    <head>
        <meta charset="utf-8">
        <?php require dirname(__DIR__) . '/Pwa/head.php'; ?>
        <meta name="robots" content="noindex, nofollow">
        <title>
            <?= htmlspecialchars($title) ?>
        </title>

        <?php ExternalAssets::preconnect(); ?>

        <link
            rel="icon"
            href="<?= $P ?>/images/logo/icon-512.png"
            type="image/png"
            sizes="512x512"
        >
        <link
            rel="icon"
            href="<?= $P ?>/images/logo/icon.svg"
            type="image/svg+xml"
            sizes="any"
        >

        <?php ExternalAssets::bootstrapCSS(); ?>
        <link
            href="<?= $P ?>/css/staff.css?v=<?= Link::AssetVersion() ?>"
            rel="stylesheet"
        >

        <script>const BasePath = <?= json_encode($P, JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;</script>
        <?php ExternalAssets::jQuery(); ?>
        <script
            src="<?= $P ?>/js/scoreboard.js?v=<?= Link::AssetVersion() ?>"
            defer
        ></script>
    </head>
    <body>
        <main
            id="scoreboard-view"
            class="match-scoreboard-view d-flex flex-column bg-body text-body"
        >
            <?php $RenderBody(); ?>
        </main>
        <?php require dirname(__DIR__) . '/Pwa/controls.php'; ?>
    </body>
</html>
