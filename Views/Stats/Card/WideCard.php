<?php

use Amichiamoci\Models\Edition;

assert(isset($chart) && is_array($chart));
assert(isset($editions) && is_array($editions));
$filter = $chart['filter'];
?>

<article
    class="card shadow-sm"
    id="dashboard-<?= htmlspecialchars($filter) ?>"
    data-dashboard-chart="<?= htmlspecialchars($filter) ?>"
    data-chart-type="<?= htmlspecialchars($chart['type']) ?>"
>
    <header class="card-header d-flex flex-wrap align-items-center gap-2 mb-0 user-select-none bg-body-tertiary">
        <?php if (isset($chart['icon'])) { ?>
            <i class="<?= $chart['icon'] ?>" aria-hidden="true"></i>
        <?php } ?>

        <button
            type="button"
            class="btn btn-link p-0 text-start link-underline link-underline-opacity-25 link-underline-opacity-100-hover fw-bold text-reset"
            data-chart-details
            disabled
            aria-haspopup="dialog"
            title="Mostra i dati di <?= htmlspecialchars($chart['title']) ?>"
        >
            <?= htmlspecialchars($chart['title']) ?>
        </button>

        <?php 
        if ($editions !== [] && $filter !== 'history') {
            $currentYear = (int)date('Y');
            $defaultEdition = array_find($editions, static fn(Edition $edition): bool => $edition->Year === $currentYear);
            $defaultEdition ??= $editions[0];
        ?>
            <div class="px-2 m-0">
                <label for="select-<?= htmlspecialchars($filter) ?>" class="visually-hidden">
                    Edizione
                </label>
                <select 
                    id="select-<?= htmlspecialchars($filter) ?>" 
                    class="form-select form-select-sm"
                    data-chart-year
                >
                    <?php foreach ($editions as $edition) { ?>
                        <option value="<?= $edition->Year ?>">
                            <?= $edition->Year ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
        <?php } ?>

        <?php if ($filter === 'tournaments') { ?>
            <div class="px-2 m-0 mw-100">
                <label
                    for="tournament-chart-sport"
                    class="visually-hidden"
                >
                    Sport
                </label>
                <select
                    id="tournament-chart-sport"
                    class="form-select form-select-sm"
                    data-chart-sport
                    disabled
                >
                    <option value="">Seleziona</option>
                </select>
            </div>
        <?php } ?>

        <?php if (isset($chart['link'])) { ?>
            <a  href="<?= $P . $chart['link'] ?>"
                class="ms-auto flex-shrink-0 link-underline link-underline-opacity-0"
                title="Riepilogo"
            >
                <i class="bi bi-box-arrow-up-right"></i>
                <span class="visually-hidden">Vai ai dettagli</span>
            </a>
        <?php } ?>
    </header>

    <div class="card-body">
        <p  class="text-body-secondary mb-0"
            role="status"
        >
            <?= $editions === [] ? 'Nessuna edizione disponibile.' : '' ?>
        </p>
        <p  class="text-body-secondary mb-0"
            data-chart-loading
            hidden
        >
            Caricamento...
        </p>
        <div data-chart-results></div>
        <template>
            <section class="mb-3">
                <p  class="text-body-secondary"
                    hidden
                >
                    Nessun dato disponibile.
                </p>
                <div
                    class="position-relative"
                    hidden
                >
                    <canvas aria-hidden="true"></canvas>
                </div>
                <dialog
                    class="dashboard-data-dialog bg-body text-body border rounded-3 shadow p-0"
                    aria-labelledby="chart-details-<?= htmlspecialchars($filter) ?>"
                >
                    <header class="d-flex align-items-center justify-content-between gap-3 border-bottom px-4 py-3">
                        <h1
                            class="h5 mb-0"
                            id="chart-details-<?= htmlspecialchars($filter) ?>"
                        >
                            <?= htmlspecialchars($chart['title']) ?>
                        </h1>
                        <form
                            method="dialog"
                            class="m-0"
                        >
                            <button
                                type="submit"
                                class="btn-close"
                                aria-label="Chiudi"
                                title="Chiudi i dati del grafico"
                                autofocus
                            ></button>
                        </form>
                    </header>
                    <div class="table-responsive px-4 pb-3">
                        <table class="table table-sm align-middle mb-0 mt-2">
                            <caption class="visually-hidden"><?= htmlspecialchars($chart['title']) ?></caption>
                            <thead>
                                <tr>
                                    <th scope="col"><?= htmlspecialchars($chart['category']) ?></th>
                                    <?php foreach ($chart['series'] as $index => $series) { ?>
                                        <th scope="col"
                                            class="text-end"
                                            data-color="<?= htmlspecialchars($chart['colors'][$index]) ?>"
                                        >
                                            <?= htmlspecialchars($series) ?>
                                        </th>
                                    <?php } ?>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </dialog>
            </section>
        </template>
    </div>
</article>

<?php require_once dirname(__DIR__, 2) . '/Shared/Chart.js.php'; ?>
