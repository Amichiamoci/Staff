<?php

use Amichiamoci\Models\Templates\NomeIdSemplice;

assert(isset($P) && is_string($P));
assert(isset($entries) && is_array($entries));
assert(array_key_exists('entry', get_defined_vars()) && ($entry === null || $entry instanceof NomeIdSemplice));
assert(isset($directory_path) && is_string($directory_path));
assert(isset($directory_title) && is_string($directory_title));
assert(isset($is_parish) && is_bool($is_parish));
assert(isset($csrf_token) && is_string($csrf_token));
?>
<header class="bg-primary-subtle text-primary-emphasis rounded-4 p-4 mb-4">
    <h1 class="h2 mb-2"><?= htmlspecialchars($directory_title) ?></h1>
    <p class="mb-3">Gestisci l’elenco e aggiorna i dati.</p>
    <a  href="<?= $P ?>/settings"
        class="btn btn-outline-primary"
        title="Torna alla configurazione generale"
    >
        Configurazione generale
    </a>
</header>

<div class="row g-4 align-items-start">
    <section
        class="col-12 col-lg-5"
        aria-labelledby="directory-editor-title"
    >
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h2
                    class="h5 mb-3"
                    id="directory-editor-title"
                >
                    <?= $entry === null ? 'Aggiungi elemento' : 'Modifica elemento' ?>
                </h2>
                <form
                    method="post"
                    action="<?= $P ?>/<?= htmlspecialchars($directory_path) ?>"
                    aria-labelledby="directory-editor-title"
                >
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($csrf_token) ?>"
                    >
                    <input
                        type="hidden"
                        name="operation"
                        value="save"
                    >
                    <?php if ($entry !== null) { ?>
                        <input
                            type="hidden"
                            name="id"
                            value="<?= $entry->Id ?>"
                        >
                    <?php } ?>
                    <div class="form-floating mb-3">
                        <input
                            class="form-control"
                            type="text"
                            id="directory-name"
                            name="nome"
                            placeholder="Nome"
                            maxlength="256"
                            value="<?= htmlspecialchars($entry->Nome ?? '') ?>"
                            required
                        >
                        <label for="directory-name">Nome (obbligatorio)</label>
                    </div>
                    <?php if ($is_parish) { ?>
                        <?php assert($entry === null || $entry instanceof \Amichiamoci\Models\Parrocchia); ?>
                        <div class="form-floating mb-3">
                            <input
                                class="form-control"
                                type="text"
                                id="parish-address"
                                name="indirizzo"
                                placeholder="Indirizzo"
                                autocomplete="street-address"
                                maxlength="256"
                                value="<?= htmlspecialchars($entry->Indirizzo ?? '') ?>"
                            >
                            <label for="parish-address">Indirizzo</label>
                        </div>
                        <div class="form-floating mb-3">
                            <input
                                class="form-control"
                                type="url"
                                id="parish-website"
                                name="website"
                                placeholder="https://example.org"
                                autocapitalize="none"
                                spellcheck="false"
                                maxlength="128"
                                value="<?= htmlspecialchars($entry->Website ?? '') ?>"
                            >
                            <label for="parish-website">Sito web (https://…)</label>
                        </div>
                    <?php } ?>
                    <div class="d-flex gap-2">
                        <button
                            type="submit"
                            class="btn btn-primary"
                            title="Salva i dati dell’elemento"
                        >
                            <?= $entry === null ? 'Aggiungi' : 'Salva modifiche' ?>
                        </button>
                        <?php if ($entry !== null) { ?>
                            <a  href="<?= $P ?>/<?= htmlspecialchars($directory_path) ?>"
                                class="btn btn-outline-secondary"
                                title="Annulla la modifica e aggiungi un nuovo elemento"
                            >
                                Annulla
                            </a>
                        <?php } ?>
                    </div>
                </form>
            </div>
        </div>
    </section>
    <section
        class="col-12 col-lg-7"
        aria-labelledby="directory-list-title"
    >
        <h2
            class="h5 mb-3"
            id="directory-list-title"
        >
            Elenco <?= htmlspecialchars(mb_strtolower($directory_title)) ?>
            <span class="badge text-bg-secondary"><?= count($entries) ?></span>
        </h2>
        <p class="small text-body-secondary">Gli elementi ancora utilizzati non possono essere eliminati.</p>
        <?php if ($entries === []) { ?>
            <p class="alert alert-info">Nessun elemento registrato.</p>
        <?php } else { ?>
            <ul class="list-unstyled d-grid gap-3">
                <?php foreach ($entries as $item) { ?>
                    <?php assert($item instanceof NomeIdSemplice); ?>
                    <li class="card shadow-sm">
                        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
                            <h3 class="h6 mb-0 text-break"><?= htmlspecialchars($item->Nome) ?></h3>
                            <div class="d-flex gap-2">
                                <a  href="<?= $P ?>/<?= htmlspecialchars($directory_path) ?>?id=<?= $item->Id ?>"
                                    class="btn btn-outline-primary"
                                    title="<?= htmlspecialchars('Modifica ' . $item->Nome) ?>"
                                >
                                    Modifica
                                </a>
                                <form
                                    method="post"
                                    action="<?= $P ?>/<?= htmlspecialchars($directory_path) ?>"
                                    aria-label="<?= htmlspecialchars('Elimina ' . $item->Nome) ?>"
                                >
                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= htmlspecialchars($csrf_token) ?>"
                                    >
                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= $item->Id ?>"
                                    >
                                    <button
                                        type="submit"
                                        name="operation"
                                        value="delete"
                                        class="btn btn-outline-danger"
                                        title="<?= htmlspecialchars('Elimina ' . $item->Nome) ?>"
                                        data-confirm="Eliminare questo elemento?"
                                        data-confirm-btn="Elimina"
                                        data-cancel-btn="Annulla"
                                    >
                                        Elimina
                                    </button>
                                </form>
                            </div>
                        </div>
                    </li>
                <?php } ?>
            </ul>
        <?php } ?>
    </section>
</div>
