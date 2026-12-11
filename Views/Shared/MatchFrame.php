<?php

use Amichiamoci\Utils\ExternalAssets;
use Amichiamoci\Utils\Link;

assert(isset($P, $RenderBody, $title) && is_string($P) && is_callable($RenderBody) && is_string($title));
?>
<!doctype html>
<html lang="it">
    <head>
        <meta charset="utf-8">

        <title><?= htmlspecialchars($title) ?></title>
        <?php ExternalAssets::bootstrapCSS(); ?>
        <link
            rel="stylesheet"
            href="<?= $P ?>/css/staff.css?v=<?= Link::AssetVersion() ?>"
        >
        <script>const BasePath = <?= json_encode($P, JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;</script>
        <script src="<?= $P ?>/js/darkmode.js"></script>
    </head>
    <body>
        <main>
            <?php $RenderBody(); ?>
        </main>
        <?php
        ExternalAssets::jQuery();
        ExternalAssets::jQueryValidation();
        ExternalAssets::bootstrapJS();
        ?>
        <script src="<?= $P ?>/js/jQuery.bsConfirm.js"></script>
        <script src="<?= $P ?>/js/scoreboard.js?v=<?= Link::AssetVersion() ?>"></script>
        <script src="<?= $P ?>/js/match-handling.js?v=<?= filemtime(dirname(__DIR__, 2) . '/Public/js/match-handling.js') ?>"></script>
        <script>
            $('form').attr('target', '_top');
            $('a[href]').filter(function () {
                return !this.getAttribute('href').startsWith('#');
            }).attr('target', '_top');
            $('form').each(function () {
                $(this).validate();
            });
            $('[data-confirm]').bsConfirm();
        </script>
    </body>
</html>
