<?php
use Amichiamoci\Utils\Link;
?>
const version = <?= json_encode(Link::AssetVersion(), JSON_THROW_ON_ERROR) ?>;

<?php require __DIR__ . '/worker.js'; ?>
