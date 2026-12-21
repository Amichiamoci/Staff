<?php

assert(isset($tokens, $usage) && is_array($tokens) && is_array($usage));
assert(is_array($usage['byToken']) && is_array($usage['byIp']) && is_array($usage['recent']));

$total = array_sum($usage['byToken']);
$names = array_column($tokens, 'Name', 'Id');
$rankings = [
    'byToken' => ['Token più utilizzati', 'bi-key text-primary', 'bg-primary'],
    'byIp' => ['Origini più attive', 'bi-globe2 text-success', 'bg-success'],
];

?>
<?php if ($total > 0) { ?>
    <section
        class="mb-4"
        aria-labelledby="usage-title"
    >
        <h2
            id="usage-title"
            class="h5 mb-3"
        >
            Traffico API
            <span class="text-body-secondary fw-normal fs-6"><?= number_format($total, 0, ',', '.') ?> richieste totali sui token attivi</span>
        </h2>
        <div class="row g-3 dashboard-cards">
            <?php foreach ($rankings as $group => [$heading, $icon, $color]) { ?>
                <div class="col-12 col-md-6 col-xl-4">
                    <article class="card shadow-sm h-100">
                        <h3 class="card-header h6 mb-0">
                            <i  class="bi <?= $icon ?> me-2"
                                aria-hidden="true"
                            ></i>
                            <?= $heading ?>
                        </h3>
                        <div class="card-body">
                            <ol class="list-unstyled mb-0 d-grid gap-3">
                                <?php foreach (array_slice($usage[$group], 0, 5, true) as $key => $hits) { ?>
                                    <?php $share = round(100 * $hits / $total, 1); ?>
                                    <li>
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                                            <?php if ($group === 'byToken') { ?>
                                                <span class="font-monospace text-break">#<?= (int)$key ?> <?= htmlspecialchars($names[$key] ?? '') ?></span>
                                            <?php } else { ?>
                                                <?php $ip = $key === 'other' ? 'Altri indirizzi (non IPv4)' : $key; ?>
                                                <div>
                                                    <?php require dirname(__DIR__) . '/Shared/Ip-Address.php'; ?>
                                                </div>
                                            <?php } ?>
                                            <span class="text-nowrap fw-semibold">
                                                <?= number_format($hits, 0, ',', '.') ?>
                                                <small class="fw-normal text-body-secondary"><?= str_replace('.', ',', (string)$share) ?>%</small>
                                            </span>
                                        </div>
                                        <div
                                            class="progress"
                                            style="height: 6px"
                                            aria-hidden="true"
                                        >
                                            <div
                                                class="progress-bar <?= $color ?>"
                                                style="width: <?= $share ?>%"
                                            ></div>
                                        </div>
                                    </li>
                                <?php } ?>
                            </ol>
                        </div>
                    </article>
                </div>
            <?php } ?>
            <div class="col-12 col-xl-4">
                <article class="card shadow-sm h-100">
                    <h3 class="card-header h6 mb-0">
                        <i  class="bi bi-clock-history text-info-emphasis me-2"
                            aria-hidden="true"
                        ></i>
                        Ultima attività per token e IP
                    </h3>
                    <div class="card-body">
                        <ol class="list-unstyled mb-0 d-grid gap-2">
                            <?php foreach ($usage['recent'] as $row) { ?>
                                <li>
                                    <div class="font-monospace text-truncate">
                                        #<?= (int)$row['token_id'] ?> <?= htmlspecialchars($names[$row['token_id']] ?? '') ?>
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1">
                                        <?php $ip = $row['ip_address'] === 'other' ? 'Altri indirizzi (non IPv4)' : $row['ip_address']; ?>
                                        <div>
                                            <?php require dirname(__DIR__) . '/Shared/Ip-Address.php'; ?>
                                        </div>
                                        <small class="text-body-secondary"><?= (new DateTimeImmutable($row['last_usage']))->format('d/m/Y H:i:s') ?></small>
                                    </div>
                                </li>
                            <?php } ?>
                        </ol>
                    </div>
                </article>
            </div>
        </div>
    </section>
<?php } else { ?>
    <p class="text-body-secondary">Nessuna richiesta API registrata.</p>
<?php } ?>
