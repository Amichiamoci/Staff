<?php

use Amichiamoci\Utils\{ExternalAssets, Link, Pwa};

assert(isset($P) && is_string($P));
$manifest = Pwa::manifest($P);
?>
<link
    rel="manifest"
    href="<?= $P ?>/manifest.json"
>
<meta
    name="theme-color"
    content="<?= htmlspecialchars($manifest['theme_color']) ?>"
    data-light="<?= htmlspecialchars($manifest['theme_color']) ?>"
>
<link
    rel="apple-touch-icon"
    href="<?= $P . Pwa::APPLE_ICON ?>"
>
<meta
    name="apple-mobile-web-app-title"
    content="<?= htmlspecialchars($manifest['short_name']) ?>"
>
<?php ExternalAssets::pwaInstall(); ?>
<script
    src="<?= $P ?>/js/pwa.js?v=<?= Link::AssetVersion() ?>"
    data-worker="<?= $P ?>/js/worker.js?v=<?= Link::AssetVersion() ?>"
    data-scope="<?= htmlspecialchars($manifest['scope']) ?>"
    defer
></script>

<?php foreach ($manifest['icons'] as $icon) { 
    if ($icon['purpose'] ?? '' === 'maskable') {
        continue;
    }
?>
    <link
        rel="icon"
        href="<?= $icon['src'] ?>"
        type="<?= htmlspecialchars($icon['type']) ?>"
        sizes="<?= htmlspecialchars($icon['sizes']) ?>"
    >
<?php } ?>
