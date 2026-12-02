<?php

use Amichiamoci\Models\{ExternalAssets, User};

assert(isset($user) && $user instanceof User);

assert(isset($P, $event, $rows, $totals, $notes, $parishes, $csrf));
assert(is_string($P) && is_array($event) && is_array($rows) && is_array($totals));
assert(is_int($notes) && is_array($parishes) && is_string($csrf));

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
<p><strong><?= array_sum(array_column($totals, 'count')) ?> persone</strong> in <?= count($rows) ?> iscrizioni</p>
<?php if ($event['show_food_needs'] && $notes > 0) { ?>
    <p class="alert alert-warning">Allergie o esigenze alimentari segnalate in <?= $notes ?> iscrizioni.</p>
<?php } ?>
<ul>
    <?php foreach ($totals as $total) { ?>
        <li><?= htmlspecialchars($total['name']) ?> · <?= $total['count'] ?> persone</li>
    <?php } ?>
</ul>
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
            <?php foreach ($rows as $row) { ?>
                <tr>
                    <td data-t="s"><?= htmlspecialchars($row['surname'] . ' ' . $row['name']) ?></td>
                    <td data-t="s"><?= htmlspecialchars($row['parish_name'] ?? 'Senza parrocchia') ?></td>
                    <td><?= $row['attendees'] ?></td>
                    <?php if ($event['show_food_needs']) { ?>
                        <td data-t="s"><?= htmlspecialchars($row['food_needs'] ?? '') ?></td>
                    <?php } ?>
                    <td data-t="s"><?= htmlspecialchars($row['created_at']) ?></td>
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
    </table>
</div>
<button
    type="button"
    id="event-export"
    class="btn btn-outline-primary"
    title="Scarica l’elenco delle iscrizioni in formato Excel"
>Esporta XLSX</button>
<?php
ExternalAssets::sheetJS();
ExternalAssets::quill(markdown: true);
?>
<script
    src="<?= $P ?>/js/event-editor.js"
    defer
></script>
