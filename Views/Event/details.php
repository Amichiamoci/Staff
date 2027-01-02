<?php

use Amichiamoci\Models\User;
use Amichiamoci\Utils\ExternalAssets;
use Amichiamoci\Utils\Link;

assert(isset($user) && $user instanceof User);

assert(isset($P, $event, $rows, $totals, $parishes, $csrf));
assert(is_string($P) && is_array($event) && is_array($rows) && is_array($totals));
assert(is_array($parishes) && is_string($csrf));

$attendees = array_sum(array_column($totals, 'count'));

?>
<h1><?= htmlspecialchars($event['name']) ?></h1>
<form
    method="post"
    class="card card-body mb-4"
    id="event-form"
>
    <input
        type="hidden"
        name="id"
        value="<?= $event['id'] ?>"
    >
    <h2 class="h4">Dettagli evento</h2>
    <?php require __DIR__ . '/schedule.php'; ?>
    <div
        class="form-floating"
        id="event-markdown-source"
    >
        <textarea
            class="form-control"
            id="description"
            name="description"
            placeholder="Descrizione"
        ><?= htmlspecialchars($event['description'] ?? '') ?></textarea>
        <label for="description">Descrizione (Markdown)</label>
    </div>
    <div
        class="form-label"
        id="description-label"
        hidden
    >Descrizione (Markdown)</div>
    <div id="event-editor"></div>
    <div class="mt-3">
        <button
            class="btn btn-primary"
            title="Salva i dettagli dell’evento"
        >Salva modifiche</button>
    </div>
</form>
<h2>Iscrizioni</h2>
<p><strong><?= $attendees ?> persone</strong> in <?= count($rows) ?> iscrizioni</p>
<?php if ($totals) { ?>
    <figure class="event-parish-chart mb-4">
        <figcaption class="h5">Persone per parrocchia</figcaption>
        <div>
            <canvas
                id="event-parishes"
                role="img"
                aria-label="<?= htmlspecialchars(implode(', ', array_map(
                    static fn(array $total): string => $total['name'] . ': ' . $total['count'],
                    $totals,
                ))) ?>"
                data-totals="<?= htmlspecialchars(json_encode(array_values($totals), JSON_THROW_ON_ERROR)) ?>"
            ></canvas>
        </div>
    </figure>
<?php } ?>
<button
    type="button"
    id="event-export"
    data-title="Iscrizioni per <?= htmlspecialchars(mb_strtoupper($event['name'], 'UTF-8')) ?> <?= (int)$event['edition_year'] ?>"
    data-logo="<?= $P ?>/images/loghi/banner/amichiamoci-banner.svg"
    class="btn btn-outline-primary mb-3"
    title="Scarica l’elenco delle iscrizioni in formato Excel"
>
    <i  class="bi bi-download"
        aria-hidden="true"
    ></i>
    Scarica come foglio Excel
</button>
<div class="table-responsive">
    <table
        id="event-list"
        class="table table-striped align-middle"
    >
        <caption>Elenco completo delle iscrizioni</caption>
        <thead>
            <tr>
                <th scope="col">Persona</th>
                <th scope="col">Parrocchia</th>
                <th scope="col">Presenti</th>
                <?php if ($event['show_food_needs']) { ?>
                    <th scope="col">Esigenze alimentari</th>
                <?php } ?>
                <th scope="col">Registrazione</th>
                <?php if ($user->Admin) { ?>
                    <th
                        scope="col"
                        data-registration-action
                    >Azioni</th>
                <?php } ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $row) {
                $highlight = $event['show_food_needs'] && trim($row['food_needs'] ?? '') !== '';
                ?>
                <tr>
                    <td class="<?= $highlight ? 'text-decoration-underline' : '' ?>"><?= htmlspecialchars($row['surname'] . ' ' . $row['name']) ?></td>
                    <td class="<?= $highlight ? 'text-decoration-underline' : '' ?>"><?= htmlspecialchars($row['parish_name'] ?? '') ?></td>
                    <td data-count><?= $row['attendees'] ?></td>
                    <?php if ($event['show_food_needs']) { ?>
                        <td><?= htmlspecialchars($row['food_needs'] ?? '') ?></td>
                    <?php } ?>
                    <td class="text-nowrap"><?= (new DateTimeImmutable($row['created_at']))->format('d/m/Y H:i') ?></td>
                    <?php if ($user->Admin) { ?>
                        <td data-registration-action>
                            <form
                                method="post"
                                action="<?= $P ?>/events/delete_registration"
                            >
                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= $event['id'] ?>"
                                >
                                <input
                                    type="hidden"
                                    name="person_id"
                                    value="<?= $row['person_id'] ?>"
                                >
                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars($csrf) ?>"
                                >
                                <button
                                    type="submit"
                                    class="btn btn-danger btn-sm"
                                    title="Elimina iscrizione"
                                    aria-label="Elimina iscrizione di <?= htmlspecialchars($row['name'] . ' ' . $row['surname']) ?>"
                                    data-confirm="Eliminare questa iscrizione?"
                                    data-confirm-btn="Elimina"
                                >
                                    <i  class="bi bi-trash"
                                        aria-hidden="true"
                                    ></i>
                                </button>
                            </form>
                        </td>
                    <?php } ?>
                </tr>
            <?php } ?>
        </tbody>
        <tfoot class="table-group-divider fw-bold">
            <tr>
                <th scope="row">Totale</th>
                <td><?= count($rows) ?> iscrizioni</td>
                <td data-count><?= $attendees ?></td>
                <?php if ($event['show_food_needs']) { ?>
                    <td></td>
                <?php } ?>
                <td></td>
                <?php if ($user->Admin) { ?>
                    <td data-registration-action></td>
                <?php } ?>
            </tr>
        </tfoot>
    </table>
</div>
<?php
if ($totals) {
    ExternalAssets::chart();
}
ExternalAssets::excelJS();
ExternalAssets::quill(markdown: true);
?>
<script
    src="<?= $P ?>/js/event-editor.js?v=<?= Link::AssetVersion() ?>"
    defer
></script>
