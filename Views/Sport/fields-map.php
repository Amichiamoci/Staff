<?php
use Amichiamoci\Utils\ExternalAssets;
use Amichiamoci\Utils\Link;

assert(isset($P) && is_string($P));
?>

<?php ExternalAssets::leaflet(); ?>

<p
    id="campi-map-status"
    role="status"
    class="text-body-secondary"
>
    Mappa non disponibile.
</p>
<div
    id="campi-map"
    class="border rounded mb-4"
    style="height: clamp(18rem, 50vh, 32rem)"
    role="region"
    aria-label="Mappa dei campi sportivi"
    hidden
></div>
<script
    src="<?= $P ?>/js/campi-map.js?v=<?= Link::AssetVersion() ?>"
    defer
></script>
