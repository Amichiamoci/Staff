<?php

use Amichiamoci\Utils\Link;

assert(isset($P) && is_string($P));
assert(isset($editions) && is_array($editions));

$charts = [
    [
        'title' => 'Partecipazione per edizione',
        'icon' => 'bi bi-bar-chart-line text-info-emphasis',
        'filter' => 'history',
        'category' => 'Edizione',
        'series' => ['Totale partecipanti', 'Alla prima edizione', 'Già partecipanti'],
        'colors' => ['#0d6efd', '#198754', '#9333ea'],
        'type' => 'line',
    ],
    [
        'title' => 'Fabbisogno di magliette',
        'icon' => 'bi bi-tag text-info-emphasis',
        'link' => '/staff/t_shirts',
        'filter' => 'shirts',
        'category' => 'Taglia',
        'series' => ['Partecipanti', 'Staffisti'],
        'colors' => ['#0d6efd', '#9333ea'],
        'type' => 'bar',
    ],
];
?>

<header class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <h1 class="mb-0">Statistiche</h1>
    <a  href="<?= $P ?>/"
        class="link-underline offset-2 link-underline-opacity-0 link-underline-opacity-75-hover"
        title="Torna alla panoramica del portale"
    >
        Torna alla panoramica
    </a>
</header>

<div class="row g-3 dashboard-cards">
    <div class="col-12 col-sm-6 col-md-4 col-xl-3 mb-2">
        <?php require __DIR__ . '/Card/PeopleOrigin.php'; ?>
    </div>
    <div class="col-12 col-sm-6 col-md-4 col-xl-3 mb-2">
        <?php require __DIR__ . '/Card/EmailProviders.php'; ?>
    </div>
    <?php foreach ($charts as $chart) { ?>
        <div class="col-12">
            <?php require __DIR__ . '/Card/WideCard.php'; ?>
        </div>
    <?php } ?>
</div>
<script
    src="<?= $P ?>/js/dashboard-charts.js?v=<?= Link::AssetVersion() ?>"
    defer
></script>
