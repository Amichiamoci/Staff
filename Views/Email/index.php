<?php

assert(isset($P) && is_string($P), 'var $P not valid');
assert(isset($title) && is_string($title), 'var $title not valid');
assert(isset($emails) && is_array($emails), 'var $emails not valid');
assert(!isset($recipients) || is_array($recipients), 'var $recipients not valid');
assert(!isset($recipient) || is_string($recipient), 'var $recipient not valid');

$route = isset($recipients) ? 'history' : '';
require __DIR__ . '/banner.php';

?>

<?php if (isset($recipients) && $recipients !== []) { ?>
    <search class="d-block mb-4">
        <form
            class="d-flex flex-wrap align-items-center gap-2"
            method="get"
            action="<?= $P ?>/email/history"
        >
            <div class="form-floating flex-grow-1 mw-100">
                <select
                    class="form-select"
                    id="email-recipient"
                    name="recipient"
                    required
                >
                    <option value="">Seleziona un indirizzo</option>
                    <?php foreach ($recipients as $address) { ?>
                        <option
                            value="<?= htmlspecialchars($address) ?>"
                            <?= $address === $recipient ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($address) ?>
                        </option>
                    <?php } ?>
                </select>
                <label for="email-recipient">Destinatario</label>
            </div>
            <button
                class="btn btn-outline-primary"
                type="submit"
                title="Mostra storico"
            >Mostra storico</button>
        </form>
    </search>
<?php } ?>

<?php if ($emails === []) { ?>
    <?php if (!isset($recipients) || $recipients === []) { ?>
        <p class="text-body-secondary">Nessuna email registrata.</p>
    <?php } elseif (!empty($recipient)) { ?>
        <p class="text-body-secondary">Nessuna email trovata per <?= htmlspecialchars($recipient) ?>.</p>
    <?php } ?>
<?php } else { ?>
    <div
        class="table-responsive email-log-table"
        tabindex="0"
        role="region"
        aria-label="<?= htmlspecialchars($title) ?>"
    >
        <table class="table table-striped table-hover align-middle mb-0">
            <thead class="table-light sticky-top">
                <tr>
                    <th scope="col">Oggetto</th>
                    <th scope="col">Destinatario</th>
                    <th scope="col">Data di invio</th>
                    <th scope="col">Stato</th>
                    <th scope="col">Apertura</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($emails as $email) { ?>
                    <tr>
                        <th scope="row">
                            <a  href="<?= $P ?>/email/view?id=<?= $email->Id ?>"
                                title="Apri email"
                            >
                                <?= htmlspecialchars($email->Subject !== '' ? $email->Subject : '(Senza oggetto)') ?>
                            </a>
                        </th>
                        <td>
                            <?php if (!isset($recipients) && $email->Receiver !== '') { ?>
                                <a  href="<?= $P ?>/email/history?recipient=<?= rawurlencode($email->Receiver) ?>"
                                    title="Mostra lo storico del destinatario"
                                >
                                    <?= htmlspecialchars($email->Receiver) ?>
                                </a>
                            <?php } else { ?>
                                <?= htmlspecialchars($email->Receiver) ?>
                            <?php } ?>
                        </td>
                        <td class="text-nowrap"><?= htmlspecialchars($email->Sent) ?></td>
                        <td class="text-nowrap">
                            <span class="badge <?= $email->Received ? 'text-bg-success' : 'text-bg-warning' ?>">
                                <?= $email->Received ? 'Inviata' : 'Non ricevuta' ?>
                            </span>
                        </td>
                        <td class="text-nowrap"><?= htmlspecialchars($email->Opened ?? 'Non ancora') ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
<?php } ?>
