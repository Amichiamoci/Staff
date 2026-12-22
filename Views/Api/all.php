<?php

assert(isset($P) && is_string($P), 'var $P not valid');
assert(isset($title) && is_string($title), 'var $title not valid');
assert(isset($tokens) && is_array($tokens), 'var $tokens not valid');

assert(isset($usage) && is_array($usage));

require __DIR__ . '/banner.php';

?>

<?php if (isset($new_key)) { ?>
    <?php assert(is_string($new_key)); ?>
    <div
        class="alert alert-info alert-dismissible fade show"
        role="alert"
    >
        <p class="fw-semibold mb-1">Token generato</p>
        <code class="d-block text-body-emphasis text-break user-select-all"><?= htmlspecialchars($new_key) ?></code>
        <button
            type="button"
            class="btn-close"
            data-bs-dismiss="alert"
            aria-label="Chiudi"
            title="Chiudi l’avviso del token generato"
        ></button>
    </div>
<?php } ?>

<div class="row g-4 mb-4">
    <section
        class="col-lg-5"
        aria-labelledby="new-token-heading"
    >
        <form
            action="<?= $P ?>/api/admin"
            method="post"
            class="border rounded-3 p-3 p-sm-4"
            aria-labelledby="new-token-heading"
        >
            <h2
                id="new-token-heading"
                class="h5 mb-3"
            >
                Genera un token
            </h2>
            <div class="form-floating mb-3">
                <input
                    type="text"
                    class="form-control"
                    id="token-name"
                    name="token_name"
                    placeholder="Nome applicazione"
                    maxlength="256"
                    required
                >
                <label for="token-name">Nome applicazione</label>
                <div class="invalid-feedback">Inserisci il nome dell’applicazione.</div>
            </div>
            <button
                type="submit"
                class="btn btn-primary"
                title="Genera un nuovo token per l’applicazione web"
            >
                Genera token
            </button>
        </form>
    </section>

    <section
        class="col-lg-7"
        aria-labelledby="active-tokens-heading"
    >
        <h2
            id="active-tokens-heading"
            class="h5 mb-3"
        >
            Token attivi
            <span class="badge rounded-pill text-bg-secondary"><?= count($tokens) ?></span>
        </h2>
        <?php if ($tokens === []) { ?>
            <p class="border rounded-3 p-3 mb-0">Nessun token attivo.</p>
        <?php } else { ?>
            <ul class="list-group">
                <?php foreach ($tokens as $token) { ?>
                    <?php $addresses = $usage['addresses'][$token->Id] ?? []; ?>
                    <li class="list-group-item d-flex flex-wrap align-items-center gap-2 p-3">
                        <div class="flex-grow-1 text-break">
                            <div class="d-flex flex-wrap align-items-center gap-2 font-monospace mb-2">
                                <span class="badge text-bg-secondary">#<?= $token->Id ?></span>
                                <span
                                    id="token-<?= $token->Id ?>"
                                    class="fw-semibold"
                                >
                                    <?= htmlspecialchars($token->Name) ?>
                                </span>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis">
                                    <?= $usage['byToken'][$token->Id] ?? 0 ?> richieste
                                </span>
                                <span class="badge rounded-pill bg-body-secondary text-body-emphasis">
                                    <?= count($addresses) ?> origini
                                </span>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="btn btn-link fs-5 ms-auto"
                            data-bs-toggle="modal"
                            data-bs-target="#usage-<?= $token->Id ?>"
                            aria-label="Utilizzo di <?= htmlspecialchars($token->Name) ?>"
                            title="Consulta le richieste API di <?= htmlspecialchars($token->Name) ?>"
                        >
                            <i  class="bi bi-graph-up"
                                aria-hidden="true"
                            ></i>
                        </button>
                        <form
                            action="<?= $P ?>/api/delete_token"
                            method="post"
                            aria-labelledby="revoke-token-<?= $token->Id ?> token-<?= $token->Id ?>"
                        >
                            <input
                                type="hidden"
                                name="id"
                                value="<?= $token->Id ?>"
                            >
                            <button
                                id="revoke-token-<?= $token->Id ?>"
                                type="submit"
                                class="btn btn-link text-danger fs-5"
                                aria-label="Revoca il token di <?= htmlspecialchars($token->Name) ?>"
                                title="Revoca il token di <?= htmlspecialchars($token->Name) ?>"
                                data-confirm="Vuoi revocare questo token?"
                                data-confirm-btn="Sì, revoca"
                                data-cancel-btn="Annulla"
                            >
                                <i  class="bi bi-trash"
                                    aria-hidden="true"
                                ></i>
                            </button>
                        </form>
                    </li>
                <?php } ?>
            </ul>
        <?php } ?>
    </section>
</div>

<?php foreach ($tokens as $token) { ?>
    <div
        class="modal fade"
        id="usage-<?= $token->Id ?>"
        tabindex="-1"
        aria-labelledby="usage-heading-<?= $token->Id ?>"
        aria-hidden="true"
    >
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h2
                        class="modal-title fs-5 text-break"
                        id="usage-heading-<?= $token->Id ?>"
                    >
                        Utilizzo di <?= htmlspecialchars($token->Name) ?>
                    </h2>
                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Chiudi"
                        title="Chiudi il riepilogo delle richieste"
                    ></button>
                </div>
                <div class="modal-body">
                    <?php if (empty($usage['addresses'][$token->Id])) { ?>
                        <p class="mb-0">Nessuna richiesta registrata.</p>
                    <?php } else { ?>
                        <div class="table-responsive">
                            <table class="table table-striped align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">Indirizzo IP</th>
                                        <th scope="col">Totale</th>
                                        <th scope="col">Ultima richiesta</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($usage['addresses'][$token->Id] as $row) { ?>
                                        <tr>
                                            <th scope="row"
                                                data-usage-ip="<?= htmlspecialchars($row['ip_address']) ?>"
                                            >
                                                <?php $ip = $row['ip_address'] === 'other' ? 'Altri indirizzi (non IPv4)' : $row['ip_address']; ?>
                                                <?php require dirname(__DIR__) . '/Shared/Ip-Address.php'; ?>
                                            </th>
                                            <td><?= (int)$row['hits'] ?></td>
                                            <td><?= (new DateTimeImmutable($row['last_usage']))->format('d/m/Y H:i:s') ?></td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>
<?php } ?>

<?php require __DIR__ . '/usage.php'; ?>
