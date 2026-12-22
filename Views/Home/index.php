<?php
use Amichiamoci\Models\{Edition, User};
use Amichiamoci\Utils\{Pwa, Link};

assert(isset($P) && is_string($P));
assert(isset($user) && ($user instanceof User), 'var $user not valid');

$wideCharts = [
    [
        'title' => 'Iscrizioni da verificare',
        'icon' => 'bi bi-person-lines-fill text-warning',
        'filter' => 'readiness',
        'category' => 'Parrocchia',
        'series' => ['Senza problemi', 'Certificato mancante', 'Tutore mancante o non valido', 'Documento scaduto'],
        'colors' => ['#198754', '#dc3545', '#fd7e14', '#ffc107'],
        'type' => 'horizontal',
    ],
    [
        'title' => 'Tornei e partite',
        'icon' => 'bi bi-calendar-week text-info-emphasis',
        'link' => '/sport/matches',
        'filter' => 'tournaments',
        'category' => 'Torneo',
        'series' => ['Da programmare', 'In attesa di risultato', 'Con risultato'],
        'colors' => ['#c2410c', '#0d6efd', '#198754'],
        'type' => 'horizontal',
    ]
];
?>

<header
    class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3"
    <?php Pwa::renderInstallOffer() ?>
>
    <h1 class="col h3 mb-0 user-select-none text-break">
        <?php if (isset($current_edition)) {
            assert($current_edition instanceof Edition);
            $motto = trim($current_edition->Motto ?? '');
            if ($motto !== '') { ?>
                <?= $current_edition->Year ?>: 
                <em>
                    <?= htmlspecialchars($motto) ?>
                </em>
            <?php } else { ?>
                <?= $current_edition->Year ?>
            <?php }
        } else { ?>
            Panoramica
        <?php } ?>
    </h1>
    <a  href="<?= $P ?>/stats"
        class="d-inline-flex align-items-center justify-content-center gap-1 p-2 p-md-0 text-decoration-none"
        aria-label="Altre statistiche"
        title="Vedi le statistiche su partecipazione, magliette, luoghi di nascita e fornitori di posta"
    >
        <i  class="bi bi-bar-chart fs-5"
            aria-hidden="true"
        ></i>
        <span class="d-none d-md-inline">
            Altre statistiche
        </span>
    </a>
</header>

<?php require __DIR__ . '/Partial/BirthDays.php'; ?>
<?php require __DIR__ . '/Partial/LiveMatches.php'; ?>

<div class="container dashboard-cards">
    <div class="row">
        <div class="col-12 col-sm-6 col-md-8 col-xl-6 mb-2">
            <?php require __DIR__ . "/Partial/UserCard.php"; ?>
        </div>

        <?php foreach (['T-Shirts',
                        'ParticipantsProblems',
                        'Teams',
                        'Parishes',
                        'PeopleAges',
                        'PeopleWithoutEmail',
                        ] as $card) { 
        ?>
            <div class="col-12 col-sm-6 col-md-4 col-xl-3 mb-2">
                <?php require dirname(__DIR__) . "/Stats/Card/$card.php"; ?>
            </div>
        <?php } ?>

        <?php foreach ($wideCharts as $chart) { ?>
            <div class="col-12 col-xl-6 mb-2">
                <?php require dirname(__DIR__) . '/Stats/Card/WideCard.php'; ?>
            </div>
        <?php } ?>

    </div>

</div>

<script defer src="<?= $P ?>/js/dashboard-charts.js?v=<?= Link::AssetVersion() ?>"></script>
